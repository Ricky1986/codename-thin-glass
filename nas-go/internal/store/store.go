// Package store 封装数据库访问和几条全站共用的读取。
package store

import (
	"context"
	"database/sql"
	"database/sql/driver"
	"errors"
	"fmt"
	"io"
	"log"
	"net"
	"sort"
	"strings"
	"time"

	"github.com/go-sql-driver/mysql"

	"nas-go/internal/config"
)

// Store 是数据库连接的薄包装。
type Store struct {
	DB  *sql.DB
	Loc *time.Location

	// retryWindow 是单次操作遇到可重试错误时最多等多久；
	// retryBase 是第一次退避的起点（测试里会调小）。
	retryWindow time.Duration
	retryBase   time.Duration
}

// Open 按 .env 里的 DB_* 建连接池。
func Open(cfg *config.Config) (*Store, error) {
	host := cfg.GetDefault("DB_HOST", "127.0.0.1")
	port := cfg.GetDefault("DB_PORT", "3306")
	user := cfg.GetDefault("DB_USER", "root")
	pass := cfg.GetDefault("DB_PASS", "")
	name := cfg.GetDefault("DB_NAME", "")
	charset := cfg.GetDefault("DB_CHARSET", "utf8")

	mc := mysql.NewConfig()
	mc.Net = "tcp"
	mc.Addr = host + ":" + port
	mc.User = user
	mc.Passwd = pass
	mc.DBName = name
	mc.ParseTime = false
	mc.Loc = cfg.Timezone
	mc.Timeout = 8 * time.Second
	mc.ReadTimeout = 60 * time.Second
	mc.WriteTimeout = 60 * time.Second
	mc.Params = map[string]string{"charset": charset}

	db, err := sql.Open("mysql", mc.FormatDSN())
	if err != nil {
		return nil, err
	}
	db.SetMaxOpenConns(16)
	db.SetMaxIdleConns(8)
	// CynosDB serverless 空闲一段时间会挂起，留太久的空闲连接也会被服务端掐掉。
	// 短一点的空闲寿命让池子自己换新连接，少遇到一次「server has gone away」。
	db.SetConnMaxIdleTime(2 * time.Minute)
	db.SetConnMaxLifetime(5 * time.Minute)

	// CynosDB serverless 从挂起状态恢复时，头几次连接会回 9449
	// （"instance is resuming, please try connecting again"）。
	// 启动阶段多等一会儿，别因为一次唤醒失败就整个进程退出。
	connectWindow := time.Duration(cfg.Int("DB_CONNECT_RETRY_SECONDS", 60)) * time.Second
	ctx, cancel := context.WithTimeout(context.Background(), connectWindow+10*time.Second)
	defer cancel()
	if err := waitForDB(ctx, db, connectWindow); err != nil {
		db.Close()
		return nil, fmt.Errorf("连接数据库失败: %w", err)
	}

	return &Store{
		DB:          db,
		Loc:         cfg.Timezone,
		retryWindow: time.Duration(cfg.Int("DB_RETRY_SECONDS", 20)) * time.Second,
		retryBase:   300 * time.Millisecond,
	}, nil
}

// waitForDB 反复 Ping 直到数据库可用或窗口用完。
// 账号密码错、库不存在这类永久错误立刻返回，不跟着等。
func waitForDB(ctx context.Context, db *sql.DB, window time.Duration) error {
	deadline := time.Now().Add(window)
	delay := 500 * time.Millisecond

	for attempt := 1; ; attempt++ {
		pingCtx, cancel := context.WithTimeout(ctx, 10*time.Second)
		err := db.PingContext(pingCtx)
		cancel()
		if err == nil {
			return nil
		}

		if !isTransientDBError(err) {
			return err
		}
		if time.Now().After(deadline) {
			return fmt.Errorf("等待数据库恢复超时（%s）: %w", window, err)
		}

		log.Printf("数据库暂不可用（第 %d 次：%v），%s 后重试", attempt, err, delay)
		timer := time.NewTimer(delay)
		select {
		case <-timer.C:
		case <-ctx.Done():
			timer.Stop()
			return ctx.Err()
		}
		delay *= 2
		if delay > 5*time.Second {
			delay = 5 * time.Second
		}
	}
}

// withRetry 跑一次数据库操作，遇到可重试错误就按退避重来。
//
// 写操作也在内：serverless 唤醒的 9449 和空闲断线的 2006/2013 里，
// 前者一定没执行过；后者大多数是连接闲置被杀、语句根本没发出去。
// 极端情况下「执行成功但回包丢了」会重试一次，这里选择可用性优先。
func (s *Store) withRetry(ctx context.Context, fn func() error) error {
	window := s.retryWindow
	if window <= 0 {
		window = 20 * time.Second
	}
	base := s.retryBase
	if base <= 0 {
		base = 300 * time.Millisecond
	}

	deadline := time.Now().Add(window)
	delay := base

	for attempt := 1; ; attempt++ {
		err := fn()
		if err == nil {
			return nil
		}
		if !isTransientDBError(err) {
			return err
		}
		if ctx.Err() != nil {
			return ctx.Err()
		}
		if time.Now().After(deadline) {
			return err
		}

		log.Printf("数据库操作失败（第 %d 次：%v），%s 后重试", attempt, err, delay)
		timer := time.NewTimer(delay)
		select {
		case <-timer.C:
		case <-ctx.Done():
			timer.Stop()
			return ctx.Err()
		}

		delay *= 2
		if delay > 3*time.Second {
			delay = 3 * time.Second
		}
	}
}

// isTransientDBError 判断这个错误值不值得重连重试。
//
// CynosDB serverless 的 9449 是明确的可重试信号；2006/2013/1053 是连接层的
// 掉线/重启；driver.ErrBadConn、EOF、net.Error 是网络层问题。
// 语法错、唯一键冲突、权限错这些重试多少次都一样，直接返回。
func isTransientDBError(err error) bool {
	if err == nil {
		return false
	}
	if errors.Is(err, context.Canceled) || errors.Is(err, context.DeadlineExceeded) {
		return false
	}

	var me *mysql.MySQLError
	if errors.As(err, &me) {
		switch me.Number {
		case 9449, // CynosDB serverless instance is resuming
			2006, // server has gone away
			2013, // lost connection during query
			1053, // server shutdown in progress
			1040, // too many connections（连接池短时打满，退避后通常能好）
			1205, // lock wait timeout
			1213: // deadlock
			return true
		}
		if strings.Contains(strings.ToLower(me.Message), "resuming") {
			return true
		}
	}

	if errors.Is(err, driver.ErrBadConn) || errors.Is(err, io.EOF) || errors.Is(err, io.ErrUnexpectedEOF) {
		return true
	}

	var ne net.Error
	if errors.As(err, &ne) {
		return true
	}

	msg := strings.ToLower(err.Error())
	for _, marker := range []string{
		"resuming",
		"try connecting again",
		"server has gone away",
		"lost connection",
		"connection reset",
		"broken pipe",
		"bad connection",
	} {
		if strings.Contains(msg, marker) {
			return true
		}
	}
	return false
}

// Close 关闭连接池。
func (s *Store) Close() error { return s.DB.Close() }

// Query 执行查询并把每行转成 map。
func (s *Store) Query(ctx context.Context, query string, args ...any) ([]map[string]any, error) {
	var out []map[string]any

	err := s.withRetry(ctx, func() error {
		rows, err := s.DB.QueryContext(ctx, query, args...)
		if err != nil {
			return err
		}
		defer rows.Close()

		cols, err := rows.Columns()
		if err != nil {
			return err
		}

		out = make([]map[string]any, 0)
		for rows.Next() {
			vals := make([]any, len(cols))
			ptrs := make([]any, len(cols))
			for i := range vals {
				ptrs[i] = &vals[i]
			}
			if err := rows.Scan(ptrs...); err != nil {
				return err
			}
			m := make(map[string]any, len(cols))
			for i, c := range cols {
				m[c] = normalize(vals[i])
			}
			out = append(out, m)
		}
		return rows.Err()
	})
	if err != nil {
		return nil, err
	}

	return out, nil
}

// QueryOne 返回第一行；没有行时返回 nil, nil。
func (s *Store) QueryOne(ctx context.Context, query string, args ...any) (map[string]any, error) {
	rows, err := s.Query(ctx, query, args...)
	if err != nil || len(rows) == 0 {
		return nil, err
	}
	return rows[0], nil
}

// Value 返回第一行第一列；没有行或值为 NULL 时返回 nil。
func (s *Store) Value(ctx context.Context, query string, args ...any) (any, error) {
	var v any

	err := s.withRetry(ctx, func() error {
		v = nil
		err := s.DB.QueryRowContext(ctx, query, args...).Scan(&v)
		if err == sql.ErrNoRows {
			return nil
		}
		return err
	})
	if err != nil {
		return nil, err
	}
	return normalize(v), nil
}

// IntValue 返回第一行第一列的 int 值；没有行或 NULL 时返回 0。
func (s *Store) IntValue(ctx context.Context, query string, args ...any) (int64, error) {
	v, err := s.Value(ctx, query, args...)
	if err != nil || v == nil {
		return 0, err
	}
	return ToInt64(v), nil
}

// Exec 执行写语句。
func (s *Store) Exec(ctx context.Context, query string, args ...any) (sql.Result, error) {
	var res sql.Result

	err := s.withRetry(ctx, func() error {
		r, err := s.DB.ExecContext(ctx, query, args...)
		if err != nil {
			return err
		}
		res = r
		return nil
	})
	return res, err
}

// InsertRow 插入一行，返回自增 id。
func (s *Store) InsertRow(ctx context.Context, table string, row map[string]any) (int64, error) {
	cols := sortedKeys(row)
	holders := make([]string, len(cols))
	quoted := make([]string, len(cols))
	args := make([]any, len(cols))
	for i, c := range cols {
		holders[i] = "?"
		quoted[i] = quoteIdent(c)
		args[i] = row[c]
	}
	q := "INSERT INTO " + quoteIdent(table) + " (" + strings.Join(quoted, ", ") + ") VALUES (" + strings.Join(holders, ", ") + ")"
	res, err := s.Exec(ctx, q, args...)
	if err != nil {
		return 0, err
	}
	return res.LastInsertId()
}

// UpdateRow 按 where 条件更新一行/多行。
func (s *Store) UpdateRow(ctx context.Context, table string, row map[string]any, where string, args ...any) (int64, error) {
	cols := sortedKeys(row)
	if len(cols) == 0 {
		return 0, nil
	}
	set := make([]string, len(cols))
	values := make([]any, 0, len(cols)+len(args))
	for i, c := range cols {
		set[i] = quoteIdent(c) + "=?"
		values = append(values, row[c])
	}
	values = append(values, args...)
	q := "UPDATE " + quoteIdent(table) + " SET " + strings.Join(set, ", ") + " WHERE " + where
	res, err := s.Exec(ctx, q, values...)
	if err != nil {
		return 0, err
	}
	return res.RowsAffected()
}

// OptionValue 读 vb_system_option 里某个 key 的 value；没有这行返回空串。
func (s *Store) OptionValue(ctx context.Context, key string) (string, error) {
	v, err := s.Value(ctx, "SELECT value FROM vb_system_option WHERE `key`=? ORDER BY id ASC LIMIT 1", key)
	if err != nil || v == nil {
		return "", err
	}
	return ToString(v), nil
}

// SetOption 写 vb_system_option 的一行；同 key 有多行时一起刷掉（自愈）。
func (s *Store) SetOption(ctx context.Context, key, value string) error {
	existing, err := s.QueryOne(ctx, "SELECT id FROM vb_system_option WHERE `key`=? LIMIT 1", key)
	if err != nil {
		return err
	}
	if existing != nil {
		_, err = s.Exec(ctx, "UPDATE vb_system_option SET value=? WHERE `key`=?", value, key)
		return err
	}
	_, err = s.InsertRow(ctx, "vb_system_option", map[string]any{
		"key":   key,
		"value": value,
	})
	return err
}

// UserIDByToken 用 access_token 查用户 id。
func (s *Store) UserIDByToken(ctx context.Context, token string) (int, bool, error) {
	v, err := s.Value(ctx, "SELECT user_id FROM vb_user_access_token WHERE access_token=? LIMIT 1", token)
	if err != nil {
		return 0, false, err
	}
	if v == nil {
		return 0, false, nil
	}
	return int(ToInt64(v)), true, nil
}

// SystemLog 往 vb_system_log 记一条「用户X将“某设置”修改为Y」。
// 失败只打日志、不打断调用方：设置本身已经写成功了。
func (s *Store) SystemLog(ctx context.Context, userID int, label, value string) {
	row, err := s.QueryOne(ctx, "SELECT username, display_name FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil {
		log.Printf("system_log 读取用户失败: %v", err)
		return
	}

	name := ""
	if row != nil {
		name = strings.TrimSpace(ToString(row["username"]))
		if name == "" {
			name = strings.TrimSpace(ToString(row["display_name"]))
		}
	}
	if name == "" {
		name = fmt.Sprintf("#%d", userID)
	}

	_, err = s.InsertRow(ctx, "vb_system_log", map[string]any{
		"user_id":     userID,
		"content":     "用户" + name + "将“" + label + "”修改为" + value,
		"create_time": time.Now().Unix(),
	})
	if err != nil {
		log.Printf("system_log 写入失败: %v", err)
	}
}

// DBInfo 是数据库类型、版本和连通性。
type DBInfo struct {
	Driver  string
	Type    string
	Version string
	OK      bool
	Label   string
}

// Info 探一下数据库版本。
func (s *Store) Info(ctx context.Context) DBInfo {
	version, err := s.Value(ctx, "SELECT VERSION()")
	if err != nil {
		return DBInfo{Driver: "mysql", Type: "MySQL", OK: false, Label: "MySQL（连接异常）"}
	}
	v := ToString(version)
	return DBInfo{
		Driver:  "mysql",
		Type:    "MySQL",
		Version: v,
		OK:      true,
		Label:   strings.TrimSpace("MySQL " + v),
	}
}

// NowText 返回和 PHP date('Y-m-d H:i:s') 一样的服务器时间。
func (s *Store) NowText() string {
	return time.Now().In(s.Loc).Format("2006-01-02 15:04:05")
}

// FormatTimestamp 把 unix 秒按服务器时区格式化。
func (s *Store) FormatTimestamp(ts int64) string {
	if ts == 0 {
		return ""
	}
	return time.Unix(ts, 0).In(s.Loc).Format("2006-01-02 15:04:05")
}

// FormatDateCN 对应 PHP 的 date('Y年n月j日')。
func (s *Store) FormatDateCN(ts int64) string {
	return time.Unix(ts, 0).In(s.Loc).Format("2006年1月2日")
}

// normalize 把驱动给的 []byte 转成 string，其他类型保持原样。
func normalize(v any) any {
	if b, ok := v.([]byte); ok {
		return string(b)
	}
	return v
}

// ToString 把数据库/参数值转成字符串。
func ToString(v any) string {
	switch x := v.(type) {
	case nil:
		return ""
	case string:
		return x
	case []byte:
		return string(x)
	case int64:
		return fmt.Sprintf("%d", x)
	case int:
		return fmt.Sprintf("%d", x)
	case float64:
		if x == float64(int64(x)) {
			return fmt.Sprintf("%d", int64(x))
		}
		return fmt.Sprintf("%v", x)
	case bool:
		if x {
			return "1"
		}
		return ""
	default:
		return fmt.Sprintf("%v", x)
	}
}

// ToInt64 按 PHP (int) 的口径取整：数字取整、字符串取前面的数字部分。
func ToInt64(v any) int64 {
	switch x := v.(type) {
	case nil:
		return 0
	case int:
		return int64(x)
	case int64:
		return x
	case uint64:
		return int64(x)
	case float64:
		return int64(x)
	case bool:
		if x {
			return 1
		}
		return 0
	case string:
		return parseIntPrefix(x)
	case []byte:
		return parseIntPrefix(string(x))
	default:
		return 0
	}
}

func parseIntPrefix(s string) int64 {
	s = strings.TrimSpace(s)
	if s == "" {
		return 0
	}
	i, sign := 0, int64(1)
	if s[0] == '+' || s[0] == '-' {
		if s[0] == '-' {
			sign = -1
		}
		i = 1
	}
	var n int64
	started := false
	for ; i < len(s); i++ {
		c := s[i]
		if c < '0' || c > '9' {
			break
		}
		started = true
		n = n*10 + int64(c-'0')
	}
	if !started {
		return 0
	}
	return sign * n
}

func sortedKeys(m map[string]any) []string {
	keys := make([]string, 0, len(m))
	for k := range m {
		keys = append(keys, k)
	}
	sort.Strings(keys)
	return keys
}

func quoteIdent(name string) string {
	return "`" + strings.ReplaceAll(name, "`", "``") + "`"
}
