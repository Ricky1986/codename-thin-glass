// Package web 是请求参数、JSON 响应和鉴权的小工具层。
//
// 行为尽量对齐 ThinkPHP 的 input('param.x') / die_json()：
//   - param 合并 query、form 和 JSON body，后面的覆盖前面的；
//   - 所有业务响应都是 HTTP 200，业务码放在 body 的 code 里。
package web

import (
	"bytes"
	"encoding/json"
	"io"
	"log"
	"mime/multipart"
	"net/http"
	"regexp"
	"strconv"
	"strings"

	"nas-go/internal/store"
)

// Ctx 是一次请求的上下文。
type Ctx struct {
	W http.ResponseWriter
	R *http.Request
	S *store.Store

	params   map[string]any
	parsed   bool
	form     *multipart.Form
	parseErr error
}

// NewCtx 包装一次请求。
func NewCtx(w http.ResponseWriter, r *http.Request, s *store.Store) *Ctx {
	return &Ctx{W: w, R: r, S: s}
}

// Post 判断是不是 POST。
func (c *Ctx) Post() bool { return c.R.Method == http.MethodPost }

// JSON 输出 die_json 风格的响应，HTTP 状态一律 200。
func (c *Ctx) JSON(code int, msg string, data any) {
	payload := struct {
		Code int    `json:"code"`
		Msg  string `json:"msg"`
		Data any    `json:"data"`
	}{Code: code, Msg: msg, Data: data}

	body, err := EncodeJSON(payload)
	if err != nil {
		body = []byte(`{"code":500,"msg":"响应序列化失败","data":null}`)
	}
	c.W.Header().Set("Content-Type", "application/json")
	c.W.WriteHeader(http.StatusOK)
	_, _ = c.W.Write(body)
}

// OK 输出成功响应。
func (c *Ctx) OK(data any) { c.JSON(200, "success", data) }

// Fail 输出业务错误。
func (c *Ctx) Fail(code int, msg string) { c.JSON(code, msg, nil) }

// ServerError 记日志并输出 500。
func (c *Ctx) ServerError(err error) {
	c.ServerErrorMsg(err, "服务器错误")
}

// ServerErrorMsg 记日志并输出带自定义文案的 500。
func (c *Ctx) ServerErrorMsg(err error, msg string) {
	if err != nil {
		log.Printf("%s %s 失败: %v", c.R.Method, c.R.URL.Path, err)
	}
	c.Fail(500, msg)
}

// EncodeJSON 关掉 Go 默认的 HTML 转义，尽量贴近 PHP json_encode 的输出。
func EncodeJSON(v any) ([]byte, error) {
	var buf bytes.Buffer
	enc := json.NewEncoder(&buf)
	enc.SetEscapeHTML(false)
	if err := enc.Encode(v); err != nil {
		return nil, err
	}
	return bytes.TrimRight(buf.Bytes(), "\n"), nil
}

// Auth 认 Authorization: Bearer <token>。失败时已经写好 401 响应。
func (c *Ctx) Auth() (int, bool) {
	token := bearerToken(c.R.Header.Get("Authorization"))
	if token == "" {
		c.Fail(401, "未登录，请先登录")
		return 0, false
	}
	uid, found, err := c.S.UserIDByToken(c.R.Context(), token)
	if err != nil {
		c.ServerError(err)
		return 0, false
	}
	if !found {
		c.Fail(401, "token无效，请重新登录")
		return 0, false
	}
	return uid, true
}

// OptionalAuth 尝试识别登录用户，但不强制登录。
// 没带 token 或 token 无效时返回 (0, false, nil)；查询数据库出错时返回 err。
func (c *Ctx) OptionalAuth() (int, bool, error) {
	token := bearerToken(c.R.Header.Get("Authorization"))
	if token == "" {
		return 0, false, nil
	}
	uid, found, err := c.S.UserIDByToken(c.R.Context(), token)
	if err != nil {
		return 0, false, err
	}
	if !found {
		return 0, false, nil
	}
	return uid, true, nil
}

// ReadUserID 实现 Profile/Music/Videos 那一套「URL 上带 user_id 就是那个人，
// 不带就退回当前登录用户」。鉴权失败时已经写好 401。
func (c *Ctx) ReadUserID() (int, bool) {
	current, ok := c.Auth()
	if !ok {
		return 0, false
	}
	if uid := int(c.Int("user_id", 0)); uid > 0 {
		return uid, true
	}
	return current, true
}

func bearerToken(header string) string {
	t := strings.TrimSpace(header)
	if len(t) >= 7 && strings.EqualFold(t[:7], "bearer ") {
		return strings.TrimSpace(t[7:])
	}
	return t
}

// parse 解析 query/form/JSON。重复调用只解析一次。
func (c *Ctx) parse() {
	if c.parsed {
		return
	}
	c.parsed = true
	c.params = make(map[string]any)

	// query 先铺底
	for k, vs := range c.R.URL.Query() {
		c.params[k] = stringsOrSlice(vs)
	}

	if c.R.Method == http.MethodGet || c.R.Method == http.MethodHead {
		return
	}

	ct := strings.ToLower(c.R.Header.Get("Content-Type"))
	switch {
	case strings.HasPrefix(ct, "application/json"):
		body, err := io.ReadAll(io.LimitReader(c.R.Body, 16<<20))
		if err != nil {
			c.parseErr = err
			return
		}
		if len(bytes.TrimSpace(body)) == 0 {
			return
		}
		var m map[string]any
		if err := json.Unmarshal(body, &m); err != nil {
			c.parseErr = err
			return
		}
		for k, v := range m {
			c.params[k] = v
		}

	case strings.HasPrefix(ct, "multipart/form-data"):
		if err := c.R.ParseMultipartForm(32 << 20); err != nil {
			c.parseErr = err
			return
		}
		c.form = c.R.MultipartForm
		for k, vs := range c.R.MultipartForm.Value {
			c.params[k] = stringsOrSlice(vs)
		}

	default:
		if err := c.R.ParseForm(); err != nil {
			c.parseErr = err
			return
		}
		for k, vs := range c.R.PostForm {
			c.params[k] = stringsOrSlice(vs)
		}
	}
}

func stringsOrSlice(vs []string) any {
	if len(vs) == 1 {
		return vs[0]
	}
	out := make([]string, len(vs))
	copy(out, vs)
	return out
}

// Has 判断参数在不在（区分「没传」和「传了空串」）。
func (c *Ctx) Has(name string) bool {
	c.parse()
	_, ok := c.params[name]
	return ok
}

// Raw 返回参数的原始类型。
func (c *Ctx) Raw(name string) (any, bool) {
	c.parse()
	v, ok := c.params[name]
	return v, ok
}

// Str 把参数当字符串取；没传、或者传的是数组/对象，返回空串。
func (c *Ctx) Str(name string) string {
	v, ok := c.Raw(name)
	if !ok {
		return ""
	}
	return valueString(v)
}

// StrDefault 缺省时返回 def；传了空串仍然是空串。
func (c *Ctx) StrDefault(name, def string) string {
	if !c.Has(name) {
		return def
	}
	return c.Str(name)
}

// IsString 对应 PHP 的 is_string(input(...))。
func (c *Ctx) IsString(name string) bool {
	v, ok := c.Raw(name)
	if !ok {
		return false
	}
	_, isStr := v.(string)
	return isStr
}

// Int 对应 (int) input('param.x', def)。
func (c *Ctx) Int(name string, def int) int {
	v, ok := c.Raw(name)
	if !ok || v == nil {
		return def
	}
	return int(store.ToInt64(v))
}

var numericRe = regexp.MustCompile(`^[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$`)

// Numeric 对应 PHP 的 is_numeric。
func (c *Ctx) Numeric(name string) (float64, bool) {
	v, ok := c.Raw(name)
	if !ok {
		return 0, false
	}
	switch x := v.(type) {
	case int:
		return float64(x), true
	case int64:
		return float64(x), true
	case float64:
		return x, true
	case json.Number:
		f, err := x.Float64()
		return f, err == nil
	case string:
		s := strings.TrimSpace(x)
		if !numericRe.MatchString(s) {
			return 0, false
		}
		f, err := strconv.ParseFloat(s, 64)
		return f, err == nil
	default:
		return 0, false
	}
}

// Bool 对应 PHP 的 (bool) 转换："" 和 "0" 是 false，其余非空是 true。
func (c *Ctx) Bool(name string) bool {
	v, ok := c.Raw(name)
	if !ok || v == nil {
		return false
	}
	switch x := v.(type) {
	case bool:
		return x
	case int:
		return x != 0
	case int64:
		return x != 0
	case float64:
		return x != 0
	case string:
		return x != "" && x != "0"
	case []string:
		return len(x) > 0
	default:
		return true
	}
}

// File 取上传的文件；不是 multipart 或没这个字段时返回 nil。
func (c *Ctx) File(field string) *multipart.FileHeader {
	c.parse()
	if c.form == nil || c.form.File == nil {
		return nil
	}
	files := c.form.File[field]
	if len(files) == 0 {
		return nil
	}
	return files[0]
}

// ParseErr 返回解析 body 时遇到的错误。
func (c *Ctx) ParseErr() error { return c.parseErr }

func valueString(v any) string {
	switch x := v.(type) {
	case nil:
		return ""
	case string:
		return x
	case int:
		return strconv.Itoa(x)
	case int64:
		return strconv.FormatInt(x, 10)
	case float64:
		if x == float64(int64(x)) {
			return strconv.FormatInt(int64(x), 10)
		}
		return strconv.FormatFloat(x, 'f', -1, 64)
	case bool:
		if x {
			return "1"
		}
		return ""
	default:
		return ""
	}
}

// CORS 是全局跨域头；OPTIONS 直接回空 200。
func CORS(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		h := w.Header()
		h.Set("Access-Control-Allow-Origin", "*")
		h.Set("Access-Control-Allow-Headers", "*")
		h.Set("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS")
		h.Set("Access-Control-Max-Age", "86400")
		if r.Method == http.MethodOptions {
			w.WriteHeader(http.StatusOK)
			return
		}
		next.ServeHTTP(w, r)
	})
}

// Recover 把 panic 变成 500 JSON，免得一个请求把整个进程带走。
func Recover(s *store.Store) func(http.Handler) http.Handler {
	return func(next http.Handler) http.Handler {
		return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			defer func() {
				if rec := recover(); rec != nil {
					log.Printf("panic %s %s: %v", r.Method, r.URL.Path, rec)
					c := NewCtx(w, r, s)
					c.Fail(500, "服务器错误")
				}
			}()
			next.ServeHTTP(w, r)
		})
	}
}

// LogRequests 打一行访问日志。
func LogRequests(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		next.ServeHTTP(w, r)
		if strings.HasPrefix(r.URL.Path, "/avatar/") || strings.HasPrefix(r.URL.Path, "/public-drive/") {
			return
		}
		log.Printf("%s %s", r.Method, r.URL.RequestURI())
	})
}
