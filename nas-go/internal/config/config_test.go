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

func TestResolvePath(t *testing.T) {
	dir := t.TempDir()
	if got := resolvePath("", dir); got != dir {
		t.Errorf("resolvePath(empty) = %q, want %q", got, dir)
	}
}
