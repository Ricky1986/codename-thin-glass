// Package install 是首次安装用的最小 HTTP 服务。
//
// 数据库还没配置时 main 不会去连库，而是把请求交给这里：
// 安装页通过 /install/test 试连，通过 /install/run 建表并把配置写回 .env。
// 配置写完后 main 重新读取 .env，切回正常服务，不需要重启容器。
package install

import (
	"context"
	"database/sql"
	"errors"
	"fmt"
	"log"
	"net"
	"net/http"
	"os"
	"path/filepath"
	"regexp"
	"sort"
	"strconv"
	"strings"
	"sync"
	"time"

	"github.com/go-sql-driver/mysql"

	"nas-go/internal/config"
	"nas-go/internal/web"
)

const (
	connectTimeout = 8 * time.Second
	queryTimeout   = 15 * time.Second
	ddlTimeout     = 60 * time.Second
)

// Server 只处理安装相关的几个接口，不依赖数据库连接池。
type Server struct {
	cfg  *config.Config
	done chan<- struct{}
	mux  *http.ServeMux

	mu      sync.Mutex
	running bool
}

// New 组装安装服务。done 在 .env 写成功、建表完成后收到一个信号。
func New(cfg *config.Config, done chan<- struct{}) *Server {
	s := &Server{cfg: cfg, done: done, mux: http.NewServeMux()}
	s.mux.HandleFunc("/think", s.think)
	s.mux.HandleFunc("/install/status", s.status)
	s.mux.HandleFunc("/install/test", s.test)
	s.mux.HandleFunc("/install/run", s.run)
	return s
}

func (s *Server) ServeHTTP(w http.ResponseWriter, r *http.Request) {
	s.mux.ServeHTTP(w, r)
}

func (s *Server) think(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "text/html; charset=utf-8")
	_, _ = w.Write([]byte("hello,ThinkPHP6!"))
}

// status 给安装页做初始化和轮询用。
func (s *Server) status(w http.ResponseWriter, r *http.Request) {
	if !requireMethod(w, r, http.MethodGet) {
		return
	}
	w.Header().Set("Cache-Control", "no-store")
	c := web.NewCtx(w, r, nil)
	c.OK(map[string]any{
		"installed":     false,
		"db_configured": s.cfg.DBConfigured(),
		"env_file":      s.cfg.EnvFile,
		"env_writable":  envWritable(s.cfg.EnvFile),
		"table_count":   len(schemaKnownNames),
		"values": map[string]any{
			"host": s.cfg.GetDefault("DB_HOST", ""),
			"port": s.cfg.GetDefault("DB_PORT", "3306"),
			"name": s.cfg.GetDefault("DB_NAME", ""),
			"user": s.cfg.GetDefault("DB_USER", ""),
		},
	})
}

func (s *Server) test(w http.ResponseWriter, r *http.Request) {
	if !requireMethod(w, r, http.MethodPost) {
		return
	}
	c := web.NewCtx(w, r, nil)

	p, err := parseParams(c)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	insp, err := inspect(p)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}
	defer insp.db.Close()

	if !insp.canInstall {
		c.Fail(400, insp.message)
		return
	}

	c.OK(map[string]any{
		"host":        p.Host,
		"database":    p.Name,
		"version":     insp.version,
		"table_count": len(insp.existing),
		"retryable":   len(insp.existing) > 0,
		"message":     insp.message,
	})
}

func (s *Server) run(w http.ResponseWriter, r *http.Request) {
	if !requireMethod(w, r, http.MethodPost) {
		return
	}
	c := web.NewCtx(w, r, nil)

	s.mu.Lock()
	if s.running {
		s.mu.Unlock()
		c.Fail(409, "安装正在进行，请稍候")
		return
	}
	s.running = true
	s.mu.Unlock()
	defer func() {
		s.mu.Lock()
		s.running = false
		s.mu.Unlock()
	}()

	p, err := parseParams(c)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	insp, err := inspect(p)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}
	defer insp.db.Close()

	if !insp.canInstall {
		c.Fail(400, insp.message)
		return
	}

	if err := createTables(insp.db); err != nil {
		c.Fail(500, err.Error())
		return
	}

	ctx, cancel := context.WithTimeout(context.Background(), queryTimeout)
	missing, err := missingTables(ctx, insp.db, p.Name)
	cancel()
	if err != nil {
		c.Fail(500, "建表后检查失败："+err.Error())
		return
	}
	if len(missing) > 0 {
		c.Fail(500, "以下表没有建成功："+strings.Join(missing, "、"))
		return
	}

	if err := writeEnvFile(s.cfg.EnvFile, p); err != nil {
		c.Fail(500, "数据表已创建，但写入 .env 失败："+err.Error())
		return
	}

	log.Printf("安装完成：数据库 %s@%s:%s，共 %d 张表，配置已写入 %s",
		p.Name, p.Host, p.Port, len(schemaKnownNames), s.cfg.EnvFile)

	c.OK(map[string]any{
		"database":   p.Name,
		"version":    insp.version,
		"tables":     len(schemaKnownNames),
		"env_file":   s.cfg.EnvFile,
		"restarting": true,
	})

	// 响应已经写出，通知 main 关掉安装服务、重新加载 .env。
	select {
	case s.done <- struct{}{}:
	default:
	}
}

func requireMethod(w http.ResponseWriter, r *http.Request, want string) bool {
	if r.Method == want || (want == http.MethodGet && r.Method == http.MethodHead) {
		return true
	}
	web.NewCtx(w, r, nil).Fail(405, "该接口仅支持 "+want)
	return false
}

// ===== 参数 =====

type params struct {
	Host string
	Port string
	Name string
	User string
	Pass string
}

var dbNameRe = regexp.MustCompile(`^[A-Za-z0-9_$-]+$`)

func parseParams(c *web.Ctx) (params, error) {
	p := params{
		Host: strings.TrimSpace(c.Str("host")),
		Port: strings.TrimSpace(c.StrDefault("port", "3306")),
		Name: strings.TrimSpace(c.Str("name")),
		User: strings.TrimSpace(c.Str("user")),
		Pass: c.Str("pass"),
	}

	host, err := normalizeHost(p.Host)
	if err != nil {
		return p, err
	}
	p.Host = host

	port, err := strconv.Atoi(p.Port)
	if err != nil || port < 1 || port > 65535 {
		return p, errors.New("端口要填 1 到 65535 之间的数字")
	}
	p.Port = strconv.Itoa(port)

	if p.Name == "" {
		return p, errors.New("请填写数据库名")
	}
	if len(p.Name) > 64 || !dbNameRe.MatchString(p.Name) {
		return p, errors.New("数据库名只能包含字母、数字、下划线、美元符号和短横线")
	}
	if p.User == "" {
		return p, errors.New("请填写数据库用户名")
	}
	if hasControl(p.User) {
		return p, errors.New("数据库用户名不能包含换行或控制字符")
	}
	if hasControl(p.Pass) {
		return p, errors.New("数据库密码不能包含换行或控制字符")
	}
	return p, nil
}

func hasControl(s string) bool {
	for _, r := range s {
		if r < 0x20 || r == 0x7f {
			return true
		}
	}
	return false
}

func normalizeHost(raw string) (string, error) {
	h := strings.TrimSpace(raw)
	if h == "" {
		return "", errors.New("请填写数据库地址")
	}
	if strings.HasPrefix(h, "[") && strings.HasSuffix(h, "]") {
		h = h[1 : len(h)-1]
	}
	if strings.ContainsAny(h, " \t\r\n") || hasControl(h) {
		return "", errors.New("数据库地址不能包含空格或控制字符")
	}
	if net.ParseIP(h) != nil {
		return h, nil
	}
	lower := strings.ToLower(h)
	if strings.HasPrefix(lower, "http://") || strings.HasPrefix(lower, "https://") {
		return "", errors.New("数据库地址只填主机名，不要带 http:// 或 https://")
	}
	if strings.Contains(h, ":") {
		return "", errors.New("数据库地址不要带端口，端口请填在下一项")
	}
	if strings.ContainsAny(h, "/\\?#@") || len(h) > 255 {
		return "", errors.New("数据库地址格式不正确")
	}
	return h, nil
}

// ===== 连接与检查 =====

type tableInfo struct {
	Name string
	Type string
}

type inspection struct {
	db         *sql.DB
	version    string
	existing   []tableInfo
	canInstall bool
	message    string
}

func openDB(p params, dbName string) (*sql.DB, error) {
	mc := mysql.NewConfig()
	mc.Net = "tcp"
	mc.Addr = net.JoinHostPort(p.Host, p.Port)
	mc.User = p.User
	mc.Passwd = p.Pass
	mc.DBName = dbName
	mc.ParseTime = false
	mc.Timeout = connectTimeout
	// 建表在 serverless 数据库唤醒时可能很慢，给足读写时间。
	mc.ReadTimeout = 60 * time.Second
	mc.WriteTimeout = 60 * time.Second
	mc.Params = map[string]string{"charset": "utf8mb4"}

	connector, err := mysql.NewConnector(mc)
	if err != nil {
		return nil, fmt.Errorf("连接参数不正确：%w", err)
	}
	db := sql.OpenDB(connector)
	db.SetMaxOpenConns(2)
	db.SetMaxIdleConns(1)
	db.SetConnMaxLifetime(time.Minute)
	return db, nil
}

func inspect(p params) (*inspection, error) {
	// 先不指定库连一次，用来区分「账号密码错」和「库不存在」。
	server, err := openDB(p, "")
	if err != nil {
		return nil, err
	}
	if err := ping(server); err != nil {
		server.Close()
		return nil, fmt.Errorf("%s（%v）", friendlyDBError(err), err)
	}

	var exists int
	ctx, cancel := context.WithTimeout(context.Background(), queryTimeout)
	err = server.QueryRowContext(ctx,
		"SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?", p.Name).Scan(&exists)
	cancel()
	server.Close()
	if err != nil {
		return nil, fmt.Errorf("检查数据库是否存在失败：%v", err)
	}
	if exists == 0 {
		return nil, fmt.Errorf("数据库 %s 不存在，请先在 MySQL 里创建一个空库", p.Name)
	}

	db, err := openDB(p, p.Name)
	if err != nil {
		return nil, err
	}
	ok := false
	defer func() {
		if !ok {
			db.Close()
		}
	}()
	if err := ping(db); err != nil {
		return nil, fmt.Errorf("%s（%v）", friendlyDBError(err), err)
	}

	insp := &inspection{db: db}

	ctx, cancel = context.WithTimeout(context.Background(), queryTimeout)
	err = db.QueryRowContext(ctx, "SELECT VERSION()").Scan(&insp.version)
	cancel()
	if err != nil {
		return nil, fmt.Errorf("读取数据库版本失败：%v", err)
	}

	ctx, cancel = context.WithTimeout(context.Background(), queryTimeout)
	rows, err := db.QueryContext(ctx,
		"SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME", p.Name)
	if err != nil {
		cancel()
		return nil, fmt.Errorf("读取数据库表失败：%v", err)
	}
	for rows.Next() {
		var t tableInfo
		if err := rows.Scan(&t.Name, &t.Type); err != nil {
			rows.Close()
			cancel()
			return nil, fmt.Errorf("读取数据库表失败：%v", err)
		}
		insp.existing = append(insp.existing, t)
	}
	err = rows.Err()
	rows.Close()
	cancel()
	if err != nil {
		return nil, fmt.Errorf("读取数据库表失败：%v", err)
	}

	var unknown, nonEmpty []string
	for _, t := range insp.existing {
		if _, known := schemaKnownNames[t.Name]; !known || !strings.EqualFold(t.Type, "BASE TABLE") {
			unknown = append(unknown, t.Name)
			continue
		}
		ctx, cancel := context.WithTimeout(context.Background(), queryTimeout)
		var hasRow int
		q := "SELECT EXISTS(SELECT 1 FROM `" + strings.ReplaceAll(t.Name, "`", "``") + "` LIMIT 1)"
		err := db.QueryRowContext(ctx, q).Scan(&hasRow)
		cancel()
		if err != nil {
			return nil, fmt.Errorf("检查表 %s 是否为空失败：%v", t.Name, err)
		}
		if hasRow == 1 {
			nonEmpty = append(nonEmpty, t.Name)
		}
	}

	insp.canInstall = true
	switch {
	case len(unknown) > 0:
		insp.canInstall = false
		insp.message = "数据库不是空的，已有这些表：" + joinNames(unknown) + "。请换一个空库再安装"
	case len(nonEmpty) > 0:
		insp.canInstall = false
		insp.message = "数据库里的表已经有数据（" + joinNames(nonEmpty) + "），为了避免覆盖，安装已停止"
	case len(insp.existing) > 0:
		insp.message = "检测到上次安装留下的空表，会补建缺失的表后继续"
	default:
		insp.message = "数据库为空，可以安装"
	}

	ok = true
	return insp, nil
}

func ping(db *sql.DB) error {
	ctx, cancel := context.WithTimeout(context.Background(), connectTimeout)
	defer cancel()
	return db.PingContext(ctx)
}

func createTables(db *sql.DB) error {
	for _, stmt := range schemaStatementList {
		ctx, cancel := context.WithTimeout(context.Background(), ddlTimeout)
		_, err := db.ExecContext(ctx, stmt)
		cancel()
		if err != nil {
			return fmt.Errorf("创建表 %s 失败：%s", tableNameOf(stmt), ddlError(err))
		}
	}
	return nil
}

func missingTables(ctx context.Context, db *sql.DB, dbName string) ([]string, error) {
	rows, err := db.QueryContext(ctx,
		"SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?", dbName)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	got := make(map[string]struct{}, len(schemaKnownNames))
	for rows.Next() {
		var name string
		if err := rows.Scan(&name); err != nil {
			return nil, err
		}
		got[name] = struct{}{}
	}
	if err := rows.Err(); err != nil {
		return nil, err
	}

	var missing []string
	for name := range schemaKnownNames {
		if _, ok := got[name]; !ok {
			missing = append(missing, name)
		}
	}
	sort.Strings(missing)
	return missing, nil
}

func tableNameOf(stmt string) string {
	if m := createTableRe.FindStringSubmatch(stmt); m != nil {
		return m[1]
	}
	return "?"
}

func joinNames(names []string) string {
	const max = 12
	if len(names) <= max {
		return strings.Join(names, "、")
	}
	return strings.Join(names[:max], "、") + fmt.Sprintf(" 等 %d 张", len(names))
}

func friendlyDBError(err error) string {
	var me *mysql.MySQLError
	if errors.As(err, &me) {
		switch me.Number {
		case 1045:
			return "用户名或密码错误"
		case 1049:
			return "数据库不存在"
		case 1044:
			return "该账号没有访问这个数据库的权限"
		case 1130:
			return "数据库不允许这台机器连接"
		case 2003:
			return "连不上数据库，请检查地址和端口"
		}
		return fmt.Sprintf("数据库返回错误 %d：%s", me.Number, me.Message)
	}
	if errors.Is(err, context.DeadlineExceeded) {
		return "连接数据库超时"
	}
	msg := strings.ToLower(err.Error())
	switch {
	case strings.Contains(msg, "no such host"):
		return "找不到数据库地址"
	case strings.Contains(msg, "connection refused"):
		return "数据库拒绝了连接，请检查地址和端口"
	case strings.Contains(msg, "i/o timeout"), strings.Contains(msg, "context deadline"):
		return "连接数据库超时"
	}
	return "连接数据库失败"
}

func ddlError(err error) string {
	var me *mysql.MySQLError
	if errors.As(err, &me) {
		switch me.Number {
		case 1044, 1142:
			return "数据库账号没有建表权限"
		}
		return fmt.Sprintf("MySQL 返回错误 %d：%s", me.Number, me.Message)
	}
	return err.Error()
}

// ===== .env =====

var envKeyRe = regexp.MustCompile(`^([A-Za-z_][A-Za-z0-9_]*)\s*=`)

func writeEnvFile(path string, p params) error {
	if path == "" {
		return errors.New("找不到 .env 的写入路径")
	}

	base, err := os.ReadFile(path)
	switch {
	case err == nil:
		// 空文件就补一份完整模板，否则保留用户已有的其他配置，只改数据库这几项。
		if strings.TrimSpace(string(base)) == "" {
			base = []byte(defaultEnvTemplate)
		}
	case os.IsNotExist(err):
		base = []byte(defaultEnvTemplate)
	default:
		if st, statErr := os.Stat(path); statErr == nil && st.IsDir() {
			return fmt.Errorf("%s 是一个目录，宿主机上需要先创建空的 .env 文件", path)
		}
		return err
	}

	updates := map[string]string{
		"DB_TYPE":    "mysql",
		"DB_HOST":    p.Host,
		"DB_PORT":    p.Port,
		"DB_NAME":    p.Name,
		"DB_USER":    p.User,
		"DB_PASS":    p.Pass,
		"DB_CHARSET": "utf8mb4",
	}
	content := updateEnv(string(base), updates)

	if err := os.MkdirAll(filepath.Dir(path), 0o755); err != nil {
		return err
	}
	f, err := os.OpenFile(path, os.O_WRONLY|os.O_CREATE|os.O_TRUNC, 0o600)
	if err != nil {
		return err
	}
	if _, err := f.WriteString(content); err != nil {
		f.Close()
		return err
	}
	if err := f.Sync(); err != nil {
		f.Close()
		return err
	}
	return f.Close()
}

// updateEnv 替换已有的键、追加缺少的键，其余行（注释、SMTP、短信密钥）原样保留。
func updateEnv(content string, updates map[string]string) string {
	content = strings.ReplaceAll(content, "\r\n", "\n")
	lines := strings.Split(content, "\n")
	seen := make(map[string]struct{}, len(updates))
	out := make([]string, 0, len(lines)+len(updates))

	for _, line := range lines {
		trimmed := strings.TrimSpace(line)
		if trimmed == "" || strings.HasPrefix(trimmed, "#") || strings.HasPrefix(trimmed, ";") {
			out = append(out, line)
			continue
		}
		m := envKeyRe.FindStringSubmatch(trimmed)
		if m == nil {
			out = append(out, line)
			continue
		}
		key := m[1]
		value, ok := updates[key]
		if !ok {
			out = append(out, line)
			continue
		}
		out = append(out, key+" = "+formatEnvValue(value))
		seen[key] = struct{}{}
	}

	var missing []string
	for key := range updates {
		if _, ok := seen[key]; !ok {
			missing = append(missing, key)
		}
	}
	if len(missing) > 0 {
		sort.Strings(missing)
		// 去掉文件末尾的空行，保证追加的段落前面只有一个空行。
		for len(out) > 0 && strings.TrimSpace(out[len(out)-1]) == "" {
			out = out[:len(out)-1]
		}
		if len(out) > 0 {
			out = append(out, "")
		}
		out = append(out, "# 数据库（由安装页写入）")
		for _, key := range missing {
			out = append(out, key+" = "+formatEnvValue(updates[key]))
		}
	}

	return strings.TrimRight(strings.Join(out, "\n"), "\n") + "\n"
}

func formatEnvValue(v string) string {
	if v == "" {
		return ""
	}
	if strings.TrimSpace(v) == v && !strings.ContainsAny(v, "#\"'\\") {
		return v
	}
	r := strings.NewReplacer("\\", "\\\\", "\"", "\\\"")
	return `"` + r.Replace(v) + `"`
}

func envWritable(path string) bool {
	if path == "" {
		return false
	}
	st, err := os.Stat(path)
	if err == nil {
		if st.IsDir() {
			return false
		}
		f, err := os.OpenFile(path, os.O_WRONLY, 0)
		if err != nil {
			return false
		}
		f.Close()
		return true
	}
	if !os.IsNotExist(err) {
		return false
	}
	parent, err := os.Stat(filepath.Dir(path))
	return err == nil && parent.IsDir()
}

const defaultEnvTemplate = `# nas-go 配置。数据库这一段由安装页自动写入，其余按需填写。
APP_DEBUG = 1

# 演示模式：1 开启，0 关闭
DEMO_MODE = 0

# 演示域名：访问域名命中列表中的任意一个时进入演示模式，多个用逗号分隔。
# 例如 DEMO_DOMAINS = demo, www.baidu.com, demo.mydomain.com
# DEMO_DOMAINS =

DB_TYPE = mysql
DB_HOST =
DB_NAME =
DB_USER =
DB_PASS =
DB_PORT = 3306
DB_CHARSET = utf8mb4
DB_PREFIX =

DEFAULT_LANG = zh-cn

# 绑定安全邮箱用的 SMTP。HOST 空着就是没配。
SMTP_HOST =
SMTP_PORT = 465
SMTP_SECURE = ssl
SMTP_USER =
SMTP_PASS =
SMTP_FROM =
SMTP_FROM_NAME =

# 登录验证码用的阿里云短信。任一项空着就是没配。
ALIYUN_SMS_ACCESS_KEY_ID =
ALIYUN_SMS_ACCESS_KEY_SECRET =
ALIYUN_SMS_SIGN_NAME =
ALIYUN_SMS_TEMPLATE_CODE =
ALIYUN_SMS_REGION_ID = cn-hangzhou
`
