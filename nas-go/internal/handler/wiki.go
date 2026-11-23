package handler

import (
	"regexp"
	"strings"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

func (a *App) wikiList(c *web.Ctx) {
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT * FROM vb_wiki_meta WHERE is_deleted=0")
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(rows)
}

func (a *App) wikiGetDetail(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	metaID := c.Int("id", 0)
	row, err := a.latestWikiContent(c, metaID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if row == nil {
		c.OK(nil)
		return
	}

	content := rowString(row, "content")
	if err := a.refreshRelationship(c, metaID, content); err != nil {
		c.ServerError(err)
		return
	}
	if _, err := a.Store.InsertRow(c.R.Context(), "vb_wiki_user_visit", map[string]any{
		"meta_id":    metaID,
		"user_id":    userID,
		"visit_time": nowUnix(),
	}); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(row)
}

func (a *App) latestWikiContent(c *web.Ctx, metaID int) (map[string]any, error) {
	return a.Store.QueryOne(c.R.Context(),
		"SELECT n.name AS namo, w.content FROM vb_wiki AS w "+
			"JOIN vb_wiki_meta n ON w.namo_id = n.id WHERE n.id=? ORDER BY w.id DESC LIMIT 1", metaID)
}

func (a *App) wikiVisits(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT v.meta_id, m.name AS namo, m.relationship, v.visit_time "+
			"FROM vb_wiki_user_visit v LEFT JOIN vb_wiki_meta m ON m.id = v.meta_id "+
			"WHERE v.user_id=? ORDER BY v.id DESC LIMIT 50", userID)
	if err != nil {
		c.ServerError(err)
		return
	}

	for _, row := range rows {
		var rel []any
		if raw := rowString(row, "relationship"); strings.TrimSpace(raw) != "" {
			if err := jsonUnmarshal(raw, &rel); err != nil || rel == nil {
				rel = []any{}
			}
		} else {
			rel = []any{}
		}
		row["relationship"] = rel
	}

	c.OK(rows)
}

func (a *App) wikiSave2(c *web.Ctx) {
	ctx := c.R.Context()
	id := c.Int("id", 0)
	namo := c.Str("namo")
	content := c.Str("content")

	var meta map[string]any
	if id != 0 {
		var err error
		meta, err = a.Store.QueryOne(ctx, "SELECT id, name FROM vb_wiki_meta WHERE id=? LIMIT 1", id)
		if err != nil {
			c.ServerError(err)
			return
		}
		if meta == nil {
			c.JSON(201, "不存在项目 "+store.ToString(id), nil)
			return
		}
	}

	dup, err := a.Store.QueryOne(ctx,
		"SELECT id FROM vb_wiki_meta WHERE name=? AND id<>? AND is_deleted=0 LIMIT 1", namo, id)
	if err != nil {
		c.ServerError(err)
		return
	}
	if dup != nil {
		c.Fail(400, "已有一条同名词条")
		return
	}

	if meta == nil {
		newID, err := a.Store.InsertRow(ctx, "vb_wiki_meta", map[string]any{
			"name":       namo,
			"created_at": nowUnix(),
		})
		if err != nil {
			c.ServerError(err)
			return
		}
		id = int(newID)
	} else {
		renamed := namo != rowString(meta, "name")
		old, err := a.latestWikiContent(c, id)
		if err != nil {
			c.ServerError(err)
			return
		}
		if old != nil && !renamed && content == rowString(old, "content") {
			c.Fail(400, "没有变化")
			return
		}
		if renamed {
			if _, err := a.Store.Exec(ctx, "UPDATE vb_wiki_meta SET name=? WHERE id=?", namo, id); err != nil {
				c.ServerError(err)
				return
			}
		}
	}

	if _, err := a.Store.InsertRow(ctx, "vb_wiki", map[string]any{
		"namo_id":    id,
		"content":    content,
		"created_at": nowUnix(),
	}); err != nil {
		c.ServerError(err)
		return
	}

	if err := a.refreshRelationship(c, id, content); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id})
}

func (a *App) refreshRelationship(c *web.Ctx, id int, content string) error {
	ids, err := a.linkIDs(c, content, id)
	if err != nil {
		return err
	}
	jsonText := compactJSON(ids)
	_, err = a.Store.Exec(c.R.Context(), "UPDATE vb_wiki_meta SET relationship=? WHERE id=?", jsonText, id)
	return err
}

var wikiLinkRe = regexp.MustCompile("`([^`]+)`")

func (a *App) linkIDs(c *web.Ctx, content string, selfID int) ([]int, error) {
	rows, err := a.Store.Query(c.R.Context(),
		"SELECT id, name FROM vb_wiki_meta WHERE is_deleted=0")
	if err != nil {
		return nil, err
	}
	byName := make(map[string]int, len(rows))
	for _, row := range rows {
		byName[rowString(row, "name")] = int(store.ToInt64(row["id"]))
	}

	found := make([]int, 0, 4)
	seen := make(map[int]struct{}, 4)
	inBlock := false
	for _, line := range strings.Split(content, "\n") {
		if strings.HasPrefix(line, "```") {
			inBlock = !inBlock
			continue
		}
		if inBlock {
			continue
		}
		for _, m := range wikiLinkRe.FindAllStringSubmatch(line, -1) {
			name := m[1]
			id, ok := byName[name]
			if !ok || id == selfID {
				continue
			}
			if _, dup := seen[id]; dup {
				continue
			}
			seen[id] = struct{}{}
			found = append(found, id)
		}
	}
	return found, nil
}

func (a *App) wikiDelete(c *web.Ctx) {
	namo := c.Str("namo")
	ctx := c.R.Context()

	item, err := a.Store.QueryOne(ctx, "SELECT id FROM vb_wiki_meta WHERE name=? LIMIT 1", namo)
	if err != nil {
		c.ServerError(err)
		return
	}
	if item == nil {
		c.JSON(201, "不存在项目 "+namo, nil)
		return
	}

	if _, err := a.Store.Exec(ctx, "UPDATE vb_wiki_meta SET is_deleted=1 WHERE name=?", namo); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(nil)
}
