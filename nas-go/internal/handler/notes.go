package handler

import (
	"strings"
	"unicode"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

func (a *App) noteList(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	page := c.Int("page", 1)
	if page < 1 {
		page = 1
	}
	pageSize := c.Int("page_size", 20)
	if pageSize < 1 {
		pageSize = 1
	}
	if pageSize > 100 {
		pageSize = 100
	}
	offset := (page - 1) * pageSize

	keyword := trim(c.Str("keyword"))
	terms := strings.FieldsFunc(keyword, unicode.IsSpace)

	var keywordWhere strings.Builder
	var bind []any
	for _, term := range terms {
		keywordWhere.WriteString(" AND wikilog.content LIKE ?")
		bind = append(bind, likeArg(term))
	}

	const latestJoin = `
    JOIN(
      SELECT note_id, id FROM (
        SELECT note_id, id,
          ROW_NUMBER() OVER (PARTITION BY note_id ORDER BY created_time DESC, id DESC) AS rn
        FROM vb_note_wikilog
      ) AS ranked WHERE rn = 1
    ) AS latest ON note.id = latest.note_id
    JOIN vb_note_wikilog AS wikilog ON wikilog.id = latest.id`

	base := ` FROM vb_note AS note` + latestJoin + ` WHERE note.user_id = ?` + keywordWhere.String()

	countArgs := append([]any{userID}, bind...)
	total, err := a.Store.IntValue(c.R.Context(), "SELECT COUNT(*) AS total"+base, countArgs...)
	if err != nil {
		c.ServerError(err)
		return
	}

	queryArgs := append([]any{}, countArgs...)
	queryArgs = append(queryArgs, pageSize, offset)

	rows, err := a.Store.Query(c.R.Context(),
		`SELECT note.id AS note_id, note.created_time, wikilog.id AS wikilog_id,
       wikilog.created_time AS updated_time, wikilog.content, note.is_pinned, note.is_starred`+
			base+` ORDER BY note.is_pinned DESC, wikilog.created_time DESC LIMIT ? OFFSET ?`, queryArgs...)
	if err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{
		"list":      rows,
		"total":     total,
		"page":      page,
		"page_size": pageSize,
	})
}

func (a *App) noteSave(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()

	now := nowMilli()
	content := c.Str("content")

	rawNoteID, _ := c.Raw("note_id")
	isCreate := false
	switch v := rawNoteID.(type) {
	case string:
		isCreate = v == "-1"
	case int64:
		isCreate = v == -1
	case int:
		isCreate = v == -1
	case float64:
		isCreate = v == -1
	}

	hasChanges := true
	if c.Has("has_changes") {
		hasChanges = c.Int("has_changes", 1) == 1
	}

	baseRaw, hasBase := c.Raw("base_id")
	baseIDPresent := hasBase && baseRaw != nil
	baseID := store.ToInt64(baseRaw)

	var (
		noteID int
		latest map[string]any
	)

	if isCreate {
		if !hasChanges {
			c.OK(map[string]any{"conflict": false, "conflict_wikilog_id": nil})
			return
		}
		id, err := a.Store.InsertRow(ctx, "vb_note", map[string]any{
			"created_time": now,
			"user_id":      userID,
		})
		if err != nil {
			c.ServerError(err)
			return
		}
		noteID = int(id)
	} else {
		noteID = int(store.ToInt64(rawNoteID))
		existing, err := a.Store.QueryOne(ctx, "SELECT id, user_id FROM vb_note WHERE id=? LIMIT 1", noteID)
		if err != nil {
			c.ServerError(err)
			return
		}
		if existing == nil {
			c.Fail(404, "笔记不存在")
			return
		}
		if int(store.ToInt64(existing["user_id"])) != userID {
			c.Fail(403, "无权操作此笔记")
			return
		}
		latest, err = a.Store.QueryOne(ctx,
			"SELECT * FROM vb_note_wikilog WHERE note_id=? ORDER BY id DESC LIMIT 1", noteID)
		if err != nil {
			c.ServerError(err)
			return
		}
	}

	conflict := baseIDPresent && latest != nil && store.ToInt64(latest["id"]) > baseID
	conflictID := any(nil)
	if conflict {
		conflictID = store.ToInt64(latest["id"])
	}

	if !hasChanges {
		data := map[string]any{}
		for k, v := range latest {
			data[k] = v
		}
		data["conflict"] = conflict
		data["conflict_wikilog_id"] = conflictID
		c.OK(data)
		return
	}

	if latest != nil && latest["content"] != nil && rowString(latest, "content") == content {
		data := map[string]any{}
		for k, v := range latest {
			data[k] = v
		}
		data["conflict"] = false
		data["conflict_wikilog_id"] = nil
		c.OK(data)
		return
	}

	id, err := a.Store.InsertRow(ctx, "vb_note_wikilog", map[string]any{
		"note_id":      noteID,
		"content":      content,
		"created_time": now,
	})
	if err != nil {
		c.ServerError(err)
		return
	}

	c.OK(map[string]any{
		"note_id":             noteID,
		"content":             content,
		"created_time":        now,
		"id":                  id,
		"conflict":            conflict,
		"conflict_wikilog_id": conflictID,
	})
}

func (a *App) noteHistory(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	noteID := c.Int("note_id", 0)

	note, err := a.Store.QueryOne(c.R.Context(), "SELECT id, user_id FROM vb_note WHERE id=? LIMIT 1", noteID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if note == nil {
		c.Fail(404, "笔记不存在")
		return
	}
	if int(store.ToInt64(note["user_id"])) != userID {
		c.Fail(403, "无权操作此笔记")
		return
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT * FROM vb_note_wikilog WHERE note_id=? ORDER BY created_time DESC", noteID)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(rows)
}

func (a *App) noteOp(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	noteID := c.Int("note_id", 0)
	action := c.Str("action")

	note, err := a.Store.QueryOne(c.R.Context(), "SELECT id, user_id FROM vb_note WHERE id=? LIMIT 1", noteID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if note == nil {
		c.Fail(404, "笔记不存在")
		return
	}
	if int(store.ToInt64(note["user_id"])) != userID {
		c.Fail(403, "无权操作此笔记")
		return
	}

	var set map[string]any
	switch action {
	case "pin":
		set = map[string]any{"is_pinned": 1}
	case "unpin":
		set = map[string]any{"is_pinned": 0}
	case "star":
		set = map[string]any{"is_starred": 1}
	case "unstar":
		set = map[string]any{"is_starred": 0}
	default:
		c.Fail(400, "不支持的操作")
		return
	}

	if _, err := a.Store.UpdateRow(c.R.Context(), "vb_note", set, "id=?", noteID); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(nil)
}
