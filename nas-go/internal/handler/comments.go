package handler

import (
	"context"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

// 视频评论表：按文件 id 挂在 vb_file 下，匿名也能发。
const createCommentTableSQL = `CREATE TABLE IF NOT EXISTS vb_file_comment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_id INT NOT NULL,
  user_id INT NOT NULL DEFAULT 0,
  author VARCHAR(64) NOT NULL DEFAULT '',
  content VARCHAR(1000) NOT NULL,
  create_time BIGINT NOT NULL DEFAULT 0,
  is_deleted TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_file_comment_file (file_id, is_deleted, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`

// ensureCommentTable 首次读写评论时建表；失败会在下次请求时重试。
func (a *App) ensureCommentTable(ctx context.Context) error {
	a.commentMu.Lock()
	ready := a.commentReady
	a.commentMu.Unlock()
	if ready {
		return nil
	}

	if _, err := a.Store.Exec(ctx, createCommentTableSQL); err != nil {
		return err
	}

	a.commentMu.Lock()
	a.commentReady = true
	a.commentMu.Unlock()
	return nil
}

// videosComments 列出某个视频的评论，最新的在前。
// GET /videos/comments?file_id=123[&limit=200]
func (a *App) videosComments(c *web.Ctx) {
	fileID := c.Int("file_id", 0)
	if fileID <= 0 {
		c.Fail(400, "缺少 file_id 参数")
		return
	}

	ctx := c.R.Context()
	if err := a.ensureCommentTable(ctx); err != nil {
		c.ServerError(err)
		return
	}

	limit := c.Int("limit", 200)
	if limit <= 0 || limit > 500 {
		limit = 200
	}

	rows, err := a.Store.Query(ctx,
		"SELECT id, file_id, user_id, author, content, create_time FROM vb_file_comment "+
			"WHERE file_id=? AND is_deleted=0 ORDER BY id DESC LIMIT ?", fileID, limit)
	if err != nil {
		c.ServerError(err)
		return
	}

	list := make([]map[string]any, 0, len(rows))
	for _, r := range rows {
		list = append(list, commentJSON(r))
	}

	count, err := a.Store.IntValue(ctx,
		"SELECT COUNT(*) FROM vb_file_comment WHERE file_id=? AND is_deleted=0", fileID)
	if err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{
		"list":  list,
		"count": int(count),
	})
}

// videosCommentCreate 发表评论。登录用户自动带上 user_id 和昵称，未登录按游客处理。
// POST /videos/comment  body: {file_id, content, author?}
func (a *App) videosCommentCreate(c *web.Ctx) {
	fileID := c.Int("file_id", 0)
	if fileID <= 0 {
		c.Fail(400, "缺少 file_id 参数")
		return
	}

	content := trim(c.Str("content"))
	if content == "" {
		c.Fail(400, "评论内容不能为空")
		return
	}
	if runeLen(content) > 500 {
		c.Fail(400, "评论内容不能超过 500 字")
		return
	}

	ctx := c.R.Context()
	if err := a.ensureCommentTable(ctx); err != nil {
		c.ServerError(err)
		return
	}

	exists, err := a.Store.IntValue(ctx,
		"SELECT COUNT(*) FROM vb_file WHERE id=? AND uri LIKE '%.mp4'", fileID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if exists == 0 {
		c.Fail(400, "视频不存在")
		return
	}

	userID := 0
	author := trim(c.Str("author"))
	if uid, ok, err := c.OptionalAuth(); err != nil {
		c.ServerError(err)
		return
	} else if ok {
		userID = uid
		if author == "" {
			if row, err := a.Store.QueryOne(ctx,
				"SELECT display_name, username FROM vb_user WHERE id=? LIMIT 1", uid); err == nil && row != nil {
				author = trim(rowString(row, "display_name"))
				if author == "" {
					author = trim(rowString(row, "username"))
				}
			}
		}
	}
	if author == "" {
		author = "匿名"
	}
	if runeLen(author) > 64 {
		author = string([]rune(author)[:64])
	}

	createTime := nowUnix()
	id, err := a.Store.InsertRow(ctx, "vb_file_comment", map[string]any{
		"file_id":     fileID,
		"user_id":     userID,
		"author":      author,
		"content":     content,
		"create_time": createTime,
	})
	if err != nil {
		c.ServerError(err)
		return
	}

	count, err := a.Store.IntValue(ctx,
		"SELECT COUNT(*) FROM vb_file_comment WHERE file_id=? AND is_deleted=0", fileID)
	if err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{
		"id":          int(id),
		"file_id":     fileID,
		"user_id":     userID,
		"author":      author,
		"content":     content,
		"create_time": createTime,
		"count":       int(count),
	})
}

func commentJSON(row map[string]any) map[string]any {
	return map[string]any{
		"id":          int(store.ToInt64(row["id"])),
		"file_id":     int(store.ToInt64(row["file_id"])),
		"user_id":     int(store.ToInt64(row["user_id"])),
		"author":      rowString(row, "author"),
		"content":     rowString(row, "content"),
		"create_time": int(store.ToInt64(row["create_time"])),
	}
}
