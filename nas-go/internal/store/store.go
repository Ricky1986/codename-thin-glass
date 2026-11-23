// Package store 封装数据库访问和几条全站共用的读取。
package store

import (
	"context"
	"database/sql"
	"fmt"
	"log"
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
	db.SetConnMaxLifetime(5 * time.Minute)

	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	if err := db.PingContext(ctx); err != nil {
		db.Close()
		return nil, fmt.Errorf("连接数据库失败: %w", err)
	}

	return &Store{DB: db, Loc: cfg.Timezone}, nil
}

// Close 关闭连接池。
func (s *Store) Close() error { return s.DB.Close() }

// Query 执行查询并把每行转成 map。
func (s *Store) Query(ctx context.Context, query string, args ...any) ([]map[string]any, error) {
	rows, err := s.DB.QueryContext(ctx, query, args...)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	cols, err := rows.Columns()
	if err != nil {
		return nil, err
	}

	out := make([]map[string]any, 0)
	for rows.Next() {
		vals := make([]any, len(cols))
		ptrs := make([]any, len(cols))
		for i := range vals {
			ptrs[i] = &vals[i]
		}
		if err := rows.Scan(ptrs...); err != nil {
			return nil, err
		}
		m := make(map[string]any, len(cols))
		for i, c := range cols {
			m[c] = normalize(vals[i])
		}
		out = append(out, m)
	}

	return out, rows.Err()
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
	err := s.DB.QueryRowContext(ctx, query, args...).Scan(&v)
	if err == sql.ErrNoRows {
		return nil, nil
	}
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
	return s.DB.ExecContext(ctx, query, args...)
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
	res, err := s.DB.ExecContext(ctx, q, args...)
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
	res, err := s.DB.ExecContext(ctx, q, values...)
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
	var uid int64
	err := s.DB.QueryRowContext(ctx, "SELECT user_id FROM vb_user_access_token WHERE access_token=? LIMIT 1", token).Scan(&uid)
	if err == sql.ErrNoRows {
		return 0, false, nil
	}
	if err != nil {
		return 0, false, err
	}
	return int(uid), true, nil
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
	var version any
	err := s.DB.QueryRowContext(ctx, "SELECT VERSION()").Scan(&version)
	if err != nil {
		return DBInfo{Driver: "mysql", Type: "MySQL", OK: false, Label: "MySQL（连接异常）"}
	}
	v := ToString(normalize(version))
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
