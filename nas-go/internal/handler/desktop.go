package handler

import (
	"encoding/json"
	"fmt"
	"sort"
	"strconv"
	"strings"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

// 移动版桌面那几项（网格、站点）历史上固定写 user 1。
const mobileDesktopUserID = 1

func (a *App) loadInstanceName(c *web.Ctx) {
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

// explainEmpty 是排查空结果用的诊断文案，和 PHP 版一致。
func explainEmpty(row map[string]any, column, keyword string) string {
	if row == nil {
		return fmt.Sprintf("user_id=%d 无匹配行", mobileDesktopUserID)
	}
	_, has := row[column]
	var cols []string
	for c := range row {
		if strings.Contains(strings.ToLower(c), strings.ToLower(keyword)) {
			cols = append(cols, c)
		}
	}
	sort.Strings(cols)
	state := "缺失"
	if has {
		state = "有"
	}
	msg := fmt.Sprintf("行存在, %s=%s, 相关列=[%s]", column, state, strings.Join(cols, "|"))
	if has {
		raw := compactJSON(row[column])
		runes := []rune(raw)
		if len(runes) > 40 {
			raw = string(runes[:40])
		}
		msg += ", 值=" + raw
	}
	return msg
}

// readJSONArray 解一列 JSON；不是数组时返回 nil 和一个诊断串。
func readJSONArray(raw any) ([]any, string) {
	s := store.ToString(raw)
	if strings.TrimSpace(s) == "" {
		return []any{}, ""
	}
	var out []any
	if err := json.Unmarshal([]byte(s), &out); err != nil || out == nil {
		runes := []rune(s)
		if len(runes) > 40 {
			s = string(runes[:40])
		}
		return []any{}, "json_decode 后不是数组, raw=" + s
	}
	return out, ""
}

func (a *App) loadGrid(c *web.Ctx) {
	row, err := a.Store.QueryOne(c.R.Context(), "SELECT * FROM vb_user_app_option WHERE user_id=? LIMIT 1", mobileDesktopUserID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if row == nil || store.ToString(row["desktop_mobile_grid"]) == "" {
		c.JSON(200, explainEmpty(row, "desktop_mobile_grid", "grid"), []any{})
		return
	}
	grid, diag := readJSONArray(row["desktop_mobile_grid"])
	if diag == "" {
		c.OK(grid)
		return
	}
	c.JSON(200, diag, grid)
}

func (a *App) saveGrid(c *web.Ctx) {
	raw, exists := c.Raw("grid")
	if !exists || raw == nil {
		c.Fail(400, "grid 参数不能为空")
		return
	}

	value := normalizeGridValue(raw)
	if err := a.putUserOption(c.R.Context(), mobileDesktopUserID, "desktop_mobile_grid", compactJSON(value)); err != nil {
		c.ServerError(err)
		return
	}
	c.JSON(200, "网格已保存", nil)
}

// normalizeGridValue 对应 PHP 那段「form-encoded 字符串先解一层再存」。
func normalizeGridValue(raw any) any {
	switch v := raw.(type) {
	case string:
		var decoded any
		if err := json.Unmarshal([]byte(v), &decoded); err == nil {
			switch decoded.(type) {
			case []any, map[string]any:
				return decoded
			}
		}
		return v
	default:
		return raw
	}
}

func (a *App) loadSites(c *web.Ctx) {
	row, err := a.Store.QueryOne(c.R.Context(), "SELECT * FROM vb_user_app_option WHERE user_id=? LIMIT 1", mobileDesktopUserID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if row == nil || store.ToString(row["desktop_mobile"]) == "" {
		c.JSON(200, explainEmpty(row, "desktop_mobile", "mobile"), []any{})
		return
	}
	sites, diag := readJSONArray(row["desktop_mobile"])
	if diag == "" {
		c.OK(sites)
		return
	}
	c.JSON(200, diag, sites)
}

func (a *App) saveSites(c *web.Ctx) {
	raw, exists := c.Raw("sites")
	if !exists || raw == nil {
		c.Fail(400, "sites 参数不能为空")
		return
	}

	value := normalizeGridValue(raw)
	if err := a.putUserOption(c.R.Context(), mobileDesktopUserID, "desktop_mobile", compactJSON(value)); err != nil {
		c.ServerError(err)
		return
	}
	c.JSON(200, "站点已保存", nil)
}

func (a *App) loadIcons(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	raw, err := a.Store.Value(c.R.Context(), "SELECT desktop_web FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	list := decodeLooseStringList(raw)
	if list == nil {
		c.OK(map[string]any{"icons": nil})
		return
	}
	c.OK(map[string]any{"icons": list})
}

// decodeLooseStringList 解 JSON 数组，只留下字符串；不是数组返回 nil。
func decodeLooseStringList(raw any) []string {
	s := store.ToString(raw)
	if strings.TrimSpace(s) == "" {
		return nil
	}
	var arr []any
	if err := json.Unmarshal([]byte(s), &arr); err != nil || arr == nil {
		return nil
	}
	out := make([]string, 0, len(arr))
	for _, v := range arr {
		if str, ok := v.(string); ok {
			out = append(out, str)
		}
	}
	return out
}

func (a *App) saveIcons(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	raw, _ := c.Raw("icons")
	items, isArray := decodeList(raw)
	if !isArray {
		c.Fail(400, "参数 icons 格式不正确")
		return
	}

	seen := make(map[string]struct{})
	clean := make([]string, 0, len(items))
	for _, item := range items {
		str, ok := item.(string)
		if !ok {
			continue
		}
		str = trim(str)
		if str == "" {
			continue
		}
		if !strings.HasPrefix(str, "/") && !strings.HasPrefix(strings.ToLower(str), "http://") &&
			!strings.HasPrefix(strings.ToLower(str), "https://") {
			continue
		}
		if _, dup := seen[str]; dup {
			continue
		}
		seen[str] = struct{}{}
		clean = append(clean, str)
	}

	if err := a.putUserOption(c.R.Context(), userID, "desktop_web", compactJSON(clean)); err != nil {
		c.ServerError(err)
		return
	}
	c.JSON(200, "已保存", map[string]any{"icons": clean})
}

func (a *App) loadWallpaper(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	raw, err := a.Store.OptionValue(c.R.Context(), "wallpaper_index")
	if err != nil {
		c.ServerError(err)
		return
	}
	index := 0
	if n, err := strconv.Atoi(strings.TrimSpace(raw)); err == nil {
		index = n
	}
	c.OK(map[string]any{"wallpaper_index": index})
}

func (a *App) saveWallpaper(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	f, isNum := c.Numeric("wallpaper_index")
	if !isNum {
		c.Fail(400, "参数 wallpaper_index 格式不正确")
		return
	}
	index := int(f)
	if index < 0 {
		index = 0
	}
	if err := a.Store.SetOption(c.R.Context(), "wallpaper_index", strconv.Itoa(index)); err != nil {
		c.ServerErrorMsg(err, "保存失败，请稍后重试")
		return
	}
	c.JSON(200, "已保存", map[string]any{"wallpaper_index": index})
}
