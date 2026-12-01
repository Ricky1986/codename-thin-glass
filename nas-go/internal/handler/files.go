package handler

import (
	"fmt"
	"strings"
	"unicode"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

// ===== 文件 =====

const (
	filePerPage = 20
	// 公开文件总数的缓存 key。口径变了（只算 is_public=1），换新 key 免得读到旧的全量缓存。
	fileTotalKey = "file_public_total"
)

var fileTypes = map[string]struct {
	Name string
	Exts []string
}{
	"image": {"图片", []string{"jpg", "jpeg", "png", "gif", "webp", "bmp"}},
	"pdf":   {"PDF", []string{"pdf"}},
	"audio": {"音频", []string{"mp3", "m4a", "wav", "flac", "aac", "ogg"}},
	"video": {"视频", []string{"mp4", "mov", "mkv", "avi", "webm"}},
}

func (a *App) fileList(c *web.Ctx) {
	typ := c.Str("type")
	keyword := trim(c.Str("keyword"))
	sortBy := c.Str("sort")

	var conds []string
	var args []any
	// file.html 是公开页面，只展示公开文件
	conds = append(conds, "is_public=1")
	if keyword != "" {
		conds = append(conds, "title LIKE ?")
		args = append(args, likeArg(keyword))
	}
	if t, ok := fileTypes[typ]; ok {
		parts := make([]string, 0, len(t.Exts))
		for _, ext := range t.Exts {
			parts = append(parts, "uri LIKE ?")
			args = append(args, "%."+ext)
		}
		conds = append(conds, "("+strings.Join(parts, " OR ")+")")
	}

	where := ""
	if len(conds) > 0 {
		where = " WHERE " + strings.Join(conds, " AND ")
	}

	order := " ORDER BY id DESC"
	switch sortBy {
	case "size_asc":
		order = " ORDER BY length ASC, id DESC"
	case "size_desc":
		order = " ORDER BY length DESC, id DESC"
	}

	filtered := keyword != "" || func() bool { _, ok := fileTypes[typ]; return ok }()

	var total int64
	if !filtered {
		if raw, err := a.Store.OptionValue(c.R.Context(), fileTotalKey); err == nil && numericString(strings.TrimSpace(raw)) {
			total = store.ToInt64(raw)
		} else {
			n, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) FROM vb_file"+where, args...)
			if err != nil {
				c.ServerError(err)
				return
			}
			total = n
		}
	} else {
		n, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) FROM vb_file"+where, args...)
		if err != nil {
			c.ServerError(err)
			return
		}
		total = n
	}

	lastPage := int64(0)
	if total > 0 {
		lastPage = (total + filePerPage - 1) / filePerPage
	}
	// ThinkPHP 的 Paginator 只用夹过的页码做展示，查询仍按请求的页码取。
	rawPage := c.Int("page", 1)
	if rawPage < 1 {
		rawPage = 1
	}
	page := clampPage(rawPage, int(lastPage))
	hasMore := int64(page) < lastPage
	offset := (rawPage - 1) * filePerPage

	queryArgs := append(append([]any{}, args...), filePerPage, offset)
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, length, uri, is_public, create_at FROM vb_file"+where+order+" LIMIT ? OFFSET ?",
		queryArgs...)
	if err != nil {
		c.ServerError(err)
		return
	}

	list := make([]map[string]any, 0, len(rows))
	for _, row := range rows {
		uri := rowString(row, "uri")
		ext := uriExtension(uri)
		list = append(list, map[string]any{
			"id":        row["id"],
			"length":    row["length"],
			"uri":       row["uri"],
			"is_public": row["is_public"],
			"create_at": row["create_at"],
			"filename":  rowString(row, "title") + "." + ext,
			"type_name": fileTypeName(strings.ToLower(ext)),
		})
	}

	c.OK(map[string]any{
		"total":        total,
		"per_page":     filePerPage,
		"current_page": page,
		"last_page":    lastPage,
		"has_more":     hasMore,
		"list":         list,
	})
}

func uriExtension(uri string) string {
	s := uri
	if i := strings.LastIndexAny(s, "/\\"); i >= 0 {
		s = s[i+1:]
	}
	if i := strings.LastIndexByte(s, '.'); i >= 0 {
		return s[i+1:]
	}
	return ""
}

func fileTypeName(suffix string) string {
	for _, t := range fileTypes {
		for _, ext := range t.Exts {
			if ext == suffix {
				return t.Name
			}
		}
	}
	return "其他"
}

func (a *App) filePublicCount(c *web.Ctx) {
	n, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) FROM vb_file WHERE is_public=1")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"count": n})
}

func (a *App) filePublicSize(c *web.Ctx) {
	n, err := a.Store.IntValue(c.R.Context(), "SELECT COALESCE(SUM(length),0) FROM vb_file WHERE is_public=1")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"length": n})
}

func (a *App) fileRefreshTotal(c *web.Ctx) {
	n, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) FROM vb_file WHERE is_public=1")
	if err != nil {
		c.ServerError(err)
		return
	}
	if err := a.Store.SetOption(c.R.Context(), fileTotalKey, store.ToString(n)); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"total": n})
}

// ===== 音乐 =====

func (a *App) musicList(c *web.Ctx) {
	limit := 30
	if f, ok := c.Numeric("limit"); ok {
		limit = int(f)
	}
	if limit < 1 {
		limit = 1
	}
	if limit > 100 {
		limit = 100
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE uri LIKE '%.mp3' ORDER BY RAND() LIMIT ?", limit)
	if err != nil {
		c.ServerError(err)
		return
	}

	songs := a.songsOf(c, files)
	list := make([]map[string]any, 0, len(files))
	for _, f := range files {
		id := int(store.ToInt64(f["id"]))
		if s, ok := songs[id]; ok {
			list = append(list, s)
		}
	}
	c.OK(map[string]any{"list": list})
}

// musicDetail 按 file_id 取单首歌：给外部入口 /app/audio/#/player?file_id=123 用。
// 只返回音频文件，查不到就返回 404 业务码。
func (a *App) musicDetail(c *web.Ctx) {
	f, ok := c.Numeric("id")
	if !ok {
		c.Fail(400, "缺少 id 参数")
		return
	}
	id := int(f)

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE id=? AND uri LIKE '%.mp3' LIMIT 1", id)
	if err != nil {
		c.ServerError(err)
		return
	}
	if len(files) == 0 {
		c.Fail(404, "歌曲不存在")
		return
	}

	songs := a.songsOf(c, files)
	song, ok := songs[id]
	if !ok {
		c.Fail(404, "歌曲不存在")
		return
	}
	c.OK(song)
}

// musicHot 是首页「全站热门」：所有用户累计 visit_count 最多的歌。
func (a *App) musicHot(c *web.Ctx) {
	limit := c.Int("limit", 10)
	if limit < 1 {
		limit = 1
	}
	if limit > 100 {
		limit = 100
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT file_id, SUM(visit_count) AS cnt FROM vb_file_user_rel "+
			"WHERE visit_count>0 GROUP BY file_id "+
			"ORDER BY cnt DESC, MAX(last_visit_time) DESC LIMIT ?", limit)
	if err != nil {
		c.ServerError(err)
		return
	}
	if len(rows) == 0 {
		c.OK(map[string]any{"list": []any{}})
		return
	}

	ids := make([]int, 0, len(rows))
	counts := make(map[int]int64, len(rows))
	for _, r := range rows {
		id := int(store.ToInt64(r["file_id"]))
		ids = append(ids, id)
		counts[id] = store.ToInt64(r["cnt"])
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE id IN ("+placeholders(len(ids))+") AND uri LIKE '%.mp3'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	songs := a.songsOf(c, files)

	list := make([]map[string]any, 0, len(ids))
	for _, id := range ids {
		s, ok := songs[id]
		if !ok {
			continue
		}
		s["n"] = counts[id]
		list = append(list, s)
	}
	c.OK(map[string]any{"list": list})
}

// musicLatest 是首页「最新」：按 vb_file.create_at 倒序取最近入库的音频。
func (a *App) musicLatest(c *web.Ctx) {
	limit := c.Int("limit", 5)
	if limit < 1 {
		limit = 1
	}
	if limit > 100 {
		limit = 100
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE uri LIKE '%.mp3' "+
			"ORDER BY create_at DESC, id DESC LIMIT ?", limit)
	if err != nil {
		c.ServerError(err)
		return
	}
	songs := a.songsOf(c, files)

	list := make([]map[string]any, 0, len(files))
	for _, f := range files {
		id := int(store.ToInt64(f["id"]))
		if s, ok := songs[id]; ok {
			list = append(list, s)
		}
	}
	c.OK(map[string]any{"list": list})
}

func (a *App) musicLikes(c *web.Ctx) {
	current, ok := c.Auth()
	if !ok {
		return
	}
	userID := current
	if uid := c.Int("user_id", 0); uid > 0 {
		userID = uid
	}

	rels, err := a.Store.Query(c.R.Context(),
		"SELECT file_id FROM vb_file_user_rel WHERE user_id=? AND is_liked=1 ORDER BY liked_updated_time DESC", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if len(rels) == 0 {
		c.OK(map[string]any{"list": []any{}})
		return
	}

	ids := make([]int, 0, len(rels))
	for _, r := range rels {
		ids = append(ids, int(store.ToInt64(r["file_id"])))
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE id IN ("+placeholders(len(ids))+") AND uri LIKE '%.mp3'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	songs := a.songsOf(c, files)

	list := make([]map[string]any, 0, len(ids))
	for _, id := range ids {
		if s, ok := songs[id]; ok {
			list = append(list, s)
		}
	}
	c.OK(map[string]any{"list": list})
}

func (a *App) musicRecent(c *web.Ctx) {
	current, ok := c.Auth()
	if !ok {
		return
	}
	userID := current
	if uid := c.Int("user_id", 0); uid > 0 {
		userID = uid
	}

	limit := c.Int("limit", 50)
	if limit < 1 {
		limit = 1
	}
	if limit > 100 {
		limit = 100
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT file_id FROM vb_file_visit_log WHERE user_id=? "+
			"GROUP BY file_id ORDER BY MAX(visit_time) DESC LIMIT ?", userID, limit)
	if err != nil {
		c.ServerError(err)
		return
	}
	if len(rows) == 0 {
		c.OK(map[string]any{"list": []any{}})
		return
	}

	ids := make([]int, 0, len(rows))
	for _, r := range rows {
		ids = append(ids, int(store.ToInt64(r["file_id"])))
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE id IN ("+placeholders(len(ids))+") AND uri LIKE '%.mp3'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	songs := a.songsOf(c, files)

	list := make([]map[string]any, 0, len(ids))
	for _, id := range ids {
		if s, ok := songs[id]; ok {
			list = append(list, s)
		}
	}
	c.OK(map[string]any{"list": list})
}

// musicRank 是「我最常听」榜单：
// days>0 时统计近 N 天 vb_file_visit_log 里的播放次数；
// days=0 时按 vb_file_user_rel.visit_count 取所有时间的累计次数。
func (a *App) musicRank(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	days := c.Int("days", 7)
	if days < 0 {
		days = 0
	}
	if days > 365 {
		days = 365
	}

	limit := c.Int("limit", 100)
	if limit < 1 {
		limit = 1
	}
	if limit > 100 {
		limit = 100
	}

	var rows []map[string]any
	var err error
	if days == 0 {
		// 所有时间：关系表上的累计次数，(file_id, user_id) 有唯一约束，一个文件只有一行
		rows, err = a.Store.Query(c.R.Context(),
			"SELECT file_id, visit_count AS cnt FROM vb_file_user_rel "+
				"WHERE user_id=? AND visit_count>0 "+
				"ORDER BY visit_count DESC, last_visit_time DESC LIMIT ?",
			userID, limit)
	} else {
		since := nowUnix() - int64(days)*86400
		rows, err = a.Store.Query(c.R.Context(),
			"SELECT file_id, COUNT(*) AS cnt FROM vb_file_visit_log "+
				"WHERE user_id=? AND visit_time>=? "+
				"GROUP BY file_id "+
				"ORDER BY cnt DESC, MAX(visit_time) DESC LIMIT ?",
			userID, since, limit)
	}
	if err != nil {
		c.ServerError(err)
		return
	}
	if len(rows) == 0 {
		c.OK(map[string]any{"list": []any{}})
		return
	}

	ids := make([]int, 0, len(rows))
	counts := make(map[int]int64, len(rows))
	for _, r := range rows {
		id := int(store.ToInt64(r["file_id"]))
		ids = append(ids, id)
		counts[id] = store.ToInt64(r["cnt"])
	}

	files, err := a.Store.Query(c.R.Context(),
		"SELECT id, title, uri FROM vb_file WHERE id IN ("+placeholders(len(ids))+") AND uri LIKE '%.mp3'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	songs := a.songsOf(c, files)

	list := make([]map[string]any, 0, len(ids))
	for _, id := range ids {
		s, ok := songs[id]
		if !ok {
			continue
		}
		s["n"] = counts[id]
		list = append(list, s)
	}
	c.OK(map[string]any{"list": list})
}

func (a *App) musicLike(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	f, isNum := c.Numeric("id")
	if !isNum {
		c.Fail(400, "缺少 id 参数")
		return
	}
	id := int(f)

	ctx := c.R.Context()
	rel, err := a.Store.QueryOne(ctx,
		"SELECT id, is_liked FROM vb_file_user_rel WHERE user_id=? AND file_id=? LIMIT 1", userID, id)
	if err != nil {
		c.ServerError(err)
		return
	}

	liked := !(rel != nil && store.ToInt64(rel["is_liked"]) != 0)
	now := nowUnix()

	if rel != nil {
		var likedTime any
		if liked {
			likedTime = now
		}
		_, err = a.Store.UpdateRow(ctx, "vb_file_user_rel", map[string]any{
			"is_liked":           boolToInt(liked),
			"liked_updated_time": likedTime,
		}, "id=?", store.ToInt64(rel["id"]))
	} else {
		_, err = a.Store.InsertRow(ctx, "vb_file_user_rel", map[string]any{
			"user_id":            userID,
			"file_id":            id,
			"is_liked":           1,
			"liked_updated_time": now,
		})
	}
	if err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{"id": id, "liked": liked})
}

// musicVisit 记一次播放：往 vb_file_visit_log 插一条记录，同时累加
// vb_file_user_rel 上的 visit_count 并刷新最后访问时间。
// 音频页不强制登录，未登录时直接跳过，不把它当成错误。
func (a *App) musicVisit(c *web.Ctx) {
	f, isNum := c.Numeric("id")
	if !isNum {
		c.Fail(400, "缺少 id 参数")
		return
	}
	id := int(f)

	userID, authed, err := c.OptionalAuth()
	if err != nil {
		c.ServerError(err)
		return
	}
	if !authed {
		c.OK(map[string]any{"id": id, "recorded": false})
		return
	}

	ctx := c.R.Context()
	now := nowUnix()

	// 关系表上的累计次数：靠 (file_id, user_id) 唯一约束做 upsert，
	// 有行就 +1，没有行就插一条并从 1 开始
	if _, err := a.Store.Exec(ctx,
		"INSERT INTO vb_file_user_rel (user_id, file_id, visit_count, last_visit_time) "+
			"VALUES (?, ?, 1, ?) "+
			"ON DUPLICATE KEY UPDATE visit_count=visit_count+1, last_visit_time=VALUES(last_visit_time)",
		userID, id, now); err != nil {
		c.ServerError(err)
		return
	}

	// 访问日志保留逐次记录，最近播放 / 近 N 日榜从这份日志聚合
	if _, err := a.Store.InsertRow(ctx, "vb_file_visit_log", map[string]any{
		"user_id":    userID,
		"file_id":    id,
		"visit_time": now,
	}); err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{"id": id, "recorded": true})
}

// songsOf 把一批 vb_file 行拼成页面要的歌曲结构。
func (a *App) songsOf(c *web.Ctx, files []map[string]any) map[int]map[string]any {
	out := make(map[int]map[string]any, len(files))
	if len(files) == 0 {
		return out
	}

	ids := make([]int, 0, len(files))
	for _, f := range files {
		ids = append(ids, int(store.ToInt64(f["id"])))
	}

	meta, err := a.Store.Query(c.R.Context(),
		"SELECT file_id, name, value FROM vb_file_metadata WHERE file_id IN ("+placeholders(len(ids))+
			") AND name IN ('author','album','lyric')", anyArgs(ids)...)
	if err != nil {
		return out
	}

	byFile := make(map[int]map[string]string, len(ids))
	for _, m := range meta {
		fid := int(store.ToInt64(m["file_id"]))
		name := rowString(m, "name")
		if byFile[fid] == nil {
			byFile[fid] = make(map[string]string, 3)
		}
		if _, exists := byFile[fid][name]; !exists {
			byFile[fid][name] = rowString(m, "value")
		}
	}

	for _, f := range files {
		id := int(store.ToInt64(f["id"]))
		title := trim(rowString(f, "title"))
		if title == "" {
			title = fmt.Sprintf("未命名 %d", id)
		}
		artist := trim(byFile[id]["author"])
		if artist == "" {
			artist = "未知歌手"
		}
		out[id] = map[string]any{
			"id":     id,
			"title":  title,
			"artist": artist,
			"album":  trim(byFile[id]["album"]),
			"url":    rowString(f, "uri"),
			"lyric":  trim(byFile[id]["lyric"]),
		}
	}
	return out
}

// ===== 搜索 =====

const (
	searchPerPage     = 10
	searchPerPageGrid = 12
)

// 首页标语用：各类型公开文件的条数，类型口径与 searchIndex 保持一致。
func (a *App) searchCounts(c *web.Ctx) {
	types := []struct {
		key  string
		cond string
	}{
		{"audio", "uri LIKE '%.mp3'"},
		{"video", "uri LIKE '%.mp4'"},
		{"doc", "(uri LIKE '%.pdf' OR uri LIKE '%.jpg')"},
	}

	counts := make(map[string]any, len(types))
	for _, t := range types {
		n, err := a.Store.IntValue(c.R.Context(),
			"SELECT COUNT(*) FROM vb_file WHERE is_public=1 AND "+t.cond)
		if err != nil {
			c.ServerError(err)
			return
		}
		counts[t.key] = n
	}

	c.OK(counts)
}

func (a *App) searchIndex(c *web.Ctx) {
	q := trim(c.Str("q"))
	typ := c.Str("type")
	if typ != "audio" && typ != "video" && typ != "doc" {
		typ = "audio"
	}
	perPage := searchPerPage
	if typ == "doc" || typ == "video" {
		perPage = searchPerPageGrid
	}

	keywords := strings.FieldsFunc(q, unicode.IsSpace)
	if len(keywords) == 0 {
		c.OK(map[string]any{
			"keyword":      []string{},
			"list":         []any{},
			"current_page": 1,
			"total":        0,
			"type":         typ,
			"page_size":    perPage,
		})
		return
	}

	var conds []string
	var args []any
	conds = append(conds, "f.is_public=1")
	switch typ {
	case "audio":
		conds = append(conds, "f.uri LIKE '%.mp3'")
	case "video":
		conds = append(conds, "f.uri LIKE '%.mp4'")
	case "doc":
		conds = append(conds, "(f.uri LIKE '%.pdf' OR f.uri LIKE '%.jpg')")
	}
	for _, kw := range keywords {
		conds = append(conds, "i.content LIKE ?")
		args = append(args, likeArg(kw))
	}
	where := " WHERE " + strings.Join(conds, " AND ")

	base := " FROM vb_file_index i JOIN vb_file f ON f.id = i.file_id" + where

	total, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*)"+base, args...)
	if err != nil {
		c.ServerError(err)
		return
	}

	posParts := make([]string, 0, len(keywords))
	for range keywords {
		posParts = append(posParts, "COALESCE(NULLIF(LOCATE(LOWER(?), LOWER(i.content)), 0), 4294967295)")
	}
	posExpr := posParts[0]
	if len(posParts) > 1 {
		posExpr = "LEAST(" + strings.Join(posParts, ", ") + ")"
	}

	lastPage := int64(0)
	if total > 0 {
		lastPage = (total + int64(perPage) - 1) / int64(perPage)
	}
	rawPage := c.Int("page", 1)
	if rawPage < 1 {
		rawPage = 1
	}
	page := clampPage(rawPage, int(lastPage))
	offset := (rawPage - 1) * perPage

	queryArgs := append([]any{}, args...)
	queryArgs = append(queryArgs, stringArgs(keywords)...)
	queryArgs = append(queryArgs, perPage, offset)

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT i.file_id, i.content, f.title, f.uri"+base+" ORDER BY "+posExpr+" ASC, i.id DESC LIMIT ? OFFSET ?",
		queryArgs...)
	if err != nil {
		c.ServerError(err)
		return
	}

	list := make([]map[string]any, 0, len(rows))
	for _, row := range rows {
		id := int(store.ToInt64(row["file_id"]))
		title := trim(rowString(row, "title"))
		if title == "" {
			title = fmt.Sprintf("未命名 %d", id)
		}
		list = append(list, map[string]any{
			"id":      id,
			"title":   title,
			"content": trim(rowString(row, "content")),
			"uri":     rowString(row, "uri"),
		})
	}

	c.OK(map[string]any{
		"keyword":      keywords,
		"list":         list,
		"current_page": page,
		"total":        total,
		"type":         typ,
		"page_size":    perPage,
	})
}
