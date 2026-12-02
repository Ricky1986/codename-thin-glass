package install

import (
	_ "embed"
	"regexp"
	"strings"
)

// schemaSQL 是首次安装要建的全部表。go:embed 会把文件编进二进制，
// 镜像里不需要额外带 SQL 文件。
//
//go:embed schema.sql
var schemaSQL string

var createTableRe = regexp.MustCompile("(?i)CREATE\\s+TABLE\\s+IF\\s+NOT\\s+EXISTS\\s+`?([A-Za-z0-9_]+)`?")

var (
	schemaStatementList = parseSchemaStatements(schemaSQL)
	schemaKnownNames    = parseSchemaTableNames(schemaStatementList)
)

// parseSchemaStatements 去掉整行注释后按分号拆分。
// schema.sql 的 COMMENT 字符串和注释里都不要写英文分号。
func parseSchemaStatements(sqlText string) []string {
	var lines []string
	for _, line := range strings.Split(sqlText, "\n") {
		trimmed := strings.TrimSpace(line)
		if trimmed == "" || strings.HasPrefix(trimmed, "--") {
			continue
		}
		lines = append(lines, line)
	}

	var out []string
	for _, part := range strings.Split(strings.Join(lines, "\n"), ";") {
		if stmt := strings.TrimSpace(part); stmt != "" {
			out = append(out, stmt)
		}
	}
	return out
}

func parseSchemaTableNames(statements []string) map[string]struct{} {
	out := make(map[string]struct{}, len(statements))
	for _, stmt := range statements {
		if m := createTableRe.FindStringSubmatch(stmt); m != nil {
			out[m[1]] = struct{}{}
		}
	}
	return out
}
