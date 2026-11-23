// Package config loads the runtime configuration from .env / process env.
//
// nas-go 的配置键和 nas-php/.env 完全一样，方便直接复用同一份文件。
// 进程环境变量优先，其次才是 .env 文件里的值（容器里用环境变量覆盖更方便）。
package config

import (
	"bufio"
	"fmt"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"time"
)

// Config 是运行期只读配置。
type Config struct {
	// values 是 .env 和进程环境合并后的键值。
	values map[string]string

	Addr      string
	AppRoot   string
	DataDir   string
	PublicDir string
	Timezone  *time.Location
}

// Load 读取 .env 并算好各目录的绝对路径。
func Load() (*Config, error) {
	values := readEnvFile(findEnvFile())

	// 进程环境变量优先，覆盖文件里的同名键。
	for _, kv := range os.Environ() {
		if i := strings.IndexByte(kv, '='); i > 0 {
			values[kv[:i]] = kv[i+1:]
		}
	}

	cfg := &Config{values: values}

	cfg.Addr = ":" + defaultString(get(values, "PORT"), "8000")
	if addr := get(values, "NAS_GO_ADDR"); addr != "" {
		cfg.Addr = addr
	}

	base := appBaseDir()
	cfg.AppRoot = resolvePath(get(values, "APP_ROOT"), defaultAppRoot(base))
	cfg.DataDir = resolvePath(get(values, "DATA_DIR"), filepath.Join(base, "data"))
	cfg.PublicDir = resolvePath(get(values, "PUBLIC_DIR"), filepath.Join(base, "public"))

	loc, err := time.LoadLocation(defaultString(get(values, "TZ"), "Asia/Shanghai"))
	if err != nil {
		loc = time.FixedZone("CST", 8*3600)
	}
	cfg.Timezone = loc

	return cfg, nil
}

// GetDefault 读一个配置项，空值也按缺省处理。
func (c *Config) GetDefault(key, def string) string {
	v := get(c.values, key)
	if v == "" {
		return def
	}
	return v
}

// Int 读一个整数配置项。
func (c *Config) Int(key string, def int) int {
	v := strings.TrimSpace(get(c.values, key))
	if v == "" {
		return def
	}
	n, err := strconv.Atoi(v)
	if err != nil {
		return def
	}
	return n
}

func get(values map[string]string, key string) string {
	return values[key]
}

func defaultString(v, def string) string {
	if v == "" {
		return def
	}
	return v
}

// findEnvFile 依次找 NAS_GO_ENV、当前目录的 .env、可执行文件旁的 .env，
// 最后退回 ../nas-php/.env（从仓库里直接跑时能沿用现有的那份配置）。
func findEnvFile() string {
	if p := os.Getenv("NAS_GO_ENV"); p != "" {
		return p
	}

	candidates := []string{".env"}
	if exe, err := os.Executable(); err == nil {
		candidates = append(candidates, filepath.Join(filepath.Dir(exe), ".env"))
	}
	candidates = append(candidates,
		filepath.Join("..", "nas-php", ".env"),
		filepath.Join("nas-php", ".env"),
	)

	for _, p := range candidates {
		if st, err := os.Stat(p); err == nil && !st.IsDir() {
			return p
		}
	}
	return ""
}

// appBaseDir 是 nas-go 自己所在的目录。
//
// 两种常见跑法都要照顾到：cd nas-go && go run .，以及在项目根 go run ./nas-go。
// 都不是的话（比如把二进制单独部署出去），就用当前目录。
func appBaseDir() string {
	cwd, err := os.Getwd()
	if err != nil {
		return "."
	}
	if strings.EqualFold(filepath.Base(cwd), "nas-go") {
		return cwd
	}
	if st, err := os.Stat(filepath.Join(cwd, "nas-go")); err == nil && st.IsDir() {
		return filepath.Join(cwd, "nas-go")
	}
	return cwd
}

// defaultAppRoot 取「本应用自身所在的仓库根目录」。
//
// 从 nas-go 目录里跑时是它上一层（也就是项目根，和 PHP 版 dirname(__DIR__,3) 一致）；
// 其他情况就是 base 本身，再用 APP_ROOT 覆盖。
func defaultAppRoot(base string) string {
	if strings.EqualFold(filepath.Base(base), "nas-go") {
		return filepath.Dir(base)
	}
	return base
}

func resolvePath(raw, def string) string {
	p := raw
	if p == "" {
		p = def
	}
	abs, err := filepath.Abs(p)
	if err != nil {
		return filepath.Clean(p)
	}
	return abs
}

// readEnvFile 是一个够用的 .env 解析器：KEY = VALUE、# 注释、可选的成对引号。
// 和 PHP 的 parse_ini_file 一样，不处理多行值和变量展开。
func readEnvFile(path string) map[string]string {
	values := make(map[string]string)
	if path == "" {
		return values
	}

	f, err := os.Open(path)
	if err != nil {
		return values
	}
	defer f.Close()

	scanner := bufio.NewScanner(f)
	for scanner.Scan() {
		line := strings.TrimSpace(scanner.Text())
		if line == "" || strings.HasPrefix(line, "#") || strings.HasPrefix(line, ";") {
			continue
		}
		i := strings.IndexByte(line, '=')
		if i < 0 {
			continue
		}
		key := strings.TrimSpace(line[:i])
		val := strings.TrimSpace(line[i+1:])

		// 行尾注释：值不带引号时，空格后跟 # 就算注释开始。
		if len(val) >= 2 && (val[0] == '"' || val[0] == '\'') && val[len(val)-1] == val[0] {
			val = val[1 : len(val)-1]
		} else if j := strings.Index(val, " #"); j >= 0 {
			val = strings.TrimSpace(val[:j])
		}

		values[key] = val
	}

	return values
}

// String 便于日志/排错时打印配置来源（不含密钥）。
func (c *Config) String() string {
	return fmt.Sprintf("addr=%s app_root=%s data=%s public=%s tz=%s",
		c.Addr, c.AppRoot, c.DataDir, c.PublicDir, c.Timezone)
}
