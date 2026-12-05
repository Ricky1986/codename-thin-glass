package handler

import (
	"context"
	"net"
	"net/http"
	"strings"

	"nas-go/internal/web"
)

// currentDomain 取本次请求的域名（去掉端口）。
// nginx 反代时已经用 proxy_set_header Host $host 把浏览器访问的域名传过来。
func currentDomain(r *http.Request) string {
	host := strings.TrimSpace(r.Host)
	if h, _, err := net.SplitHostPort(host); err == nil {
		host = h
	}
	return host
}

// siteDomain 返回当前请求使用的域名，供静态页展示。
func (a *App) siteDomain(c *web.Ctx) {
	c.W.Header().Set("Cache-Control", "no-store")
	c.OK(map[string]any{"domain": currentDomain(c.R)})
}

// isDemoMode 判断当前访问域名是否命中 .env 里的 DEMO_DOMAINS。
// DEMO_DOMAINS 是逗号分隔的域名列表，可填多个；没配时永远返回 false。
func (a *App) isDemoMode(r *http.Request) bool {
	domain := currentDomain(r)
	if domain == "" {
		return false
	}
	for _, item := range strings.Split(a.Cfg.GetDefault("DEMO_DOMAINS", ""), ",") {
		item = strings.TrimSpace(item)
		if item != "" && strings.EqualFold(domain, item) {
			return true
		}
	}
	return false
}

func (a *App) siteDemoMode(c *web.Ctx) {
	c.W.Header().Set("Cache-Control", "no-store")
	c.OK(map[string]any{"demo_mode": a.isDemoMode(c.R)})
}

func (a *App) instanceAdd(c *web.Ctx) {
	c.OK(map[string]any{
		"claycms": true,
		"name":    "可类云",
		"logo":    "https://www.class4ever.com/fff2.png",
	})
}

// recent 是 GET/POST /index/recent：读或写桌面「最近使用」。
func (a *App) recent(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()

	if !c.Post() {
		raw, err := a.Store.Value(ctx, "SELECT desktop_web_recent FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
		if err != nil {
			c.ServerError(err)
			return
		}
		list := decodeStringList(raw)
		if list == nil {
			list = []string{}
		}
		c.OK(map[string]any{"recent": list})
		return
	}

	url := trim(c.Str("url"))
	if url == "" {
		c.Fail(400, "url 参数不能为空")
		return
	}

	raw, err := a.Store.Value(ctx, "SELECT desktop_web_recent FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	list := decodeStringList(raw)
	if list == nil {
		list = []string{}
	}

	next := make([]string, 0, len(list)+1)
	next = append(next, url)
	for _, item := range list {
		if item != url {
			next = append(next, item)
		}
	}

	if err := a.putUserOption(ctx, userID, "desktop_web_recent", compactJSON(next)); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"recent": next})
}

// putUserOption 往 vb_user_app_option 写一列；行不存在就现插一行。
func (a *App) putUserOption(ctx context.Context, userID int, column, value string) error {
	exists, err := a.Store.QueryOne(ctx, "SELECT id FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		return err
	}
	if exists != nil {
		_, err = a.Store.Exec(ctx, "UPDATE vb_user_app_option SET `"+column+"`=? WHERE user_id=?", value, userID)
		return err
	}
	_, err = a.Store.InsertRow(ctx, "vb_user_app_option", map[string]any{
		"user_id": userID,
		column:    value,
	})
	return err
}

func (a *App) usersMembers(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT id, username, display_name, avatar, sign, create_at FROM vb_user ORDER BY id ASC")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(rows)
}

func (a *App) usersCount(c *web.Ctx) {
	if _, ok := c.Auth(); !ok {
		return
	}
	n, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) FROM vb_user")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"count": n})
}

func (a *App) usersInfo(c *web.Ctx) {
	currentID, ok := c.Auth()
	if !ok {
		return
	}

	userID := c.Int("user_id", 0)
	username := trim(c.Str("username"))

	const fields = "SELECT id, username, display_name, dist_id, avatar, sign, sex, birthday, age_is_public FROM vb_user"

	var (
		user map[string]any
		err  error
	)
	if userID <= 0 && username != "" {
		user, err = a.Store.QueryOne(c.R.Context(), fields+" WHERE username=? LIMIT 1", username)
	} else {
		if userID <= 0 {
			userID = currentID
		}
		user, err = a.Store.QueryOne(c.R.Context(), fields+" WHERE id=? LIMIT 1", userID)
	}
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		c.Fail(404, "用户不存在")
		return
	}
	c.OK(user)
}

func (a *App) usersChat(c *web.Ctx) {
	// 原来的 chat() 渲染的模板已经删掉，这里不再假装有页面。
	c.Fail(404, "页面不存在")
}
