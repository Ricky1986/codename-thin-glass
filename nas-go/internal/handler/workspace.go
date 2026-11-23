package handler

import (
	"bytes"
	"context"
	"encoding/json"
	"io"
	"log"
	"os"
	"os/exec"
	"path/filepath"
	"regexp"
	"runtime"
	"sort"
	"strings"
	"time"
	"unicode/utf8"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

type repoSpec struct {
	Name string
	Path string
}

// ===== 仓库列表 =====

func (a *App) appRepoRoot() string { return a.Cfg.AppRoot }

func (a *App) resolveRepoPath(p string) string {
	if p == "" {
		return a.appRepoRoot()
	}
	if isAbsolutePath(p) {
		return p
	}
	return filepath.Join(a.appRepoRoot(), filepath.FromSlash(p))
}

func isAbsolutePath(p string) bool {
	if filepath.IsAbs(p) {
		return true
	}
	matched, _ := regexp.MatchString(`^(?:[A-Za-z]:[\\/]|\\\\|/)`, p)
	return matched
}

func normPath(p string) string {
	p = strings.ReplaceAll(p, "\\", "/")
	if runtime.GOOS == "windows" {
		p = strings.ToLower(p)
	}
	return p
}

func (a *App) dataFile(name string) string {
	return filepath.Join(a.Cfg.DataDir, name+".json")
}

func (a *App) repos() []repoSpec {
	fallback := []repoSpec{{Name: filepath.Base(a.appRepoRoot()), Path: a.appRepoRoot()}}

	file := a.dataFile("repos")
	data, err := os.ReadFile(file)
	if err != nil {
		log.Printf("Workspace: 缺少 data/repos.json，已回退到本仓库")
		return fallback
	}

	var list []any
	if err := json.Unmarshal(data, &list); err != nil || list == nil {
		log.Printf("Workspace: data/repos.json 不是合法 JSON，已回退到本仓库")
		return fallback
	}

	repos := make([]repoSpec, 0, len(list))
	for _, item := range list {
		m, ok := item.(map[string]any)
		if !ok {
			continue
		}
		name := trim(store.ToString(m["name"]))
		if name == "" {
			continue
		}
		repos = append(repos, repoSpec{
			Name: name,
			Path: a.resolveRepoPath(trim(store.ToString(m["path"]))),
		})
	}
	return repos
}

// loadRawRepoList 读 data/repos.json 的原始条目，供 add/remove 回写。
func (a *App) loadRawRepoList() ([]any, bool) {
	data, err := os.ReadFile(a.dataFile("repos"))
	if err != nil {
		return nil, false
	}
	var list []any
	if err := json.Unmarshal(data, &list); err != nil || list == nil {
		return nil, false
	}
	return list, true
}

func (a *App) saveRawRepoList(list []any) error {
	if err := os.MkdirAll(a.Cfg.DataDir, 0o755); err != nil {
		return err
	}

	var buf bytes.Buffer
	enc := json.NewEncoder(&buf)
	enc.SetEscapeHTML(false)
	enc.SetIndent("", "    ")
	if err := enc.Encode(list); err != nil {
		return err
	}

	tmp := a.dataFile("repos") + ".tmp"
	if err := os.WriteFile(tmp, buf.Bytes(), 0o644); err != nil {
		return err
	}
	return os.Rename(tmp, a.dataFile("repos"))
}

// ===== git =====

func gitRun(ctx context.Context, repo string, args ...string) (stdout, stderr string, ok bool) {
	cmdArgs := append([]string{"-C", repo}, args...)
	cmd := exec.CommandContext(ctx, "git", cmdArgs...)
	var out, errOut bytes.Buffer
	cmd.Stdout = &out
	cmd.Stderr = &errOut
	err := cmd.Run()
	return out.String(), errOut.String(), err == nil
}

func (a *App) isRepoRoot(path string) bool {
	top, _, ok := gitRun(context.Background(), path, "rev-parse", "--show-toplevel")
	if ok {
		return normPath(trim(top)) == normPath(path)
	}
	bare, _, ok := gitRun(context.Background(), path, "rev-parse", "--is-bare-repository")
	return ok && trim(bare) == "true"
}

// ===== refresh =====

func (a *App) workspaceRefresh(c *web.Ctx) {
	repos := a.repos()
	counts := map[string]int{}
	repoStats := make([]map[string]any, 0, len(repos))

	for _, repo := range repos {
		raw, errOut, ok := gitRun(c.R.Context(), repo.Path, "log", "--format=%ad", "--date=short")
		if !ok {
			repoStats = append(repoStats, map[string]any{
				"name": repo.Name, "count": 0, "last": "", "ok": false,
			})
			log.Printf("Workspace: 仓库 %s 读取失败 - %s", repo.Name, trim(errOut))
			continue
		}

		dates := make([]string, 0, 100)
		for _, line := range strings.Split(strings.TrimSpace(raw), "\n") {
			if line == "" {
				continue
			}
			dates = append(dates, line)
		}

		last := ""
		for _, d := range dates {
			if d > last {
				last = d
			}
		}
		repoStats = append(repoStats, map[string]any{
			"name": repo.Name, "count": len(dates), "last": last, "ok": true,
		})

		for _, d := range dates {
			counts[d]++
		}
	}

	allDates := make([]string, 0, len(counts))
	for d := range counts {
		allDates = append(allDates, d)
	}
	sort.Strings(allDates)

	updates := make([]map[string]any, 0, len(allDates))
	for _, d := range allDates {
		updates = append(updates, map[string]any{"date": d, "count": counts[d]})
	}

	c.JSON(200, "success", map[string]any{"updates": updates, "repoList": repoStats})
}

// ===== dirs / add / remove =====

func (a *App) workspaceDirs(c *web.Ctx) {
	path := trim(c.Str("path"))
	if path == "" {
		path = a.diskRoot()
	}

	real, err := filepath.EvalSymlinks(path)
	if err != nil {
		c.Fail(400, "目录不存在或不可读")
		return
	}
	real, err = filepath.Abs(real)
	if err != nil {
		c.Fail(400, "目录不存在或不可读")
		return
	}
	st, err := os.Stat(real)
	if err != nil || !st.IsDir() {
		c.Fail(400, "目录不存在或不可读")
		return
	}

	entries, err := os.ReadDir(real)
	if err != nil {
		c.Fail(400, "目录不可读")
		return
	}

	dirs := make([]map[string]any, 0, len(entries))
	for _, e := range entries {
		if !e.IsDir() {
			continue
		}
		dirs = append(dirs, map[string]any{
			"name": e.Name(),
			"path": filepath.Join(real, e.Name()),
		})
	}
	sort.Slice(dirs, func(i, j int) bool {
		return strings.ToLower(store.ToString(dirs[i]["name"])) < strings.ToLower(store.ToString(dirs[j]["name"]))
	})

	parent := filepath.Dir(real)
	var parentVal any
	if parent != real {
		parentVal = parent
	}

	c.OK(map[string]any{
		"path":   real,
		"parent": parentVal,
		"dirs":   dirs,
		"git":    a.isRepoRoot(real),
	})
}

func (a *App) workspaceAdd(c *web.Ctx) {
	path := trim(c.Str("path"))
	if path == "" {
		c.Fail(400, "目录不存在或不可读")
		return
	}
	real, err := filepath.EvalSymlinks(path)
	if err != nil {
		c.Fail(400, "目录不存在或不可读")
		return
	}
	real, _ = filepath.Abs(real)
	if st, err := os.Stat(real); err != nil || !st.IsDir() {
		c.Fail(400, "目录不存在或不可读")
		return
	}
	if !a.isRepoRoot(real) {
		c.Fail(400, "这个文件夹不是 git 仓库")
		return
	}

	list, loaded := a.loadRawRepoList()
	if !loaded {
		list = []any{map[string]any{"name": filepath.Base(a.appRepoRoot())}}
	}

	names := make([]string, 0, len(list))
	for _, item := range list {
		m, ok := item.(map[string]any)
		if !ok {
			continue
		}
		name := trim(store.ToString(m["name"]))
		if name != "" {
			names = append(names, name)
		}

		itemPath := a.resolveRepoPath(trim(store.ToString(m["path"])))
		itemReal := itemPath
		if resolved, err := filepath.EvalSymlinks(itemPath); err == nil {
			itemReal = resolved
		}
		if normPath(itemReal) == normPath(real) {
			c.Fail(400, "这个仓库已经添加过了")
			return
		}
	}

	name := filepath.Base(real)
	for i := 2; containsString(names, name); i++ {
		name = filepath.Base(real) + "-" + store.ToString(i)
	}

	list = append(list, map[string]any{"name": name, "path": real})
	if err := a.saveRawRepoList(list); err != nil {
		log.Printf("Workspace: 写入 data/repos.json 失败: %v", err)
		c.Fail(500, "保存仓库列表失败")
		return
	}
	c.OK(map[string]any{"name": name})
}

func containsString(list []string, v string) bool {
	for _, item := range list {
		if item == v {
			return true
		}
	}
	return false
}

func (a *App) workspaceRemove(c *web.Ctx) {
	name := trim(c.Str("name"))
	if name == "" {
		c.Fail(400, "name 参数不能为空")
		return
	}

	list, loaded := a.loadRawRepoList()
	if !loaded {
		list = []any{map[string]any{"name": filepath.Base(a.appRepoRoot())}}
	}

	next := make([]any, 0, len(list))
	found := false
	for _, item := range list {
		m, ok := item.(map[string]any)
		if ok && trim(store.ToString(m["name"])) == name {
			found = true
			continue
		}
		next = append(next, item)
	}
	if !found {
		c.Fail(404, "仓库不存在")
		return
	}

	if err := a.saveRawRepoList(next); err != nil {
		log.Printf("Workspace: 写入 data/repos.json 失败: %v", err)
		c.Fail(500, "保存仓库列表失败")
		return
	}
	c.OK(map[string]any{"name": name})
}

func (a *App) diskRoot() string {
	root, err := filepath.Abs(a.appRepoRoot())
	if err != nil {
		return string(filepath.Separator)
	}
	parent := filepath.Dir(root)
	for parent != root {
		root = parent
		parent = filepath.Dir(root)
	}
	return root
}

// ===== repo / day / commit =====

func (a *App) findRepo(name string) *repoSpec {
	for _, repo := range a.repos() {
		if repo.Name == name {
			r := repo
			return &r
		}
	}
	return nil
}

var remoteLineRe = regexp.MustCompile(`^(\S+)\s+(\S+)\s+\((fetch|push)\)$`)

func (a *App) workspaceRepo(c *web.Ctx) {
	repoName := trim(c.Str("name"))
	target := a.findRepo(repoName)
	if target == nil {
		c.Fail(404, "仓库不存在")
		return
	}

	raw, errOut, ok := gitRun(c.R.Context(), target.Path, "remote", "-v")
	if !ok {
		log.Printf("Workspace: 仓库 %s 信息读取失败 - %s", target.Name, trim(errOut))
		c.OK(map[string]any{"name": target.Name, "ok": false})
		return
	}

	type remote struct {
		name  string
		fetch string
		push  string
	}
	var remotes []remote
	index := map[string]int{}
	for _, line := range strings.Split(strings.TrimSpace(raw), "\n") {
		m := remoteLineRe.FindStringSubmatch(trim(line))
		if m == nil {
			continue
		}
		pos, exists := index[m[1]]
		if !exists {
			pos = len(remotes)
			index[m[1]] = pos
			remotes = append(remotes, remote{name: m[1]})
		}
		if m[3] == "fetch" {
			remotes[pos].fetch = m[2]
		} else {
			remotes[pos].push = m[2]
		}
	}
	remoteList := make([]map[string]any, 0, len(remotes))
	for _, r := range remotes {
		remoteList = append(remoteList, map[string]any{
			"name": r.name, "fetch": r.fetch, "push": r.push,
		})
	}

	branch := ""
	if out, _, ok := gitRun(c.R.Context(), target.Path, "rev-parse", "--abbrev-ref", "HEAD"); ok {
		branch = trim(out)
	}
	var count int64
	if out, _, ok := gitRun(c.R.Context(), target.Path, "rev-list", "--count", "HEAD"); ok {
		count = store.ToInt64(trim(out))
	}
	last := ""
	if out, _, ok := gitRun(c.R.Context(), target.Path, "log", "-1", "--format=%ad", "--date=short"); ok {
		last = trim(out)
	}

	c.OK(map[string]any{
		"name":    target.Name,
		"ok":      true,
		"branch":  branch,
		"count":   count,
		"last":    last,
		"remotes": remoteList,
	})
}

func (a *App) workspaceDay(c *web.Ctx) {
	date := c.Str("date")
	if !regexp.MustCompile(`^\d{4}-\d{2}-\d{2}$`).MatchString(date) || !phpDateValid(date) {
		c.Fail(400, "date 参数格式错误")
		return
	}
	t, err := time.ParseInLocation("2006-01-02", date, a.Store.Loc)
	if err != nil {
		c.Fail(400, "date 参数格式错误")
		return
	}
	nextDay := t.AddDate(0, 0, 1).Format("2006-01-02")

	repos := a.repos()
	commits, failed := a.commitsOfDay(c.R.Context(), repos, date, nextDay)
	if len(failed) > 0 && len(failed) == len(repos) {
		c.Fail(500, "git 执行失败")
		return
	}
	c.OK(commits)
}

func (a *App) commitsOfDay(ctx context.Context, repos []repoSpec, date, nextDay string) ([]map[string]any, []string) {
	commits := make([]map[string]any, 0, 32)
	failed := make([]string, 0)

	for _, repo := range repos {
		raw, errOut, ok := gitRun(ctx, repo.Path,
			"log",
			"--since="+date+" 00:00",
			"--until="+nextDay+" 00:00",
			"--date=format:%Y-%m-%dT%H:%M",
			"--format=%h%x1f%an%x1f%ad%x1f%s",
			"--numstat",
		)
		if !ok {
			failed = append(failed, repo.Name)
			log.Printf("Workspace: 仓库 %s 读取失败 - %s", repo.Name, trim(errOut))
			continue
		}

		idx := -1
		for _, line := range strings.Split(raw, "\n") {
			if line == "" {
				continue
			}
			if strings.Contains(line, "\x1f") {
				idx = -1
				parts := strings.Split(line, "\x1f")
				if len(parts) != 4 {
					continue
				}
				hash, author, when, subject := parts[0], parts[1], parts[2], parts[3]
				if !strings.HasPrefix(when, date) {
					continue
				}
				commits = append(commits, map[string]any{
					"repo":      repo.Name,
					"hash":      hash,
					"author":    author,
					"date":      when,
					"subject":   subject,
					"additions": 0,
					"deletions": 0,
				})
				idx = len(commits) - 1
				continue
			}

			if idx < 0 {
				continue
			}
			cols := strings.Split(line, "\t")
			if len(cols) < 3 {
				continue
			}
			if cols[0] != "-" {
				commits[idx]["additions"] = commits[idx]["additions"].(int) + int(store.ToInt64(cols[0]))
			}
			if cols[1] != "-" {
				commits[idx]["deletions"] = commits[idx]["deletions"].(int) + int(store.ToInt64(cols[1]))
			}
		}
	}

	sort.Slice(commits, func(i, j int) bool {
		return store.ToString(commits[i]["date"]) > store.ToString(commits[j]["date"])
	})
	return commits, failed
}

func (a *App) workspaceCommit(c *web.Ctx) {
	repoName := trim(c.Str("repo"))
	hash := trim(c.Str("hash"))

	if !regexp.MustCompile(`^[0-9a-fA-F]{4,40}$`).MatchString(hash) {
		c.Fail(400, "hash 参数格式错误")
		return
	}

	target := a.findRepo(repoName)
	if target == nil {
		c.Fail(404, "仓库不存在")
		return
	}

	meta, _, ok := gitRun(c.R.Context(), target.Path,
		"show", "-s", "--format=%H%x1f%an%x1f%ae%x1f%ad%x1f%s", "--date=format:%Y-%m-%d %H:%M", hash)
	if !ok {
		c.Fail(404, "提交不存在或读取失败")
		return
	}

	parts := strings.SplitN(strings.TrimSpace(meta), "\x1f", 5)
	if len(parts) < 5 {
		c.Fail(500, "提交信息解析失败")
		return
	}
	full, author, email, when, subject := parts[0], parts[1], parts[2], parts[3], parts[4]

	const limit = 512 * 1024
	patch, truncated, ok := gitRunLimit(c.R.Context(), target.Path, limit, "show", "--patch", "--format=", hash)
	if !ok {
		c.Fail(500, "读取提交内容失败")
		return
	}

	short := full
	if len(short) > 7 {
		short = short[:7]
	}

	c.OK(map[string]any{
		"repo":      target.Name,
		"hash":      full,
		"short":     short,
		"author":    author,
		"email":     email,
		"date":      when,
		"subject":   subject,
		"truncated": truncated,
		"files":     splitPatch(patch),
	})
}

// gitRunLimit 最多读 limit 字节；读满就关管道并杀掉 git，避免大提交吃内存。
func gitRunLimit(ctx context.Context, repo string, limit int, args ...string) (string, bool, bool) {
	cmdArgs := append([]string{"-C", repo}, args...)
	cmd := exec.CommandContext(ctx, "git", cmdArgs...)

	stdout, err := cmd.StdoutPipe()
	if err != nil {
		return "", false, false
	}
	var errOut bytes.Buffer
	cmd.Stderr = &errOut

	if err := cmd.Start(); err != nil {
		return "", false, false
	}

	buf := make([]byte, limit+1)
	n, readErr := io.ReadFull(stdout, buf)
	truncated := false
	if n > limit {
		truncated = true
		n = limit
	}
	if readErr != nil && readErr != io.ErrUnexpectedEOF && readErr != io.EOF {
		// 读管道出错就当 git 失败
		_ = cmd.Process.Kill()
		_ = cmd.Wait()
		return "", false, false
	}

	_ = stdout.Close()
	if truncated {
		_ = cmd.Process.Kill()
	}
	waitErr := cmd.Wait()

	out := string(buf[:n])
	if truncated {
		for len(out) > 0 && !utf8.ValidString(out) {
			out = out[:len(out)-1]
		}
		return out, true, true
	}
	if waitErr != nil {
		return out, false, false
	}
	return out, false, true
}

type patchFile struct {
	Path      string `json:"path"`
	Additions int    `json:"additions"`
	Deletions int    `json:"deletions"`
	Binary    bool   `json:"binary"`
	Patch     string `json:"patch"`
}

var diffPathRe = regexp.MustCompile(` b\/(.+)$`)

// splitPatch 把 git show 的补丁按文件切开，只保留 @@ 开始的正文。
func splitPatch(patch string) []map[string]any {
	files := make([]map[string]any, 0, 8)

	lines := strings.Split(patch, "\n")
	var chunks [][]string
	current := make([]string, 0, 64)
	for _, line := range lines {
		if strings.HasPrefix(line, "diff --git ") {
			if len(current) > 0 {
				chunks = append(chunks, current)
			}
			current = []string{strings.TrimPrefix(line, "diff --git ")}
			continue
		}
		if current != nil {
			current = append(current, line)
		}
	}
	if len(current) > 0 {
		chunks = append(chunks, current)
	}

	for _, chunk := range chunks {
		if len(chunk) == 0 {
			continue
		}
		header := chunk[0]
		body := chunk[1:]

		path := header
		if m := diffPathRe.FindStringSubmatch(header); m != nil {
			path = m[1]
		}
		path = strings.Trim(path, "\"")

		start := -1
		binary := false
		for i, line := range body {
			if strings.HasPrefix(line, "@@") {
				start = i
				break
			}
			if strings.HasPrefix(line, "Binary files ") || strings.HasPrefix(line, "GIT binary patch") {
				binary = true
				break
			}
		}

		if binary {
			files = append(files, patchFileJSON(patchFile{Path: path, Binary: true}))
			continue
		}
		if start < 0 {
			continue
		}

		diffLines := body[start:]
		for len(diffLines) > 0 && diffLines[len(diffLines)-1] == "" {
			diffLines = diffLines[:len(diffLines)-1]
		}

		additions, deletions := 0, 0
		for _, line := range diffLines {
			if line == "" {
				continue
			}
			switch line[0] {
			case '+':
				additions++
			case '-':
				deletions++
			}
		}

		files = append(files, patchFileJSON(patchFile{
			Path:      path,
			Additions: additions,
			Deletions: deletions,
			Patch:     strings.Join(diffLines, "\n"),
		}))
	}

	return files
}

func patchFileJSON(f patchFile) map[string]any {
	return map[string]any{
		"path":      f.Path,
		"additions": f.Additions,
		"deletions": f.Deletions,
		"binary":    f.Binary,
		"patch":     f.Patch,
	}
}
