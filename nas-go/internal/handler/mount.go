package handler

import (
	"encoding/json"
	"io/fs"
	"os"
	"path/filepath"
	"strings"
	"unicode/utf8"

	"nas-go/internal/disk"
	"nas-go/internal/web"
)

const (
	mountOptionKey = "mount_disks"
	maxMounts      = 10
	mountNameMax   = 20
	mountPathMax   = 120
	mountScanMax   = 20000
	mountTypeLocal = "本机盘"
)

type mountItem struct {
	Name string `json:"name"`
	Path string `json:"path"`
}

var defaultMounts = []mountItem{{Name: "默认磁盘", Path: "/drive"}}

func (a *App) mountLoad(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	list, err := a.readMounts(c)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"list": a.withMountStatus(list)})
}

func (a *App) mountSave(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}

	raw, exists := c.Raw("mounts")
	if !exists || raw == nil {
		c.Fail(400, "缺少参数 mounts")
		return
	}
	s, isStr := raw.(string)
	if !isStr {
		c.Fail(400, "参数 mounts 格式不正确")
		return
	}

	var items []any
	if err := json.Unmarshal([]byte(s), &items); err != nil || items == nil {
		c.Fail(400, "参数 mounts 不是合法的 JSON 数组")
		return
	}
	if len(items) > maxMounts {
		c.Fail(400, "最多只能挂载 10 块磁盘")
		return
	}

	save := make([]mountItem, 0, len(items))
	seen := make(map[string]struct{}, len(items))
	for _, item := range items {
		m, ok := item.(map[string]any)
		if !ok {
			c.Fail(400, "磁盘格式不正确")
			return
		}
		nameRaw, nameOK := m["name"].(string)
		pathRaw, pathOK := m["path"].(string)
		if !nameOK || !pathOK {
			c.Fail(400, "磁盘名称和挂载路径都不能为空")
			return
		}

		name, err := normalizeMountName(nameRaw)
		if err != nil {
			c.Fail(400, err.Error())
			return
		}
		path, err := normalizeMountPath(pathRaw)
		if err != nil {
			c.Fail(400, err.Error())
			return
		}
		if _, dup := seen[path]; dup {
			c.Fail(400, "挂载路径 "+path+" 重复")
			return
		}
		seen[path] = struct{}{}
		save = append(save, mountItem{Name: name, Path: path})
	}

	// 先把目录建好再落库：建不出来时库里的配置还是上一次的
	for _, m := range save {
		dir := filepath.Join(a.Cfg.PublicDir, filepath.FromSlash(m.Path))
		if st, err := os.Stat(dir); err == nil && st.IsDir() {
			continue
		}
		if err := os.MkdirAll(dir, 0o755); err != nil {
			if st, statErr := os.Stat(dir); statErr != nil || !st.IsDir() {
				c.Fail(500, "目录 "+m.Path+" 创建失败，请检查 public 目录的写权限")
				return
			}
		}
	}

	if err := a.Store.SetOption(c.R.Context(), mountOptionKey, compactJSON(save)); err != nil {
		c.ServerErrorMsg(err, "保存失败，请稍后重试")
		return
	}

	c.JSON(200, "已保存", map[string]any{"list": a.withMountStatus(save)})
}

func (a *App) readMounts(c *web.Ctx) ([]mountItem, error) {
	raw, err := a.Store.OptionValue(c.R.Context(), mountOptionKey)
	if err != nil {
		return nil, err
	}
	if raw == "" {
		return defaultMounts, nil
	}

	var items []any
	if err := json.Unmarshal([]byte(raw), &items); err != nil || items == nil {
		return defaultMounts, nil
	}

	out := make([]mountItem, 0, len(items))
	for _, item := range items {
		m, ok := item.(map[string]any)
		if !ok {
			continue
		}
		name, err1 := normalizeMountName(storeString(m["name"]))
		path, err2 := normalizeMountPath(storeString(m["path"]))
		if err1 != nil || err2 != nil {
			continue
		}
		out = append(out, mountItem{Name: name, Path: path})
	}
	return out, nil
}

func storeString(v any) string {
	if s, ok := v.(string); ok {
		return s
	}
	return ""
}

func (a *App) withMountStatus(list []mountItem) []map[string]any {
	out := make([]map[string]any, 0, len(list))
	for _, m := range list {
		out = append(out, map[string]any{
			"name":   m.Name,
			"path":   m.Path,
			"type":   mountTypeLocal,
			"status": a.scanMount(filepath.Join(a.Cfg.PublicDir, filepath.FromSlash(m.Path))),
		})
	}
	return out
}

func (a *App) scanMount(dir string) map[string]any {
	total, free := disk.CapacityOf(dir)

	st, err := os.Stat(dir)
	if err != nil || !st.IsDir() {
		return map[string]any{
			"exists": false, "files": 0, "bytes": 0,
			"total": int64Ptr(total), "free": int64Ptr(free),
		}
	}

	files := 0
	var bytes int64
	_ = filepath.WalkDir(dir, func(_ string, d fs.DirEntry, err error) error {
		if err != nil {
			return nil
		}
		if !d.Type().IsRegular() {
			return nil
		}
		files++
		if info, infoErr := d.Info(); infoErr == nil {
			bytes += info.Size()
		}
		if files >= mountScanMax {
			return filepath.SkipAll
		}
		return nil
	})

	return map[string]any{
		"exists": true, "files": files, "bytes": bytes,
		"total": int64Ptr(total), "free": int64Ptr(free),
	}
}

func int64Ptr(p *int64) any {
	if p == nil {
		return nil
	}
	return *p
}

func normalizeMountName(raw string) (string, error) {
	if !utf8.ValidString(raw) {
		return "", errorf("磁盘名称编码不正确")
	}
	name := trim(raw)
	if name == "" {
		return "", errorf("磁盘名称不能为空")
	}
	if runeLen(name) > mountNameMax {
		return "", errorf("磁盘名称不能超过 %d 个字符", mountNameMax)
	}
	if controlRe.MatchString(name) {
		return "", errorf("磁盘名称不能包含换行或控制字符")
	}
	if strings.ContainsAny(name, "<>") {
		return "", errorf("磁盘名称不能包含 < 或 >")
	}
	return name, nil
}

func normalizeMountPath(raw string) (string, error) {
	if !utf8.ValidString(raw) {
		return "", errorf("挂载路径编码不正确")
	}
	path := trim(raw)
	if path == "" {
		return "", errorf("挂载路径不能为空")
	}
	if runeLen(path) > mountPathMax {
		return "", errorf("挂载路径不能超过 %d 个字符", mountPathMax)
	}
	if spaceCtlRe.MatchString(path) {
		return "", errorf("挂载路径不能包含空格或换行")
	}
	if strings.ContainsAny(path, "<>'\"`\\") {
		return "", errorf("挂载路径包含非法字符")
	}

	segments := make([]string, 0, 4)
	for _, seg := range strings.Split(path, "/") {
		if seg == "" || seg == "." {
			continue
		}
		if seg == ".." {
			return "", errorf("挂载路径不能包含 ..")
		}
		segments = append(segments, seg)
	}
	if len(segments) == 0 {
		return "", errorf("挂载路径不能是站点根目录")
	}
	return "/" + strings.Join(segments, "/"), nil
}
