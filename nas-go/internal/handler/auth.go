package handler

import (
	"crypto/rand"
	"encoding/hex"
	"log"
	"math/big"
	"strings"
	"time"

	"nas-go/internal/service"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

// isAllowedLoginMobile 是登录验证码的号码白名单，内部测试阶段写死。
func isAllowedLoginMobile(mobile string) bool {
	return strings.HasSuffix(mobile, "0413") || strings.HasSuffix(mobile, "6413")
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
	if !isAllowedLoginMobile(mobile) {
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
	if !isAllowedLoginMobile(mobile) {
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

	// TODO(原样保留): 测试用万能验证码，将来删掉
	if code != "9527" {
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

func (a *App) adminLogin(c *web.Ctx) {
	username := c.Str("username")
	password := c.Str("password")
	if username == "ricky" && password == "admin888" {
		c.JSON(200, "登录成功", map[string]any{"username": username})
		return
	}
	c.Fail(400, "用户名或密码错误")
}
