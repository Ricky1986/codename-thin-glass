package handler

import (
	"fmt"
	"regexp"
	"runtime"
	"strings"
	"unicode/utf8"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

var (
	controlRe  = regexp.MustCompile(`[\x00-\x1F\x7F]`)
	spaceCtlRe = regexp.MustCompile(`[\s\x00-\x1F\x7F]`)
)

// ===== 站点管理 =====

func (a *App) manageLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	name, err := a.Store.OptionValue(c.R.Context(), "instance_name")
	if err != nil {
		c.ServerError(err)
		return
	}
	icon, err := a.Store.OptionValue(c.R.Context(), "instance_icon")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"instance_name": name, "instance_icon": icon})
}

func (a *App) manageSave(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	raw := map[string]any{}
	for _, key := range []string{"instance_name", "instance_icon"} {
		v, exists := c.Raw(key)
		if !exists {
			c.Fail(400, "缺少参数 "+key)
			return
		}
		if _, isStr := v.(string); !isStr {
			c.Fail(400, "参数 "+key+" 格式不正确")
			return
		}
		raw[key] = v.(string)
	}

	name, err := normalizeInstanceName(raw["instance_name"].(string))
	if err != nil {
		c.Fail(400, err.Error())
		return
	}
	icon, err := normalizeInstanceIcon(raw["instance_icon"].(string))
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	beforeName, err := a.Store.OptionValue(c.R.Context(), "instance_name")
	if err != nil {
		c.ServerError(err)
		return
	}

	save := map[string]string{"instance_name": name, "instance_icon": icon}
	for k, v := range save {
		if err := a.Store.SetOption(c.R.Context(), k, v); err != nil {
			c.ServerErrorMsg(err, "保存失败，请稍后重试")
			return
		}
	}

	if beforeName != name {
		a.Store.SystemLog(c.R.Context(), userID, "实例名称", name)
	}

	c.JSON(200, "已保存", save)
}

func normalizeInstanceName(raw string) (string, error) {
	if !utf8.ValidString(raw) {
		return "", fmt.Errorf("站点名称编码不正确")
	}
	name := strings.TrimSpace(raw)
	if name == "" {
		return "", fmt.Errorf("站点名称不能为空")
	}
	if utf8.RuneCountInString(name) > 40 {
		return "", fmt.Errorf("站点名称不能超过 40 个字符")
	}
	if controlRe.MatchString(name) {
		return "", fmt.Errorf("站点名称不能包含换行或控制字符")
	}
	if strings.ContainsAny(name, "<>") {
		return "", fmt.Errorf("站点名称不能包含 < 或 >")
	}
	return name, nil
}

func normalizeInstanceIcon(raw string) (string, error) {
	if !utf8.ValidString(raw) {
		return "", fmt.Errorf("图标地址编码不正确")
	}
	icon := strings.TrimSpace(raw)
	if icon == "" {
		return "", nil
	}
	if utf8.RuneCountInString(icon) > 255 {
		return "", fmt.Errorf("图标地址不能超过 255 个字符")
	}
	if spaceCtlRe.MatchString(icon) {
		return "", fmt.Errorf("图标地址不能包含空格或换行")
	}
	if strings.ContainsAny(icon, "<>'\"`\\") {
		return "", fmt.Errorf("图标地址包含非法字符")
	}
	if strings.HasPrefix(icon, "//") {
		return "", fmt.Errorf("图标只支持站内路径，不支持外链")
	}
	lower := strings.ToLower(icon)
	if strings.HasPrefix(lower, "http://") || strings.HasPrefix(lower, "https://") {
		return "", fmt.Errorf("图标只支持站内路径，不支持外链")
	}
	if !strings.HasPrefix(icon, "/") {
		icon = "/" + icon
	}
	return icon, nil
}

// ===== 注册方式 =====

var accountModes = []string{"开放注册", "邀请制", "禁止新注册"}

func (a *App) currentAccountMode(c *web.Ctx) string {
	mode, err := a.Store.OptionValue(c.R.Context(), "account_mode")
	if err != nil {
		return accountModes[0]
	}
	for _, m := range accountModes {
		if m == mode {
			return mode
		}
	}
	return accountModes[0]
}

func (a *App) accountLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	c.OK(map[string]any{"mode": a.currentAccountMode(c)})
}

func (a *App) accountSave(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	v, exists := c.Raw("mode")
	if !exists {
		c.Fail(400, "缺少参数 mode")
		return
	}
	mode, isStr := v.(string)
	if !isStr {
		c.Fail(400, "参数 mode 格式不正确")
		return
	}
	valid := false
	for _, m := range accountModes {
		if m == mode {
			valid = true
			break
		}
	}
	if !valid {
		c.Fail(400, "不支持的注册方式")
		return
	}

	before := a.currentAccountMode(c)
	if err := a.Store.SetOption(c.R.Context(), "account_mode", mode); err != nil {
		c.ServerErrorMsg(err, "保存失败，请稍后重试")
		return
	}
	if before != mode {
		a.Store.SystemLog(c.R.Context(), userID, "用户注册方式", mode)
	}
	c.JSON(200, "已保存", map[string]any{"mode": mode})
}

// ===== 运行环境 =====

func (a *App) envLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	info := a.Store.Info(c.R.Context())
	c.OK(map[string]any{
		"os":            runtime.GOOS + " " + runtime.GOARCH,
		"server":        "Go net/http",
		"php":           runtime.Version(),
		"sapi":          "net/http",
		"framework":     "nas-go",
		"database":      info.Label,
		"timezone":      a.Cfg.Timezone.String(),
		"time":          a.Store.NowText(),
		"memory_limit":  "不限",
		"upload_max":    "4M",
		"post_max":      "4M",
		"max_execution": "不限",
	})
}

// ===== 数据库 =====

func (a *App) databaseLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	info := a.Store.Info(c.R.Context())
	prefix := a.Cfg.GetDefault("DB_PREFIX", "")
	if prefix == "" {
		prefix = "无"
	}
	status := "连接异常"
	if info.OK {
		status = "正常"
	}
	c.OK(map[string]any{
		"status":  status,
		"type":    info.Type,
		"version": info.Version,
		"host":    a.Cfg.GetDefault("DB_HOST", "127.0.0.1"),
		"port":    a.Cfg.GetDefault("DB_PORT", "3306"),
		"name":    a.Cfg.GetDefault("DB_NAME", ""),
		"user":    a.Cfg.GetDefault("DB_USER", ""),
		"charset": a.Cfg.GetDefault("DB_CHARSET", "utf8"),
		"prefix":  prefix,
	})
}

// ===== 系统日志 =====

func (a *App) logLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT content, create_time FROM vb_system_log ORDER BY id DESC LIMIT 100")
	if err != nil {
		c.ServerError(err)
		return
	}
	list := make([]map[string]any, 0, len(rows))
	for _, row := range rows {
		ts := store.ToInt64(row["create_time"])
		list = append(list, map[string]any{
			"content": rowString(row, "content"),
			"time":    a.Store.FormatTimestamp(ts),
		})
	}
	c.OK(map[string]any{"list": list})
}
