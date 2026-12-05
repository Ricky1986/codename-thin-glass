package handler

import (
	"math/rand"
	"strconv"
	"strings"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

// 演示站只展示这些作者的视频：访客看到的内容要可控
var demoVideoAuthors = map[string]struct{}{
	"力克·胡哲":       {},
	"赞美之泉儿童敬拜":    {},
	"赞美之泉":        {},
	"FGA Worship": {},
}

func demoAuthorAllowed(author string) bool {
	_, ok := demoVideoAuthors[strings.TrimSpace(author)]
	return ok
}

func (a *App) videosList(c *web.Ctx) {
	rows, err := a.Store.Query(c.R.Context(), "SELECT * FROM vb_file WHERE uri LIKE '%.mp4'")
	if err != nil {
		c.ServerError(err)
		return
	}

	videos := make([]map[string]any, 0, len(rows))
	ids := make([]int, 0, len(rows))
	index := make(map[int]int, len(rows))

	for _, row := range rows {
		id := int(store.ToInt64(row["id"]))
		video := make(map[string]any, len(row)+3)
		for k, v := range row {
			video[k] = v
		}

		meta := map[string]any{}
		if v, ok := video["create_at"]; ok {
			meta["create_at"] = v
			delete(video, "create_at")
		}
		video["metadata"] = meta
		video["event_time"] = 0
		video["comment_count"] = 0

		index[id] = len(videos)
		videos = append(videos, video)
		ids = append(ids, id)
	}

	if len(ids) > 0 {
		metaRows, err := a.Store.Query(c.R.Context(),
			"SELECT file_id, name, value FROM vb_file_metadata WHERE file_id IN ("+placeholders(len(ids))+")",
			anyArgs(ids)...)
		if err != nil {
			c.ServerError(err)
			return
		}
		for _, m := range metaRows {
			fid := int(store.ToInt64(m["file_id"]))
			pos, ok := index[fid]
			if !ok {
				continue
			}
			name := rowString(m, "name")
			value := rowString(m, "value")
			videos[pos]["metadata"].(map[string]any)[name] = value
			if name == "event_time" {
				videos[pos]["event_time"] = int(store.ToInt64(value))
			}
		}
	}

	// 评论数用于列表上的评论按钮；建表/查询失败都不影响视频列表本身
	if len(ids) > 0 {
		if err := a.ensureCommentTable(c.R.Context()); err == nil {
			countRows, err := a.Store.Query(c.R.Context(),
				"SELECT file_id, COUNT(*) AS cnt FROM vb_file_comment WHERE file_id IN ("+placeholders(len(ids))+
					") AND is_deleted=0 GROUP BY file_id", anyArgs(ids)...)
			if err == nil {
				for _, r := range countRows {
					pos, ok := index[int(store.ToInt64(r["file_id"]))]
					if ok {
						videos[pos]["comment_count"] = int(store.ToInt64(r["cnt"]))
					}
				}
			}
		}
	}

	// 演示模式下只留下白名单作者的视频
	if a.isDemoMode(c.R) {
		videos = filterDemoVideos(videos)
	}

	sorted := sortVideos(videos)
	c.JSON(200, "", sorted)
}

// filterDemoVideos 按 metadata.author 过滤演示站可见的视频
func filterDemoVideos(videos []map[string]any) []map[string]any {
	out := make([]map[string]any, 0, len(videos))
	for _, video := range videos {
		meta, _ := video["metadata"].(map[string]any)
		if demoAuthorAllowed(store.ToString(meta["author"])) {
			out = append(out, video)
		}
	}
	return out
}

// sortVideos 复刻 PHP 版的混排规则：
// 每组 10 个由 6 个 2018 年后的 + 4 个 2018 年前的随机组成。
func sortVideos(videos []map[string]any) []map[string]any {
	const cutoff = int64(1514736000) // 2018-01-01 Asia/Shanghai

	var newOnes, oldOnes []map[string]any
	for _, v := range videos {
		if store.ToInt64(v["event_time"]) >= cutoff {
			newOnes = append(newOnes, v)
		} else {
			oldOnes = append(oldOnes, v)
		}
	}

	rand.Shuffle(len(newOnes), func(i, j int) { newOnes[i], newOnes[j] = newOnes[j], newOnes[i] })
	rand.Shuffle(len(oldOnes), func(i, j int) { oldOnes[i], oldOnes[j] = oldOnes[j], oldOnes[i] })

	popNew := func() (map[string]any, bool) {
		if len(newOnes) == 0 {
			return nil, false
		}
		v := newOnes[len(newOnes)-1]
		newOnes = newOnes[:len(newOnes)-1]
		return v, true
	}
	popOld := func() (map[string]any, bool) {
		if len(oldOnes) == 0 {
			return nil, false
		}
		v := oldOnes[len(oldOnes)-1]
		oldOnes = oldOnes[:len(oldOnes)-1]
		return v, true
	}

	var mixed []map[string]any
	for len(newOnes) > 0 || len(oldOnes) > 0 {
		var chunk []map[string]any
		for i := 0; i < 6; i++ {
			v, ok := popNew()
			if !ok {
				break
			}
			chunk = append(chunk, v)
		}
		for i := 0; i < 4; i++ {
			v, ok := popOld()
			if !ok {
				break
			}
			chunk = append(chunk, v)
		}
		for len(chunk) < 10 && (len(newOnes) > 0 || len(oldOnes) > 0) {
			if v, ok := popNew(); ok {
				chunk = append(chunk, v)
			} else if v, ok := popOld(); ok {
				chunk = append(chunk, v)
			}
		}
		rand.Shuffle(len(chunk), func(i, j int) { chunk[i], chunk[j] = chunk[j], chunk[i] })
		mixed = append(mixed, chunk...)
	}

	return mixed
}

func (a *App) videosLikes(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT file_id, user_id, liked_updated_time FROM vb_file_user_rel WHERE is_liked=1")
	if err != nil {
		c.ServerError(err)
		return
	}

	result := make(map[string]map[string]any, len(rows))
	for _, row := range rows {
		id := store.ToString(row["file_id"])
		item, exists := result[id]
		if !exists {
			item = map[string]any{"count": 0, "liked": false, "liked_time": 0}
			result[id] = item
		}
		item["count"] = item["count"].(int) + 1
		if int(store.ToInt64(row["user_id"])) == userID {
			item["liked"] = true
			item["liked_time"] = int(store.ToInt64(row["liked_updated_time"]))
		}
	}
	if len(result) == 0 {
		// PHP 的空数组编码出来是 []，不是 {}
		c.OK([]any{})
		return
	}
	c.OK(result)
}

func (a *App) videosLiked(c *web.Ctx) {
	current, ok := c.Auth()
	if !ok {
		return
	}
	userID := current
	if uid := c.Int("user_id", 0); uid > 0 {
		userID = uid
	}

	ctx := c.R.Context()
	rows, err := a.Store.Query(ctx,
		"SELECT file_id FROM vb_file_user_rel WHERE user_id=? AND is_liked=1 ORDER BY liked_updated_time DESC", userID)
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

	videoRows, err := a.Store.Query(ctx,
		"SELECT id, title, uri FROM vb_file WHERE id IN ("+placeholders(len(ids))+") AND uri LIKE '%.mp4'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}

	metaRows, err := a.Store.Query(ctx,
		"SELECT file_id, value FROM vb_file_metadata WHERE file_id IN ("+placeholders(len(ids))+") AND name='author'", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	authors := map[int]string{}
	for _, m := range metaRows {
		authors[int(store.ToInt64(m["file_id"]))] = rowString(m, "value")
	}

	countRows, err := a.Store.Query(ctx,
		"SELECT file_id, COUNT(*) AS cnt FROM vb_file_user_rel WHERE file_id IN ("+placeholders(len(ids))+
			") AND is_liked=1 GROUP BY file_id", anyArgs(ids)...)
	if err != nil {
		c.ServerError(err)
		return
	}
	counts := make(map[int]int, len(countRows))
	for _, r := range countRows {
		counts[int(store.ToInt64(r["file_id"]))] = int(store.ToInt64(r["cnt"]))
	}

	byID := make(map[int]map[string]any, len(videoRows))
	for _, v := range videoRows {
		id := int(store.ToInt64(v["id"]))
		byID[id] = map[string]any{
			"id":         id,
			"title":      v["title"],
			"uri":        v["uri"],
			"metadata":   map[string]any{"author": authors[id]},
			"like_count": counts[id],
		}
	}

	demo := a.isDemoMode(c.R)
	list := make([]map[string]any, 0, len(ids))
	for _, id := range ids {
		if v, ok := byID[id]; ok {
			// 演示模式下只留白名单作者的视频
			if demo && !demoAuthorAllowed(authors[id]) {
				continue
			}
			list = append(list, v)
		}
	}
	c.OK(map[string]any{"list": list})
}

func (a *App) videosLike(c *web.Ctx) {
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

	count, err := a.Store.IntValue(ctx, "SELECT COUNT(*) FROM vb_file_user_rel WHERE file_id=? AND is_liked=1", id)
	if err != nil {
		c.ServerError(err)
		return
	}

	likedTime := int64(0)
	if liked {
		likedTime = now
	}
	c.OK(map[string]any{
		"id":         id,
		"liked":      liked,
		"count":      count,
		"liked_time": likedTime,
	})
}

func (a *App) videosAutonext(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()

	if !c.Post() {
		raw, err := a.Store.Value(ctx, "SELECT video_auto_next FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
		if err != nil {
			c.ServerError(err)
			return
		}
		c.OK(map[string]any{"value": phpBool(raw)})
		return
	}

	if !c.Has("value") {
		c.Fail(400, "缺少 value 参数")
		return
	}
	value := c.Bool("value")
	if err := a.putUserOption(ctx, userID, "video_auto_next", strconv.Itoa(boolToInt(value))); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"value": value})
}
