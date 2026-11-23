package handler

import (
	"sort"
	"strings"

	"nas-go/internal/store"
	"nas-go/internal/web"
)

// ===== 读 =====

func (a *App) tikuTagCond(c *web.Ctx) (string, []any) {
	if v, exists := c.Raw("tag_none"); exists && store.ToString(v) != "" {
		return " AND tag IS NULL", nil
	}
	if tag := trim(c.Str("tag")); tag != "" {
		return " AND tag=?", []any{tag}
	}
	return "", nil
}

func (a *App) tikuModuleCond(c *web.Ctx) (string, []any) {
	raw := trim(c.Str("module_id"))
	if raw == "" {
		return "", nil
	}
	ids := parseIntCSV(raw)
	return " AND module_id IN (" + placeholders(len(ids)) + ")", anyArgs(ids)
}

func (a *App) tikuList(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	conds := []string{"user_id=?"}
	args := []any{userID}
	if cond, extra := a.tikuModuleCond(c); cond != "" {
		conds = append(conds, strings.TrimPrefix(cond, " AND "))
		args = append(args, extra...)
	}
	if cond, extra := a.tikuTagCond(c); cond != "" {
		conds = append(conds, strings.TrimPrefix(cond, " AND "))
		args = append(args, extra...)
	}
	if keyword := trim(c.Str("keyword")); keyword != "" {
		conds = append(conds, "(question LIKE ? OR answer LIKE ?)")
		args = append(args, likeArg(keyword), likeArg(keyword))
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT * FROM vb_tiku WHERE "+strings.Join(conds, " AND ")+" ORDER BY id DESC", args...)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(rows)
}

func (a *App) countByModule(c *web.Ctx, userID int, filter bool) (map[int]int, error) {
	query := "SELECT module_id, COUNT(*) AS cnt FROM vb_tiku WHERE user_id=?"
	args := []any{userID}
	if filter {
		if cond, extra := a.tikuTagCond(c); cond != "" {
			query += cond
			args = append(args, extra...)
		}
	}
	query += " GROUP BY module_id"

	rows, err := a.Store.Query(c.R.Context(), query, args...)
	if err != nil {
		return nil, err
	}
	out := make(map[int]int, len(rows))
	for _, row := range rows {
		out[int(store.ToInt64(row["module_id"]))] = int(store.ToInt64(row["cnt"]))
	}
	return out, nil
}

func (a *App) tikuModules(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	rows, err := a.Store.Query(c.R.Context(),
		"SELECT * FROM vb_tiku_module WHERE user_id=? ORDER BY id ASC", userID)
	if err != nil {
		c.ServerError(err)
		return
	}

	order := a.readModuleOrder(c, userID)
	if len(order) > 0 {
		rank := make(map[int]int, len(order))
		for i, id := range order {
			rank[id] = i
		}
		sort.SliceStable(rows, func(i, j int) bool {
			ai := int(store.ToInt64(rows[i]["id"]))
			aj := int(store.ToInt64(rows[j]["id"]))
			ri, iok := rank[ai]
			rj, jok := rank[aj]
			if !iok {
				ri = int(^uint(0) >> 1)
			}
			if !jok {
				rj = int(^uint(0) >> 1)
			}
			if ri != rj {
				return ri < rj
			}
			return ai < aj
		})
	}

	counts, err := a.countByModule(c, userID, true)
	if err != nil {
		c.ServerError(err)
		return
	}
	totals, err := a.countByModule(c, userID, false)
	if err != nil {
		c.ServerError(err)
		return
	}

	for _, row := range rows {
		id := int(store.ToInt64(row["id"]))
		row["count"] = counts[id]
		row["total"] = totals[id]
	}

	c.OK(map[string]any{
		"modules":       rows,
		"uncategorized": counts[0],
	})
}

func (a *App) tikuTags(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()

	rows, err := a.Store.Query(ctx,
		"SELECT tag FROM vb_tiku WHERE user_id=? GROUP BY tag ORDER BY tag ASC", userID)
	if err != nil {
		c.ServerError(err)
		return
	}

	query := "SELECT tag, COUNT(*) AS cnt FROM vb_tiku WHERE user_id=?"
	args := []any{userID}
	if cond, extra := a.tikuModuleCond(c); cond != "" {
		query += cond
		args = append(args, extra...)
	}
	query += " GROUP BY tag"

	counted, err := a.Store.Query(ctx, query, args...)
	if err != nil {
		c.ServerError(err)
		return
	}

	byTag := make(map[string]int, len(counted))
	none, all := 0, 0
	for _, row := range counted {
		count := int(store.ToInt64(row["cnt"]))
		all += count
		if row["tag"] == nil {
			none = count
		} else {
			byTag[rowString(row, "tag")] = count
		}
	}

	tags := make([]map[string]any, 0, len(rows))
	for _, row := range rows {
		if row["tag"] == nil {
			continue
		}
		tag := rowString(row, "tag")
		tags = append(tags, map[string]any{"tag": tag, "count": byTag[tag]})
	}

	c.OK(map[string]any{"tags": tags, "none": none, "all": all})
}

// ===== 模块写操作 =====

func (a *App) checkModuleName(c *web.Ctx, userID int, raw string, excludeID int) (string, error) {
	name := trim(raw)
	if name == "" {
		return "", errorf("模块名不能为空")
	}
	if runeLen(name) > 50 {
		return "", errorf("模块名最多 50 个字")
	}

	query := "SELECT id FROM vb_tiku_module WHERE user_id=? AND name=?"
	args := []any{userID, name}
	if excludeID != 0 {
		query += " AND id<>?"
		args = append(args, excludeID)
	}
	row, err := a.Store.QueryOne(c.R.Context(), query+" LIMIT 1", args...)
	if err != nil {
		return "", err
	}
	if row != nil {
		return "", errorf("模块「%s」已经存在", name)
	}
	return name, nil
}

func (a *App) tikuSaveModule(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	name, err := a.checkModuleName(c, userID, c.Str("name"), 0)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	now := nowMilli()
	id, err := a.Store.InsertRow(c.R.Context(), "vb_tiku_module", map[string]any{
		"user_id":      userID,
		"name":         name,
		"created_time": now,
		"updated_time": now,
	})
	if err != nil {
		if isDuplicateKey(err) {
			c.Fail(400, "模块「"+name+"」已经存在")
			return
		}
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id, "name": name})
}

func (a *App) tikuUpdateModule(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	id := c.Int("id", 0)

	exists, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id FROM vb_tiku_module WHERE id=? AND user_id=? LIMIT 1", id, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if exists == nil {
		c.Fail(400, "模块不存在")
		return
	}

	name, err := a.checkModuleName(c, userID, c.Str("name"), id)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	_, err = a.Store.Exec(c.R.Context(),
		"UPDATE vb_tiku_module SET name=?, updated_time=? WHERE id=? AND user_id=?",
		name, nowMilli(), id, userID)
	if err != nil {
		if isDuplicateKey(err) {
			c.Fail(400, "模块「"+name+"」已经存在")
			return
		}
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id, "name": name})
}

func (a *App) tikuDeleteModule(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	id := c.Int("id", 0)

	module, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id, name FROM vb_tiku_module WHERE id=? AND user_id=? LIMIT 1", id, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if module == nil {
		c.Fail(400, "模块不存在")
		return
	}

	count, err := a.Store.IntValue(c.R.Context(),
		"SELECT COUNT(*) FROM vb_tiku WHERE user_id=? AND module_id=?", userID, id)
	if err != nil {
		c.ServerError(err)
		return
	}
	if count > 0 {
		c.Fail(400, "模块「"+rowString(module, "name")+"」里还有 "+store.ToString(count)+" 道题，先挪走再删")
		return
	}

	if _, err := a.Store.Exec(c.R.Context(),
		"DELETE FROM vb_tiku_module WHERE id=? AND user_id=?", id, userID); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(nil)
}

// ===== 页面偏好 =====

func (a *App) readOptions(c *web.Ctx, userID int) map[string]any {
	raw, err := a.Store.Value(c.R.Context(),
		"SELECT tiku_options FROM vb_user_app_option WHERE user_id=? LIMIT 1", userID)
	if err != nil || raw == nil {
		return map[string]any{}
	}
	return decodeObject(store.ToString(raw))
}

func (a *App) writeOptions(c *web.Ctx, userID int, patch map[string]any) error {
	options := a.readOptions(c, userID)
	for k, v := range patch {
		if v == nil {
			delete(options, k)
		} else {
			options[k] = v
		}
	}
	jsonText := compactJSON(options)
	if jsonText == "" {
		return errorf("题库选项序列化失败")
	}
	return a.putUserOption(c.R.Context(), userID, "tiku_options", jsonText)
}

func (a *App) readModuleOrder(c *web.Ctx, userID int) []int {
	raw, ok := a.readOptions(c, userID)["module_order"]
	if !ok {
		return nil
	}
	list, ok := raw.([]any)
	if !ok {
		return nil
	}
	out := make([]int, 0, len(list))
	for _, v := range list {
		out = append(out, int(store.ToInt64(v)))
	}
	return out
}

func (a *App) tikuModuleOrder(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	ids := uniqueInts(parseIntCSV(c.Str("ids")))
	filtered := make([]int, 0, len(ids))
	for _, id := range ids {
		if id > 0 {
			filtered = append(filtered, id)
		}
	}

	var patchValue any
	if len(filtered) > 0 {
		patchValue = filtered
	}
	if err := a.writeOptions(c, userID, map[string]any{"module_order": patchValue}); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"ids": filtered})
}

// ===== 题目写操作 =====

func (a *App) checkTikuForm(c *web.Ctx, userID int) (question, answer string, moduleID int, err error) {
	question = trim(c.Str("question"))
	answer = trim(c.Str("answer"))
	moduleID = c.Int("module_id", 0)

	if question == "" {
		return "", "", 0, errorf("题目不能为空")
	}
	if moduleID != 0 {
		module, err := a.Store.QueryOne(c.R.Context(),
			"SELECT id FROM vb_tiku_module WHERE id=? AND user_id=? LIMIT 1", moduleID, userID)
		if err != nil {
			return "", "", 0, err
		}
		if module == nil {
			return "", "", 0, errorf("模块不存在")
		}
	}
	return question, answer, moduleID, nil
}

func (a *App) tikuSave(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	question, answer, moduleID, err := a.checkTikuForm(c, userID)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}
	now := nowMilli()
	id, err := a.Store.InsertRow(c.R.Context(), "vb_tiku", map[string]any{
		"user_id":      userID,
		"module_id":    moduleID,
		"question":     question,
		"answer":       answer,
		"created_time": now,
		"updated_time": now,
	})
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id})
}

func (a *App) tikuUpdate(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	id := c.Int("id", 0)

	question, answer, moduleID, err := a.checkTikuForm(c, userID)
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	exists, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id FROM vb_tiku WHERE id=? AND user_id=? LIMIT 1", id, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if exists == nil {
		c.Fail(400, "题目不存在")
		return
	}

	_, err = a.Store.Exec(c.R.Context(),
		"UPDATE vb_tiku SET question=?, answer=?, module_id=?, updated_time=? WHERE id=? AND user_id=?",
		question, answer, moduleID, nowMilli(), id, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(nil)
}

func (a *App) tikuTag(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	id := c.Int("id", 0)
	tag := trim(c.Str("tag"))

	exists, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id FROM vb_tiku WHERE id=? AND user_id=? LIMIT 1", id, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if exists == nil {
		c.Fail(400, "题目不存在")
		return
	}
	if runeLen(tag) > 100 {
		c.Fail(400, "标记最多 100 个字")
		return
	}

	var value any
	if tag != "" {
		value = tag
	}
	if _, err := a.Store.Exec(c.R.Context(),
		"UPDATE vb_tiku SET tag=?, updated_time=? WHERE id=? AND user_id=?",
		value, nowMilli(), id, userID); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id, "tag": value})
}

func (a *App) tikuFilter(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	if !c.Post() {
		var ids []int
		if list, isArr := a.readOptions(c, userID)["checked_modules"].([]any); isArr {
			for _, v := range list {
				ids = append(ids, int(store.ToInt64(v)))
			}
		}
		if ids == nil {
			ids = []int{}
		}
		c.OK(map[string]any{"module_id": ids})
		return
	}

	ids := uniqueInts(parseIntCSV(c.Str("module_id")))
	var patchValue any
	if len(ids) > 0 {
		patchValue = ids
	}
	if err := a.writeOptions(c, userID, map[string]any{"checked_modules": patchValue}); err != nil {
		c.ServerError(err)
		return
	}
	if ids == nil {
		ids = []int{}
	}
	c.OK(map[string]any{"module_id": ids})
}

func (a *App) tikuShowall(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	if !c.Post() {
		c.OK(map[string]any{"value": phpBool(a.readOptions(c, userID)["show_all_answer"])})
		return
	}

	value := c.Bool("value")
	var patchValue any
	if value {
		patchValue = true
	}
	if err := a.writeOptions(c, userID, map[string]any{"show_all_answer": patchValue}); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"value": value})
}
