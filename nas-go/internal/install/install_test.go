package install

import (
	"strings"
	"testing"
)

func TestSchemaStatements(t *testing.T) {
	if len(schemaStatementList) != 22 {
		t.Fatalf("statements = %d, want 22", len(schemaStatementList))
	}

	names := make(map[string]struct{}, len(schemaStatementList))
	for _, stmt := range schemaStatementList {
		if !strings.HasPrefix(strings.ToUpper(stmt), "CREATE TABLE IF NOT EXISTS") {
			t.Errorf("unexpected statement: %.60s", stmt)
		}
		m := createTableRe.FindStringSubmatch(stmt)
		if m == nil {
			t.Fatalf("cannot parse table name from %.60s", stmt)
		}
		if _, dup := names[m[1]]; dup {
			t.Errorf("duplicate table %s", m[1])
		}
		names[m[1]] = struct{}{}
	}

	for _, want := range []string{
		"vb_user", "vb_user_access_token", "vb_user_sms_password",
		"vb_user_email_code", "vb_user_username_record", "vb_user_snapshot",
		"vb_user_app_option", "vb_system_option", "vb_system_log",
		"vb_file", "vb_file_index", "vb_file_metadata", "vb_file_user_rel",
		"vb_file_visit_log", "vb_file_comment", "vb_note", "vb_note_wikilog",
		"vb_tiku_module", "vb_tiku", "vb_wiki_meta", "vb_wiki", "vb_wiki_user_visit",
	} {
		if _, ok := names[want]; !ok {
			t.Errorf("missing table %s", want)
		}
	}
}

func TestUpdateEnvPreservesOtherKeys(t *testing.T) {
	original := strings.Join([]string{
		"# 站点配置",
		"APP_DEBUG = 1",
		"DB_HOST = old-host",
		"DB_NAME = old_db",
		"DB_USER = old",
		"DB_PASS = old-pass # 行尾注释",
		"SMTP_HOST = smtp.example.com",
		"",
	}, "\n")

	got := updateEnv(original, map[string]string{
		"DB_HOST": "10.0.0.8",
		"DB_PORT": "3307",
		"DB_NAME": "new_db",
		"DB_USER": "new_user",
		"DB_PASS": "p@ss # with hash",
		"DB_TYPE": "mysql",
	})

	for _, want := range []string{
		"APP_DEBUG = 1",
		"SMTP_HOST = smtp.example.com",
		"DB_HOST = 10.0.0.8",
		"DB_NAME = new_db",
		"DB_USER = new_user",
		"DB_TYPE = mysql",
		`DB_PASS = "p@ss # with hash"`,
		`DB_PORT = 3307`,
	} {
		if !strings.Contains(got, want) {
			t.Errorf("updated env missing %q:\n%s", want, got)
		}
	}
	if strings.Contains(got, "old-host") || strings.Contains(got, "old_db") {
		t.Errorf("old DB values were not replaced:\n%s", got)
	}
	if strings.Count(got, "SMTP_HOST") != 1 {
		t.Errorf("SMTP_HOST should be preserved once:\n%s", got)
	}
	if !strings.HasSuffix(got, "\n") {
		t.Error("env content should end with a newline")
	}
}

func TestFormatEnvValue(t *testing.T) {
	cases := []struct {
		in   string
		want string
	}{
		{"", ""},
		{"simple", "simple"},
		{"p@ss # hash", `"p@ss # hash"`},
		{" leading", `" leading"`},
		{`a"b`, `"a\"b"`},
		{`a\b`, `"a\\b"`},
	}
	for _, c := range cases {
		if got := formatEnvValue(c.in); got != c.want {
			t.Errorf("formatEnvValue(%q) = %q, want %q", c.in, got, c.want)
		}
	}
}
