// Package service 收着两个出站服务：阿里云短信和 SMTP 发信。
package service

import (
	"context"
	"crypto/hmac"
	"crypto/rand"
	"crypto/sha1"
	"encoding/base64"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"sort"
	"strings"
	"time"

	"nas-go/internal/config"
)

const smsEndpoint = "https://dysmsapi.aliyuncs.com/"

// SMSConfigured 判断必填项配没配。
func SMSConfigured(cfg *config.Config) bool {
	for _, key := range []string{
		"ALIYUN_SMS_ACCESS_KEY_ID",
		"ALIYUN_SMS_ACCESS_KEY_SECRET",
		"ALIYUN_SMS_SIGN_NAME",
		"ALIYUN_SMS_TEMPLATE_CODE",
	} {
		if strings.TrimSpace(cfg.GetDefault(key, "")) == "" {
			return false
		}
	}
	return true
}

// SendSMS 调阿里云 SendSms（RPC 签名，HMAC-SHA1）。
func SendSMS(ctx context.Context, cfg *config.Config, mobile, code string) error {
	keyID := strings.TrimSpace(cfg.GetDefault("ALIYUN_SMS_ACCESS_KEY_ID", ""))
	keySecret := strings.TrimSpace(cfg.GetDefault("ALIYUN_SMS_ACCESS_KEY_SECRET", ""))
	signName := strings.TrimSpace(cfg.GetDefault("ALIYUN_SMS_SIGN_NAME", ""))
	template := strings.TrimSpace(cfg.GetDefault("ALIYUN_SMS_TEMPLATE_CODE", ""))
	region := strings.TrimSpace(cfg.GetDefault("ALIYUN_SMS_REGION_ID", "cn-hangzhou"))
	if region == "" {
		region = "cn-hangzhou"
	}

	nonce := make([]byte, 16)
	if _, err := rand.Read(nonce); err != nil {
		return err
	}

	templateParam, _ := json.Marshal(map[string]string{"code": code})

	params := map[string]string{
		"AccessKeyId":      keyID,
		"Action":           "SendSms",
		"Format":           "JSON",
		"PhoneNumbers":     mobile,
		"RegionId":         region,
		"SignName":         signName,
		"SignatureMethod":  "HMAC-SHA1",
		"SignatureNonce":   hex.EncodeToString(nonce),
		"SignatureVersion": "1.0",
		"TemplateCode":     template,
		"TemplateParam":    string(templateParam),
		"Timestamp":        time.Now().UTC().Format("2006-01-02T15:04:05Z"),
		"Version":          "2017-05-25",
	}

	keys := make([]string, 0, len(params))
	for k := range params {
		keys = append(keys, k)
	}
	sort.Strings(keys)

	pairs := make([]string, 0, len(keys))
	for _, k := range keys {
		pairs = append(pairs, percentEncode(k)+"="+percentEncode(params[k]))
	}
	query := strings.Join(pairs, "&")

	stringToSign := "GET&" + percentEncode("/") + "&" + percentEncode(query)
	mac := hmac.New(sha1.New, []byte(keySecret+"&"))
	mac.Write([]byte(stringToSign))
	signature := base64.StdEncoding.EncodeToString(mac.Sum(nil))

	endpoint := smsEndpoint + "?Signature=" + percentEncode(signature) + "&" + query

	req, err := http.NewRequestWithContext(ctx, http.MethodGet, endpoint, nil)
	if err != nil {
		return err
	}
	client := &http.Client{Timeout: 15 * time.Second}
	resp, err := client.Do(req)
	if err != nil {
		return fmt.Errorf("短信接口请求失败：%w", err)
	}
	defer resp.Body.Close()

	body, err := io.ReadAll(io.LimitReader(resp.Body, 1<<20))
	if err != nil {
		return fmt.Errorf("短信接口读取失败：%w", err)
	}

	var out struct {
		Code    string `json:"Code"`
		Message string `json:"Message"`
	}
	if err := json.Unmarshal(body, &out); err != nil {
		return fmt.Errorf("短信接口返回无法解析（HTTP %d）：%s", resp.StatusCode, truncate(string(body), 200))
	}
	if out.Code != "OK" {
		return fmt.Errorf("短信接口返回 %s：%s", out.Code, out.Message)
	}
	return nil
}

// percentEncode 是阿里云要求的 RFC 3986 编码：空格 %20，星号 %2A。
func percentEncode(s string) string {
	var b strings.Builder
	for i := 0; i < len(s); i++ {
		c := s[i]
		switch {
		case c >= 'A' && c <= 'Z', c >= 'a' && c <= 'z', c >= '0' && c <= '9',
			c == '-', c == '_', c == '.', c == '~':
			b.WriteByte(c)
		default:
			b.WriteByte('%')
			b.WriteByte("0123456789ABCDEF"[c>>4])
			b.WriteByte("0123456789ABCDEF"[c&0x0f])
		}
	}
	return b.String()
}

func truncate(s string, n int) string {
	if len(s) <= n {
		return s
	}
	return s[:n]
}
