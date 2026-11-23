package handler

import (
	"encoding/json"
	"errors"
	"fmt"
	"strconv"
	"strings"
	"time"
	"unicode/utf8"

	"github.com/go-sql-driver/mysql"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

func trim(s string) string { return strings.TrimSpace(s) }

func runeLen(s string) int { return utf8.RuneCountInString(s) }

// escapeLike 转义 LIKE 的通配符，免得用户输的 % / _ 把整段内容都匹配上。
func escapeLike(s string) string {
	var b strings.Builder
	for _, r := range s {
		if r == '%' || r == '_' || r == '\\' {
			b.WriteByte('\\')
		}
		b.WriteRune(r)
	}
	return b.String()
}

func likeArg(s string) string { return "%" + escapeLike(s) + "%" }

// decodeList 把「一个 JSON 数组字符串」解成 []any。也接受已经是 []any 的值。
func decodeList(raw any) ([]any, bool) {
	switch v := raw.(type) {
	case string:
		var out []any
		if err := json.Unmarshal([]byte(v), &out); err != nil {
			return nil, false
		}
		return out, true
	case []any:
		return v, true
	default:
		return nil, false
	}
}

func jsonUnmarshal(s string, v any) error { return json.Unmarshal([]byte(s), v) }

// decodeObject 把 JSON 对象字符串解成 map；数组、坏值都当空对象。
func decodeObject(raw string) map[string]any {
	if strings.TrimSpace(raw) == "" {
		return map[string]any{}
	}
	var m map[string]any
	if err := json.Unmarshal([]byte(raw), &m); err != nil || m == nil {
		return map[string]any{}
	}
	return m
}

// decodeStringList 读一列「JSON 字符串数组」，坏值或非数组返回 nil。
// 早期的数据可能存成 {"1":"a","0":"b"} 这种对象，这里按 key 的数值顺序取。
func decodeStringList(raw any) []string {
	s := store.ToString(raw)
	if strings.TrimSpace(s) == "" {
		return nil
	}

	var arr []string
	if err := json.Unmarshal([]byte(s), &arr); err == nil {
		return arr
	}

	var obj map[string]string
	if err := json.Unmarshal([]byte(s), &obj); err == nil && len(obj) > 0 {
		keys := make([]int, 0, len(obj))
		byKey := make(map[int]string, len(obj))
		for k, v := range obj {
			n, err := strconv.Atoi(k)
			if err != nil {
				return nil
			}
			keys = append(keys, n)
			byKey[n] = v
		}
		for i := 1; i < len(keys); i++ {
			for j := i; j > 0 && keys[j] < keys[j-1]; j-- {
				keys[j], keys[j-1] = keys[j-1], keys[j]
			}
		}
		out := make([]string, 0, len(keys))
		for _, k := range keys {
			out = append(out, byKey[k])
		}
		return out
	}

	return nil
}

// compactJSON 输出紧凑 JSON，不转义中文和 /。
func compactJSON(v any) string {
	b, err := web.EncodeJSON(v)
	if err != nil {
		return ""
	}
	return string(b)
}

// phpBool 对应 PHP 的 (bool)："" 和 "0" 是 false。
func phpBool(v any) bool {
	switch x := v.(type) {
	case nil:
		return false
	case bool:
		return x
	case string:
		return x != "" && x != "0"
	case int:
		return x != 0
	case int64:
		return x != 0
	case float64:
		return x != 0
	case []any:
		return len(x) > 0
	case []string:
		return len(x) > 0
	case map[string]any:
		return len(x) > 0
	default:
		return true
	}
}

// intOrNil 对应 PHP 的 intOrNull：is_numeric 才取整，否则 null。
func intOrNil(v any) any {
	if v == nil {
		return nil
	}
	switch x := v.(type) {
	case int:
		return x
	case int64:
		return int(x)
	case float64:
		return int(x)
	case string:
		s := strings.TrimSpace(x)
		if !numericString(s) {
			return nil
		}
		f, err := strconv.ParseFloat(s, 64)
		if err != nil {
			return nil
		}
		return int(f)
	default:
		return nil
	}
}

func numericString(s string) bool {
	if s == "" {
		return false
	}
	if _, err := strconv.ParseFloat(s, 64); err == nil {
		return true
	}
	return false
}

// isDuplicateKey 判断 MySQL 唯一键冲突（1062）。
func isDuplicateKey(err error) bool {
	var me *mysql.MySQLError
	return errors.As(err, &me) && me.Number == 1062
}

// rowString 读一行里的字符串列。
func rowString(row map[string]any, key string) string { return store.ToString(row[key]) }

// parseIntCSV 把 "3,7,0" 解析成 []int。
func parseIntCSV(raw string) []int {
	raw = trim(raw)
	if raw == "" {
		return nil
	}
	parts := strings.Split(raw, ",")
	out := make([]int, 0, len(parts))
	for _, p := range parts {
		out = append(out, int(store.ToInt64(trim(p))))
	}
	return out
}

func uniqueInts(in []int) []int {
	seen := make(map[int]struct{}, len(in))
	out := make([]int, 0, len(in))
	for _, v := range in {
		if _, ok := seen[v]; ok {
			continue
		}
		seen[v] = struct{}{}
		out = append(out, v)
	}
	return out
}

// placeholders 生成 ?,?,?。
func placeholders(n int) string {
	if n <= 0 {
		return ""
	}
	return strings.Repeat("?,", n-1) + "?"
}

// anyArgs 把 []int 转成 []any。
func anyArgs(in []int) []any {
	out := make([]any, len(in))
	for i, v := range in {
		out[i] = v
	}
	return out
}

// stringArgs 把 []string 转成 []any。
func stringArgs(in []string) []any {
	out := make([]any, len(in))
	for i, v := range in {
		out[i] = v
	}
	return out
}

// errorf 只是 fmt.Errorf 的短名字，避免 web 包以外到处写 fmt。
func errorf(format string, args ...any) error { return fmt.Errorf(format, args...) }

func nowUnix() int64 { return time.Now().Unix() }

func nowMilli() int64 { return time.Now().UnixMilli() }

func boolToInt(v bool) int {
	if v {
		return 1
	}
	return 0
}

// clampPage 复刻 ThinkPHP Paginator 的页码规则：至少 1，最多最后一页。
func clampPage(page, lastPage int) int {
	if page > lastPage {
		page = lastPage
	}
	if page < 1 {
		page = 1
	}
	return page
}
