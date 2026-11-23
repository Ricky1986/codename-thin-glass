package service

import (
	"bufio"
	"context"
	"crypto/rand"
	"crypto/tls"
	"encoding/base64"
	"encoding/hex"
	"fmt"
	"net"
	"strconv"
	"strings"
	"time"

	"nas-go/internal/config"
	"nas-go/internal/store"
)

// MailerConfigured 判断 SMTP_HOST 配没配。
func MailerConfigured(cfg *config.Config) bool {
	return strings.TrimSpace(cfg.GetDefault("SMTP_HOST", "")) != ""
}

// SendMail 发一封纯文本邮件。失败返回带服务器原话的 error。
func SendMail(ctx context.Context, cfg *config.Config, st *store.Store, to, subject, body string) error {
	host := strings.TrimSpace(cfg.GetDefault("SMTP_HOST", ""))
	if host == "" {
		return fmt.Errorf("SMTP 未配置")
	}

	port := cfg.Int("SMTP_PORT", 0)
	if port <= 0 {
		port = 465
	}

	secure := strings.ToLower(strings.TrimSpace(cfg.GetDefault("SMTP_SECURE", "")))
	if secure == "" {
		if port == 465 {
			secure = "ssl"
		} else {
			secure = "tls"
		}
	}

	user := cfg.GetDefault("SMTP_USER", "")
	pass := cfg.GetDefault("SMTP_PASS", "")

	from := strings.TrimSpace(cfg.GetDefault("SMTP_FROM", ""))
	if from == "" {
		from = user
	}
	if from == "" {
		return fmt.Errorf("SMTP_FROM 未配置")
	}

	helo := "localhost"
	if at := strings.LastIndex(from, "@"); at >= 0 {
		if domain := from[at+1:]; domain != "" {
			helo = domain
		}
	}

	addr := net.JoinHostPort(host, strconv.Itoa(port))
	dialer := &net.Dialer{Timeout: 15 * time.Second}

	var conn net.Conn
	var err error
	if secure == "ssl" {
		conn, err = tls.DialWithDialer(dialer, "tcp", addr, &tls.Config{ServerName: host})
	} else {
		conn, err = dialer.DialContext(ctx, "tcp", addr)
	}
	if err != nil {
		return fmt.Errorf("连不上 SMTP 服务器：%w", err)
	}
	defer conn.Close()
	_ = conn.SetDeadline(time.Now().Add(60 * time.Second))

	c := &smtpClient{conn: conn, r: bufio.NewReader(conn), host: host}

	if err := c.expect(220); err != nil {
		return err
	}
	if err := c.command("EHLO "+helo, 250); err != nil {
		return err
	}

	if secure == "tls" {
		if err := c.command("STARTTLS", 220); err != nil {
			return err
		}
		tlsConn := tls.Client(conn, &tls.Config{ServerName: host})
		if err := tlsConn.HandshakeContext(ctx); err != nil {
			return fmt.Errorf("STARTTLS 握手失败：%w", err)
		}
		conn = tlsConn
		c.conn = tlsConn
		c.r = bufio.NewReader(tlsConn)
		if err := c.command("EHLO "+helo, 250); err != nil {
			return err
		}
	}

	if user != "" {
		if err := c.command("AUTH LOGIN", 334); err != nil {
			return err
		}
		if err := c.command(base64.StdEncoding.EncodeToString([]byte(user)), 334); err != nil {
			return err
		}
		if err := c.command(base64.StdEncoding.EncodeToString([]byte(pass)), 235); err != nil {
			return err
		}
	}

	if err := c.command("MAIL FROM:<"+from+">", 250); err != nil {
		return err
	}
	if err := c.command("RCPT TO:<"+to+">", 250, 251); err != nil {
		return err
	}
	if err := c.command("DATA", 354); err != nil {
		return err
	}
	if _, err := c.conn.Write([]byte(buildMessage(cfg, st, from, to, subject, body, helo))); err != nil {
		return fmt.Errorf("写入邮件内容失败：%w", err)
	}
	if err := c.expect(250); err != nil {
		return err
	}

	// QUIT 是礼貌，收没收到都不影响这封信已经发出去了
	_, _ = c.conn.Write([]byte("QUIT\r\n"))
	return nil
}

type smtpClient struct {
	conn net.Conn
	r    *bufio.Reader
	host string
}

func (c *smtpClient) command(line string, codes ...int) error {
	if _, err := c.conn.Write([]byte(line + "\r\n")); err != nil {
		return fmt.Errorf("SMTP 写入失败：%w", err)
	}
	return c.expect(codes...)
}

func (c *smtpClient) expect(codes ...int) error {
	var full strings.Builder
	for {
		line, err := c.r.ReadString('\n')
		if err != nil {
			return fmt.Errorf("SMTP 连接中断：%w", err)
		}
		full.WriteString(strings.TrimRight(line, "\r\n"))
		full.WriteByte(' ')

		if len(line) < 3 {
			continue
		}
		code, convErr := strconv.Atoi(line[:3])
		if convErr != nil {
			continue
		}
		// 多行回复的中间行是「250-」，以空格或行尾结束的才是最后一行
		if len(line) > 3 && line[3] == '-' {
			continue
		}
		for _, want := range codes {
			if code == want {
				return nil
			}
		}
		return fmt.Errorf("SMTP 返回 %s", strings.TrimSpace(full.String()))
	}
}

func buildMessage(cfg *config.Config, st *store.Store, from, to, subject, body, helo string) string {
	name := strings.TrimSpace(cfg.GetDefault("SMTP_FROM_NAME", ""))
	if name == "" {
		if v, err := st.OptionValue(context.Background(), "instance_name"); err == nil {
			name = strings.TrimSpace(v)
		}
	}
	if name == "" {
		name = "可类云"
	}

	idBytes := make([]byte, 8)
	_, _ = rand.Read(idBytes)

	headers := []string{
		"Date: " + time.Now().In(st.Loc).Format(time.RFC1123Z),
		"From: " + encodeHeader(name) + " <" + from + ">",
		"To: <" + to + ">",
		"Subject: " + encodeHeader(subject),
		"Message-ID: <" + hex.EncodeToString(idBytes) + "@" + helo + ">",
		"MIME-Version: 1.0",
		"Content-Type: text/plain; charset=UTF-8",
		"Content-Transfer-Encoding: base64",
	}

	var b strings.Builder
	b.WriteString(strings.Join(headers, "\r\n"))
	b.WriteString("\r\n\r\n")

	encoded := base64.StdEncoding.EncodeToString([]byte(body))
	for len(encoded) > 76 {
		b.WriteString(encoded[:76])
		b.WriteString("\r\n")
		encoded = encoded[76:]
	}
	b.WriteString(encoded)
	b.WriteString("\r\n.\r\n")
	return b.String()
}

// encodeHeader 把中文显示名 / 标题编成 =?UTF-8?B?...?=，纯 ASCII 原样用。
func encodeHeader(text string) string {
	if text == "" {
		return ""
	}
	ascii := true
	for i := 0; i < len(text); i++ {
		if text[i] < 0x20 || text[i] > 0x7e {
			ascii = false
			break
		}
	}
	if ascii {
		return text
	}
	return "=?UTF-8?B?" + base64.StdEncoding.EncodeToString([]byte(text)) + "?="
}
