package config

import (
	"os"
	"path/filepath"
	"testing"
)

func TestReadEnvFile(t *testing.T) {
	dir := t.TempDir()
	path := filepath.Join(dir, ".env")
	content := "APP_DEBUG = 1\n" +
		"DB_PASS = p@ss # 行尾注释\n" +
		"QUOTED = \"a b\"\n" +
		"EMPTY =\n" +
		"# 整行注释\n" +
		"NOEQUALS\n"
	if err := os.WriteFile(path, []byte(content), 0o600); err != nil {
		t.Fatal(err)
	}

	values := readEnvFile(path)
	want := map[string]string{
		"APP_DEBUG": "1",
		"DB_PASS":   "p@ss",
		"QUOTED":    "a b",
		"EMPTY":     "",
	}
	for k, v := range want {
		if got := values[k]; got != v {
			t.Errorf("%s = %q, want %q", k, got, v)
		}
	}
	if _, ok := values["NOEQUALS"]; ok {
		t.Error("NOEQUALS should be ignored")
	}
	if _, ok := values["# 整行注释"]; ok {
		t.Error("comment line should be ignored")
	}
}

func TestReadEnvFileQuotedEscapes(t *testing.T) {
	dir := t.TempDir()
	path := filepath.Join(dir, ".env")
	content := "DB_PASS = \"p@ss \\\"quoted\\\" # hash\\\\path\"\n" +
		"QUOTED = 'it\\'s'\n"
	if err := os.WriteFile(path, []byte(content), 0o600); err != nil {
		t.Fatal(err)
	}

	values := readEnvFile(path)
	if got, want := values["DB_PASS"], `p@ss "quoted" # hash\path`; got != want {
		t.Errorf("DB_PASS = %q, want %q", got, want)
	}
	if got, want := values["QUOTED"], "it's"; got != want {
		t.Errorf("QUOTED = %q, want %q", got, want)
	}
}

func TestUnescapeQuotedKeepsUnknownBackslashes(t *testing.T) {
	if got, want := unescapeQuoted(`C:\temp\new`), `C:\temp\new`; got != want {
		t.Errorf("unescapeQuoted = %q, want %q", got, want)
	}
	if got, want := unescapeQuoted(`a\nb`), `a\nb`; got != want {
		t.Errorf("unescapeQuoted = %q, want %q", got, want)
	}
}

func TestResolveEnvFilePrefersNASGoEnv(t *testing.T) {
	dir := t.TempDir()
	path := filepath.Join(dir, "custom.env")
	t.Setenv("NAS_GO_ENV", path)

	// 文件还没建出来时也要返回这个路径，安装页才知道往哪写。
	got, exists := resolveEnvFile()
	if got != path || exists {
		t.Fatalf("resolveEnvFile() = (%q, %v), want (%q, false)", got, exists, path)
	}

	if err := os.WriteFile(path, []byte("A = 1\n"), 0o600); err != nil {
		t.Fatal(err)
	}
	got, exists = resolveEnvFile()
	if got != path || !exists {
		t.Fatalf("resolveEnvFile() = (%q, %v), want (%q, true)", got, exists, path)
	}
}

func TestResolvePath(t *testing.T) {
	dir := t.TempDir()
	if got := resolvePath("", dir); got != dir {
		t.Errorf("resolvePath(empty) = %q, want %q", got, dir)
	}
}
