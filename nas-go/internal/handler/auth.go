package handler

import (
	"crypto/rand"
	"crypto/subtle"
	"encoding/hex"
	"log"
	"math/big"
	"strings"
	"time"

	"nas-go/internal/service"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

// isAllowedLoginMobile 判断手机号是否在后缀白名单里。
// 白名单来自 .env 的 LOGIN_MOBILE_SUFFIXES（逗号分隔），没配时不允许任何号码登录。
func (a *App) isAllowedLoginMobile(mobile string) bool {
	raw := a.Cfg.GetDefault("LOGIN_MOBILE_SUFFIXES", "")
	for _, suffix := range strings.Split(raw, ",") {
		suffix = strings.TrimSpace(suffix)
		if suffix != "" && strings.HasSuffix(mobile, suffix) {
			return true
		}
	}
	return false
}

func randomDigits(n int, max int64) string {
	// 和 PHP str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT) 一样：
	// 取 [0, max]，左侧补 0 到 n 位。
	v, err := rand.Int(rand.Reader, big.NewInt(max+1))
	if err != nil {
		return strings.Repeat("0", n)
	}
	s := v.String()
	if len(s) < n {
		s = strings.Repeat("0", n-len(s)) + s
	}
	return s
}

func (a *App) doLogin(c *web.Ctx) {
	mobile := c.Str("mobile")
	if mobile == "" {
		c.Fail(400, "手机号不能为空")
		return
	}
	if !a.isAllowedLoginMobile(mobile) {
		c.Fail(403, "该手机号暂不允许登录")
		return
	}
	if !service.SMSConfigured(a.Cfg) {
		c.Fail(500, "短信服务未配置，请联系管理员")
		return
	}

	ctx := c.R.Context()
	user, err := a.Store.QueryOne(ctx, "SELECT id, username, mobile FROM vb_user WHERE mobile=? LIMIT 1", mobile)
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		id, err := a.Store.InsertRow(ctx, "vb_user", map[string]any{"mobile": mobile})
		if err != nil {
			c.ServerError(err)
			return
		}
		user = map[string]any{"id": id, "mobile": mobile}
	}
	userID := int(store.ToInt64(user["id"]))

	code := randomDigits(4, 9999)
	now := time.Now().Unix()

	sms, err := a.Store.QueryOne(ctx, "SELECT id FROM vb_user_sms_password WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if sms != nil {
		_, err = a.Store.Exec(ctx, "UPDATE vb_user_sms_password SET sms_password=?, create_time=? WHERE id=?",
			code, now, store.ToInt64(sms["id"]))
	} else {
		_, err = a.Store.InsertRow(ctx, "vb_user_sms_password", map[string]any{
			"user_id":      userID,
			"sms_password": code,
			"create_time":  now,
		})
	}
	if err != nil {
		c.ServerError(err)
		return
	}

	if err := service.SendSMS(ctx, a.Cfg, mobile, code); err != nil {
		log.Printf("login sms send failed: %v", err)
		_, _ = a.Store.Exec(ctx, "DELETE FROM vb_user_sms_password WHERE user_id=?", userID)
		c.Fail(500, "验证码发送失败，请稍后再试")
		return
	}

	c.OK(map[string]any{"user_id": userID})
}

func (a *App) verifyCode(c *web.Ctx) {
	mobile := c.Str("mobile")
	code := c.Str("code")
	if mobile == "" || code == "" {
		c.Fail(400, "手机号和验证码不能为空")
		return
	}
	if !a.isAllowedLoginMobile(mobile) {
		c.Fail(403, "该手机号暂不允许登录")
		return
	}

	ctx := c.R.Context()
	user, err := a.Store.QueryOne(ctx, "SELECT id, username, mobile FROM vb_user WHERE mobile=? LIMIT 1", mobile)
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		c.Fail(400, "用户不存在")
		return
	}
	userID := int(store.ToInt64(user["id"]))

	sms, err := a.Store.QueryOne(ctx, "SELECT id, sms_password, create_time FROM vb_user_sms_password WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}

	// 测试用万能验证码从 .env 的 LOGIN_UNIVERSAL_CODE 读取，留空则关闭。
	universalCode := a.Cfg.GetDefault("LOGIN_UNIVERSAL_CODE", "")
	if universalCode == "" || subtle.ConstantTimeCompare([]byte(code), []byte(universalCode)) != 1 {
		if sms == nil || rowString(sms, "sms_password") == "" || sms["create_time"] == nil {
			c.Fail(400, "请先获取验证码")
			return
		}
		if time.Now().Unix()-store.ToInt64(sms["create_time"]) > 300 {
			c.Fail(400, "验证码已过期，请重新获取")
		}
		if rowString(sms, "sms_password") != code {
			c.Fail(400, "验证码错误")
			return
		}
		_, _ = a.Store.Exec(ctx, "DELETE FROM vb_user_sms_password WHERE id=?", store.ToInt64(sms["id"]))
	}

	raw := make([]byte, 32)
	if _, err := rand.Read(raw); err != nil {
		c.ServerError(err)
		return
	}
	token := hex.EncodeToString(raw)

	if _, err := a.Store.InsertRow(ctx, "vb_user_access_token", map[string]any{
		"access_token": token,
		"user_id":      userID,
		"update_at":    time.Now().Unix(),
	}); err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{
		"user_id":      userID,
		"access_token": token,
		"username":     rowString(user, "username"),
		"mobile":       rowString(user, "mobile"),
	})
}

// demoLogin 是演示站点的免登录入口：只有访问域名命中 .env 的 DEMO_DOMAINS 时，
// 才给 8 号用户（演示账号）签发 access_token。已经发过就复用最新的一枚，
// 免得每个访客都往 vb_user_access_token 里多写一行。
func (a *App) demoLogin(c *web.Ctx) {
	if !a.isDemoMode(c.R) {
		c.Fail(403, "非演示模式")
		return
	}

	const demoUserID = 8
	ctx := c.R.Context()

	user, err := a.Store.QueryOne(ctx, "SELECT id FROM vb_user WHERE id=? LIMIT 1", demoUserID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		c.Fail(404, "演示用户不存在")
		return
	}

	token, err := a.Store.Value(ctx, "SELECT access_token FROM vb_user_access_token WHERE user_id=? ORDER BY id DESC LIMIT 1", demoUserID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if token != nil && store.ToString(token) != "" {
		c.OK(map[string]any{"user_id": demoUserID, "access_token": store.ToString(token)})
		return
	}

	raw := make([]byte, 32)
	if _, err := rand.Read(raw); err != nil {
		c.ServerError(err)
		return
	}
	newToken := hex.EncodeToString(raw)

	if _, err := a.Store.InsertRow(ctx, "vb_user_access_token", map[string]any{
		"access_token": newToken,
		"user_id":      demoUserID,
		"update_at":    time.Now().Unix(),
	}); err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{"user_id": demoUserID, "access_token": newToken})
}

// adminLogin 校验管理员账号。凭据从 .env 的 ADMIN_USERNAME / ADMIN_PASSWORD 读取，
// 没配置时直接拒绝，避免把密码写死在代码里。
func (a *App) adminLogin(c *web.Ctx) {
	adminUser := a.Cfg.GetDefault("ADMIN_USERNAME", "")
	adminPass := a.Cfg.GetDefault("ADMIN_PASSWORD", "")
	if adminUser == "" || adminPass == "" {
		c.Fail(403, "管理员登录未配置")
		return
	}
	username := c.Str("username")
	password := c.Str("password")
	userOK := subtle.ConstantTimeCompare([]byte(username), []byte(adminUser)) == 1
	passOK := subtle.ConstantTimeCompare([]byte(password), []byte(adminPass)) == 1
	if userOK && passOK {
		c.JSON(200, "登录成功", map[string]any{"username": username})
		return
	}
	c.Fail(400, "用户名或密码错误")
}
