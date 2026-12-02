package handler

import (
	"crypto/subtle"
	"fmt"
	"io"
	"mime/multipart"
	"net/mail"
	"os"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"time"
	"unicode/utf8"

	"nas-go/internal/service"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

// ===== 三段经历的存储位置 =====

type fieldSpec struct {
	Table  string
	Column string
	Key    string
}

func profileField(name string) fieldSpec {
	switch name {
	case "jobs", "education", "residence":
		return fieldSpec{Table: "vb_user", Column: "profile_" + name, Key: "id"}
	default:
		return fieldSpec{Table: "vb_user_app_option", Column: name, Key: "user_id"}
	}
}

func (a *App) profileJobs(c *web.Ctx)      { a.profileLoadList(c, "jobs") }
func (a *App) profileEducation(c *web.Ctx) { a.profileLoadList(c, "education") }
func (a *App) profileResidence(c *web.Ctx) { a.profileLoadList(c, "residence") }

func (a *App) profileLoadList(c *web.Ctx, name string) {
	userID, ok := c.ReadUserID()
	if !ok {
		return
	}
	spec := profileField(name)
	raw, err := a.Store.Value(c.R.Context(),
		"SELECT `"+spec.Column+"` FROM `"+spec.Table+"` WHERE `"+spec.Key+"`=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(decodeAnythingList(raw))
}

func decodeAnythingList(raw any) []any {
	s := store.ToString(raw)
	if strings.TrimSpace(s) == "" {
		return []any{}
	}
	var out []any
	if err := jsonUnmarshal(s, &out); err != nil || out == nil {
		return []any{}
	}
	return out
}

func (a *App) profileInfo(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	row, err := a.infoRow(c, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(row)
}

func (a *App) infoRow(c *web.Ctx, userID int) (map[string]any, error) {
	row, err := a.Store.QueryOne(c.R.Context(), "SELECT * FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil {
		return nil, err
	}
	if row == nil {
		return map[string]any{}, nil
	}
	delete(row, "id")
	return row, nil
}

func (a *App) profileSaveSnapshot(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	row, err := a.infoRow(c, userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	jsonText := compactJSON(row)
	if jsonText == "" {
		c.Fail(500, "快照序列化失败")
		return
	}
	id, err := a.Store.InsertRow(c.R.Context(), "vb_user_snapshot", map[string]any{
		"user_id":     userID,
		"snapshot":    jsonText,
		"create_time": nowUnix(),
	})
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"id": id})
}

func (a *App) profileSaveJobs(c *web.Ctx)      { a.profileSaveList(c, "jobs", "工作经历") }
func (a *App) profileSaveEducation(c *web.Ctx) { a.profileSaveList(c, "education", "教育经历") }
func (a *App) profileSaveResidence(c *web.Ctx) { a.profileSaveList(c, "residence", "居住历史") }

func (a *App) profileSaveList(c *web.Ctx, name, label string) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	raw, _ := c.Raw(name)

	var (
		value any
		alive int
		err   error
	)
	switch name {
	case "jobs":
		var items []jobEntry
		items, alive, err = checkJobs(raw)
		value = items
	case "education":
		var items []educationEntry
		items, alive, err = checkEducation(raw)
		value = items
	case "residence":
		var items []residenceEntry
		items, alive, err = checkResidence(raw)
		value = items
	}
	if err != nil {
		c.Fail(400, err.Error())
		return
	}

	jsonText := compactJSON(value)
	if jsonText == "" {
		c.Fail(500, label+"序列化失败")
		return
	}
	if err := a.saveProfileField(c, name, jsonText, userID); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"count": alive})
}

func (a *App) saveProfileField(c *web.Ctx, name, jsonText string, userID int) error {
	spec := profileField(name)
	exists, err := a.Store.QueryOne(c.R.Context(),
		"SELECT 1 AS ok FROM `"+spec.Table+"` WHERE `"+spec.Key+"`=? LIMIT 1", userID)
	if err != nil {
		return err
	}
	if exists != nil {
		_, err = a.Store.Exec(c.R.Context(),
			"UPDATE `"+spec.Table+"` SET `"+spec.Column+"`=? WHERE `"+spec.Key+"`=?", jsonText, userID)
		return err
	}
	_, err = a.Store.InsertRow(c.R.Context(), spec.Table, map[string]any{
		spec.Key:    userID,
		spec.Column: jsonText,
	})
	return err
}

type jobEntry struct {
	Title        string   `json:"title"`
	Company      string   `json:"company"`
	StartYear    *int     `json:"start_year"`
	StartMonth   *int     `json:"start_month"`
	EndYear      *int     `json:"end_year"`
	EndMonth     *int     `json:"end_month"`
	StillThisJob bool     `json:"still_this_job"`
	Desc         []string `json:"desc"`
	IsDeleted    bool     `json:"is_deleted"`
}

type educationEntry struct {
	School    string `json:"school"`
	Major     string `json:"major"`
	Degree    string `json:"degree"`
	StartYear *int   `json:"start_year"`
	EndYear   *int   `json:"end_year"`
	IsDeleted bool   `json:"is_deleted"`
}

type residenceEntry struct {
	District        string `json:"district"`
	City            string `json:"city"`
	StartYear       *int   `json:"start_year"`
	EndYear         *int   `json:"end_year"`
	StillLivingHere bool   `json:"still_living_here"`
	IsDeleted       bool   `json:"is_deleted"`
}

func checkJobs(raw any) ([]jobEntry, int, error) {
	list, ok := decodeList(raw)
	if !ok {
		return nil, 0, errorf("jobs 必须是一个 JSON 数组")
	}
	jobs := make([]jobEntry, 0, len(list))
	alive := 0
	for _, item := range list {
		m, ok := item.(map[string]any)
		if !ok {
			return nil, 0, errorf("每条工作经历都得是对象")
		}
		title := trim(entryString(m["title"]))
		if title == "" {
			return nil, 0, errorf("职位名称不能为空")
		}

		var desc []string
		switch v := m["desc"].(type) {
		case []any:
			for _, line := range v {
				if s := trim(entryString(line)); s != "" {
					desc = append(desc, s)
				}
			}
		case string:
			if s := trim(v); s != "" {
				desc = []string{s}
			}
		}
		if desc == nil {
			desc = []string{}
		}

		startYear := intOrNil(m["start_year"])
		still := phpBool(m["still_this_job"])
		var endYear any
		if !still {
			endYear = intOrNil(m["end_year"])
		}

		var startMonth, endMonth any
		if startYear != nil {
			startMonth = intOrNil(m["start_month"])
		}
		if endYear != nil {
			endMonth = intOrNil(m["end_month"])
		}

		deleted := phpBool(m["is_deleted"])
		if !deleted {
			alive++
		}
		jobs = append(jobs, jobEntry{
			Title:        title,
			Company:      trim(entryString(m["company"])),
			StartYear:    toIntPtr(startYear),
			StartMonth:   toIntPtr(startMonth),
			EndYear:      toIntPtr(endYear),
			EndMonth:     toIntPtr(endMonth),
			StillThisJob: still,
			Desc:         desc,
			IsDeleted:    deleted,
		})
	}
	return jobs, alive, nil
}

func checkEducation(raw any) ([]educationEntry, int, error) {
	list, ok := decodeList(raw)
	if !ok {
		return nil, 0, errorf("education 必须是一个 JSON 数组")
	}
	items := make([]educationEntry, 0, len(list))
	alive := 0
	for _, item := range list {
		m, ok := item.(map[string]any)
		if !ok {
			return nil, 0, errorf("每条教育经历都得是对象")
		}
		school := trim(entryString(m["school"]))
		if school == "" {
			return nil, 0, errorf("学校名称不能为空")
		}
		deleted := phpBool(m["is_deleted"])
		if !deleted {
			alive++
		}
		items = append(items, educationEntry{
			School:    school,
			Major:     trim(entryString(m["major"])),
			Degree:    trim(entryString(m["degree"])),
			StartYear: toIntPtr(intOrNil(m["start_year"])),
			EndYear:   toIntPtr(intOrNil(m["end_year"])),
			IsDeleted: deleted,
		})
	}
	return items, alive, nil
}

func checkResidence(raw any) ([]residenceEntry, int, error) {
	list, ok := decodeList(raw)
	if !ok {
		return nil, 0, errorf("residence 必须是一个 JSON 数组")
	}
	items := make([]residenceEntry, 0, len(list))
	alive := 0
	for _, item := range list {
		m, ok := item.(map[string]any)
		if !ok {
			return nil, 0, errorf("每条居住历史都得是对象")
		}
		city := trim(entryString(m["city"]))
		if city == "" {
			return nil, 0, errorf("城市不能为空")
		}
		still := phpBool(m["still_living_here"])
		var endYear any
		if !still {
			endYear = intOrNil(m["end_year"])
		}
		deleted := phpBool(m["is_deleted"])
		if !deleted {
			alive++
		}
		items = append(items, residenceEntry{
			District:        trim(entryString(m["district"])),
			City:            city,
			StartYear:       toIntPtr(intOrNil(m["start_year"])),
			EndYear:         toIntPtr(endYear),
			StillLivingHere: still,
			IsDeleted:       deleted,
		})
	}
	return items, alive, nil
}

func entryString(v any) string { return store.ToString(v) }

func toIntPtr(v any) *int {
	if v == nil {
		return nil
	}
	n := int(store.ToInt64(v))
	return &n
}

// ===== 公开范围 =====

var scopeDefaults = []struct {
	Key   string
	Value string
}{
	{"liked", "instance"},
	{"audio", "instance"},
	{"jobs", "instance"},
	{"education", "instance"},
	{"residence", "instance"},
}

var scopeValues = map[string]struct{}{"instance": {}, "private": {}}

func (a *App) profileScopes(c *web.Ctx) {
	if !c.Post() {
		userID, ok := c.ReadUserID()
		if !ok {
			return
		}
		spec := profileField("profile_scopes")
		raw, err := a.Store.Value(c.R.Context(),
			"SELECT `"+spec.Column+"` FROM `"+spec.Table+"` WHERE `"+spec.Key+"`=? LIMIT 1", userID)
		if err != nil {
			c.ServerError(err)
			return
		}
		c.OK(map[string]any{"scopes": fillScopes(decodeObject(store.ToString(raw)))})
		return
	}

	userID, ok := c.Auth()
	if !ok {
		return
	}
	scopes := make(map[string]any, len(scopeDefaults))
	for _, def := range scopeDefaults {
		value := c.StrDefault(def.Key, def.Value)
		if _, valid := scopeValues[value]; !valid {
			c.Fail(400, "公开范围只能是 instance 或 private")
			return
		}
		scopes[def.Key] = value
	}
	jsonText := compactJSON(scopes)
	if jsonText == "" {
		c.Fail(500, "公开范围序列化失败")
		return
	}
	if err := a.saveProfileField(c, "profile_scopes", jsonText, userID); err != nil {
		c.ServerError(err)
		return
	}
	c.OK(map[string]any{"scopes": scopes})
}

func fillScopes(saved map[string]any) map[string]any {
	out := make(map[string]any, len(scopeDefaults))
	for _, def := range scopeDefaults {
		value, _ := saved[def.Key].(string)
		if _, valid := scopeValues[value]; !valid {
			value = def.Value
		}
		out[def.Key] = value
	}
	return out
}

// ===== 基本资料 =====

var avatarExts = map[string]struct{}{"jpg": {}, "png": {}, "gif": {}, "webp": {}}

const avatarMaxBytes = 2 * 1024 * 1024

func (a *App) profileBasic(c *web.Ctx) {
	if c.Post() {
		a.profileSaveBasic(c)
		return
	}

	userID, ok := c.ReadUserID()
	if !ok {
		return
	}
	user, err := a.Store.QueryOne(c.R.Context(),
		"SELECT display_name, sign, sex, birthday, avatar, age_is_public FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		c.Fail(404, "用户不存在")
		return
	}
	c.OK(basicOf(user))
}

func (a *App) profileSaveBasic(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}

	name := trim(c.Str("display_name"))
	if name == "" {
		c.Fail(400, "名字不能为空")
		return
	}

	sex := c.Int("sex", 0)
	if sex != 0 && sex != 1 && sex != 2 {
		c.Fail(400, "性别只能是 0（未填）/ 1（男）/ 2（女）")
		return
	}

	birthday := trim(c.Str("birthday"))
	if birthday != "" && !phpDateValid(birthday) {
		c.Fail(400, "生日要写成 1995-03-02 这样的日期")
		return
	}

	row := map[string]any{
		"display_name":  name,
		"sign":          trim(c.Str("sign")),
		"sex":           sex,
		"birthday":      nil,
		"age_is_public": 0,
	}
	if birthday != "" {
		row["birthday"] = birthday
	}
	if v, exists := c.Raw("age_is_public"); exists {
		if s, isStr := v.(string); isStr && s == "1" {
			row["age_is_public"] = 1
		}
	}

	if c.ParseErr() != nil {
		c.Fail(400, "头像上传失败，图片别超过 2MB")
		return
	}
	if file := c.File("avatar"); file != nil {
		avatar, err := a.saveAvatar(c, file, userID)
		if err != nil {
			var bad *badRequestError
			if asBadRequest(err, &bad) {
				c.Fail(400, bad.msg)
			} else {
				c.ServerErrorMsg(err, "头像保存失败")
			}
			return
		}
		row["avatar"] = avatar
	}

	if _, err := a.Store.UpdateRow(c.R.Context(), "vb_user", row, "id=?", userID); err != nil {
		c.ServerError(err)
		return
	}

	user, err := a.Store.QueryOne(c.R.Context(),
		"SELECT display_name, sign, sex, birthday, avatar, age_is_public FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	c.OK(basicOf(user))
}

func basicOf(user map[string]any) map[string]any {
	birthday := rowString(user, "birthday")
	if len(birthday) > 10 {
		birthday = birthday[:10]
	}
	return map[string]any{
		"display_name":  rowString(user, "display_name"),
		"sign":          rowString(user, "sign"),
		"sex":           int(store.ToInt64(user["sex"])),
		"birthday":      birthday,
		"age_is_public": int(store.ToInt64(user["age_is_public"])),
		"avatar":        rowString(user, "avatar"),
	}
}

func phpDateValid(s string) bool {
	parts := strings.Split(s, "-")
	if len(parts) != 3 {
		return false
	}
	y := int(store.ToInt64(parts[0]))
	m := int(store.ToInt64(parts[1]))
	d := int(store.ToInt64(parts[2]))
	return phpCheckdate(m, d, y)
}

func phpCheckdate(month, day, year int) bool {
	if month < 1 || month > 12 || day < 1 || year < 1 || year > 32767 {
		return false
	}
	days := []int{31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31}
	if month == 2 && (year%4 == 0 && (year%100 != 0 || year%400 == 0)) {
		return day <= 29
	}
	return day <= days[month-1]
}

type badRequestError struct{ msg string }

func (e *badRequestError) Error() string { return e.msg }

func asBadRequest(err error, target **badRequestError) bool {
	if e, ok := err.(*badRequestError); ok {
		*target = e
		return true
	}
	return false
}

func (a *App) saveAvatar(c *web.Ctx, file *multipart.FileHeader, userID int) (string, error) {
	ext := strings.ToLower(strings.TrimPrefix(filepath.Ext(file.Filename), "."))
	if ext == "jpeg" {
		ext = "jpg"
	}
	if _, ok := avatarExts[ext]; !ok {
		return "", &badRequestError{msg: "头像只能是 jpg / png / gif / webp 图片"}
	}
	if file.Size > avatarMaxBytes {
		return "", &badRequestError{msg: fmt.Sprintf("头像不能超过 %dMB", avatarMaxBytes/1024/1024)}
	}

	src, err := file.Open()
	if err != nil {
		return "", err
	}
	defer src.Close()

	data, err := io.ReadAll(io.LimitReader(src, avatarMaxBytes+1))
	if err != nil {
		return "", err
	}
	if len(data) > avatarMaxBytes {
		return "", &badRequestError{msg: fmt.Sprintf("头像不能超过 %dMB", avatarMaxBytes/1024/1024)}
	}
	if !isImageData(data) {
		return "", &badRequestError{msg: "这个文件不是图片"}
	}

	dir := filepath.Join(a.Cfg.PublicDir, "avatar")
	if err := os.MkdirAll(dir, 0o755); err != nil {
		return "", err
	}
	name := fmt.Sprintf("%d.%s", userID, ext)
	target := filepath.Join(dir, name)
	tmp := target + ".tmp"
	if err := os.WriteFile(tmp, data, 0o644); err != nil {
		return "", err
	}
	if err := os.Rename(tmp, target); err != nil {
		// Windows 上 Rename 不覆盖已存在的文件；PHP 的 move 是同名直接覆盖
		if rmErr := os.Remove(target); rmErr == nil {
			err = os.Rename(tmp, target)
		}
		if err != nil {
			_ = os.Remove(tmp)
			return "", err
		}
	}
	return name, nil
}

// isImageData 按文件头判断是不是白名单里的图片，扩展名是客户端说了算的。
func isImageData(data []byte) bool {
	if len(data) >= 3 && data[0] == 0xFF && data[1] == 0xD8 && data[2] == 0xFF {
		return true
	}
	if len(data) >= 8 && string(data[:8]) == "\x89PNG\r\n\x1a\n" {
		return true
	}
	if len(data) >= 6 && (string(data[:6]) == "GIF87a" || string(data[:6]) == "GIF89a") {
		return true
	}
	if len(data) >= 12 && string(data[:4]) == "RIFF" && string(data[8:12]) == "WEBP" {
		return true
	}
	return false
}

// ===== 账号 =====

const usernameMaxLen = 63

var usernameRe = regexp.MustCompile(`^[A-Za-z0-9-]*$`)
var digitsRe = regexp.MustCompile(`^[0-9]+$`)

func (a *App) profileAccount(c *web.Ctx) {
	if c.Post() {
		a.profileSaveAccount(c)
		return
	}

	current, ok := c.Auth()
	if !ok {
		return
	}
	userID := current
	if uid := c.Int("user_id", 0); uid > 0 {
		userID = uid
	}

	user, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id, username, mobile, email FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if user == nil {
		c.Fail(404, "用户不存在")
		return
	}

	days := a.usernameCooldownDays(c)
	unlockAt := a.usernameChangeUnlockAt(c, userID, days)
	unlockText := ""
	if unlockAt > 0 {
		unlockText = a.Store.FormatDateCN(unlockAt)
	}
	email := ""
	if userID == current {
		email = rowString(user, "email")
	}

	c.OK(map[string]any{
		"id":                     int(store.ToInt64(user["id"])),
		"username":               rowString(user, "username"),
		"mobile":                 rowString(user, "mobile"),
		"email":                  email,
		"username_cooldown_days": days,
		"username_unlock_at":     unlockText,
	})
}

func (a *App) profileSaveAccount(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()

	username := trim(c.Str("username"))
	if runeLen(username) > usernameMaxLen {
		c.Fail(400, fmt.Sprintf("用户名不能超过 %d 个字符", usernameMaxLen))
		return
	}
	if msg := usernameError(username); msg != "" {
		c.Fail(400, msg)
		return
	}

	current := a.currentUsername(c, userID)
	if username != current {
		days := a.usernameCooldownDays(c)
		if unlock := a.usernameChangeUnlockAt(c, userID, days); unlock > 0 {
			c.Fail(400, fmt.Sprintf("用户名 %d 天内只能改 1 次，%s后可修改", days, a.Store.FormatDateCN(unlock)))
			return
		}
	}

	if username != "" && a.usernameTakenByOther(c, userID, username) {
		c.Fail(400, "用户名被占用")
		return
	}

	// 空用户名写 NULL：uk_username 是唯一索引，多个没设用户名的账号
	// 都写空串会互相撞库。
	var usernameValue any
	if username != "" {
		usernameValue = username
	}
	if _, err := a.Store.Exec(ctx, "UPDATE vb_user SET username=? WHERE id=?", usernameValue, userID); err != nil {
		c.ServerError(err)
		return
	}
	if username != "" {
		if err := a.recordUsername(c, userID, username); err != nil {
			c.ServerError(err)
			return
		}
	}

	days := a.usernameCooldownDays(c)
	unlockAt := a.usernameChangeUnlockAt(c, userID, days)
	unlockText := ""
	if unlockAt > 0 {
		unlockText = a.Store.FormatDateCN(unlockAt)
	}
	c.OK(map[string]any{
		"id":                     userID,
		"username":               username,
		"username_cooldown_days": days,
		"username_unlock_at":     unlockText,
	})
}

func (a *App) currentUsername(c *web.Ctx, userID int) string {
	v, err := a.Store.Value(c.R.Context(), "SELECT username FROM vb_user WHERE id=? LIMIT 1", userID)
	if err != nil || v == nil {
		return ""
	}
	return store.ToString(v)
}

func (a *App) usernameCooldownDays(c *web.Ctx) int {
	raw, err := a.Store.OptionValue(c.R.Context(), "USERNAME_CHANGE_COOLDOWN_DAYS")
	if err != nil {
		return 0
	}
	return int(store.ToInt64(raw))
}

func (a *App) usernameChangeUnlockAt(c *web.Ctx, userID, days int) int64 {
	last, err := a.Store.IntValue(c.R.Context(),
		"SELECT COALESCE(MAX(change_time),0) FROM vb_user_username_record WHERE user_id=?", userID)
	if err != nil || last == 0 {
		return 0
	}
	unlock := last + int64(days)*86400
	if unlock > time.Now().Unix() {
		return unlock
	}
	return 0
}

func (a *App) usernameTakenByOther(c *web.Ctx, userID int, username string) bool {
	ctx := c.R.Context()
	row, err := a.Store.QueryOne(ctx,
		"SELECT id FROM vb_user WHERE username=? AND id<>? LIMIT 1", username, userID)
	if err == nil && row != nil {
		return true
	}
	rec, err := a.Store.QueryOne(ctx,
		"SELECT user_id FROM vb_user_username_record WHERE username=? LIMIT 1", username)
	return err == nil && rec != nil && int(store.ToInt64(rec["user_id"])) != userID
}

func (a *App) recordUsername(c *web.Ctx, userID int, username string) error {
	ctx := c.R.Context()
	now := nowUnix()
	exists, err := a.Store.QueryOne(ctx,
		"SELECT id FROM vb_user_username_record WHERE username=? LIMIT 1", username)
	if err != nil {
		return err
	}
	if exists != nil {
		_, err = a.Store.Exec(ctx,
			"UPDATE vb_user_username_record SET change_time=? WHERE username=?", now, username)
		return err
	}
	_, err = a.Store.InsertRow(ctx, "vb_user_username_record", map[string]any{
		"username":    username,
		"user_id":     userID,
		"create_time": now,
		"change_time": now,
	})
	return err
}

func usernameError(username string) string {
	if username == "" {
		return ""
	}
	if !usernameRe.MatchString(username) {
		return "用户名只能用字母、数字和连字符 -"
	}
	if digitsRe.MatchString(username) {
		return "用户名不能是纯数字"
	}
	if strings.HasPrefix(username, "-") || strings.HasSuffix(username, "-") {
		return "用户名不能以连字符开头或结尾"
	}
	return ""
}

// ===== 安全邮箱 =====

const (
	emailCodeTTL      = 300
	emailCodeCooldown = 60
)

func (a *App) profileSendEmailCode(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()
	email := normalizeEmail(c.Str("email"))
	if msg := emailError(email); msg != "" {
		c.Fail(400, msg)
		return
	}
	if !service.MailerConfigured(a.Cfg) {
		c.Fail(500, "邮件服务未配置，请联系管理员")
		return
	}
	if a.emailTakenByOther(c, userID, email) {
		c.Fail(400, "这个邮箱已经绑在别的账号上了")
		return
	}

	row, err := a.Store.QueryOne(ctx,
		"SELECT id, create_time FROM vb_user_email_code WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if row != nil {
		wait := store.ToInt64(row["create_time"]) + emailCodeCooldown - time.Now().Unix()
		if wait > 0 {
			c.Fail(400, fmt.Sprintf("验证码刚发过，%d 秒后再试", wait))
			return
		}
	}

	code := randomDigits(6, 999999)
	now := time.Now().Unix()
	if row != nil {
		_, err = a.Store.Exec(ctx,
			"UPDATE vb_user_email_code SET email=?, code=?, create_time=? WHERE id=?",
			email, code, now, store.ToInt64(row["id"]))
	} else {
		_, err = a.Store.InsertRow(ctx, "vb_user_email_code", map[string]any{
			"user_id": userID, "email": email, "code": code, "create_time": now,
		})
	}
	if err != nil {
		c.ServerError(err)
		return
	}

	body := "你的验证码是 " + code + "，" + strconv.Itoa(emailCodeTTL/60) + " 分钟内有效。" +
		"\n\n如果这不是你本人操作的，忽略这封信就行。"
	if err := service.SendMail(ctx, a.Cfg, a.Store, email, "绑定安全邮箱", body); err != nil {
		fmt.Printf("email code send failed: %v\n", err)
		_, _ = a.Store.Exec(ctx, "DELETE FROM vb_user_email_code WHERE user_id=?", userID)
		c.Fail(500, "验证码发送失败，请稍后再试")
		return
	}

	c.JSON(200, "验证码已发送", map[string]any{"cooldown": emailCodeCooldown})
}

func (a *App) profileBindEmail(c *web.Ctx) {
	userID, ok := c.Auth()
	if !ok {
		return
	}
	ctx := c.R.Context()
	email := normalizeEmail(c.Str("email"))
	code := trim(c.Str("code"))

	if msg := emailError(email); msg != "" {
		c.Fail(400, msg)
		return
	}
	if !regexp.MustCompile(`^\d{6}$`).MatchString(code) {
		c.Fail(400, "验证码要写 6 位数字")
		return
	}

	row, err := a.Store.QueryOne(ctx,
		"SELECT email, code, create_time FROM vb_user_email_code WHERE user_id=? LIMIT 1", userID)
	if err != nil {
		c.ServerError(err)
		return
	}
	if row == nil {
		c.Fail(400, "请先获取验证码")
		return
	}
	if store.ToInt64(row["create_time"])+emailCodeTTL < time.Now().Unix() {
		_, _ = a.Store.Exec(ctx, "DELETE FROM vb_user_email_code WHERE user_id=?", userID)
		c.Fail(400, "验证码已过期，请重新获取")
		return
	}
	if rowString(row, "email") != email || subtle.ConstantTimeCompare([]byte(rowString(row, "code")), []byte(code)) != 1 {
		c.Fail(400, "验证码错误")
		return
	}
	if a.emailTakenByOther(c, userID, email) {
		c.Fail(400, "这个邮箱已经绑在别的账号上了")
		return
	}

	if _, err := a.Store.Exec(ctx, "UPDATE vb_user SET email=? WHERE id=?", email, userID); err != nil {
		c.ServerError(err)
		return
	}
	_, _ = a.Store.Exec(ctx, "DELETE FROM vb_user_email_code WHERE user_id=?", userID)
	a.Store.SystemLog(ctx, userID, "安全邮箱", email)
	c.OK(map[string]any{"email": email})
}

func normalizeEmail(email string) string { return strings.ToLower(trim(email)) }

func emailError(email string) string {
	if email == "" {
		return "邮箱不能为空"
	}
	if runeLen(email) > 255 {
		return "邮箱太长了"
	}
	if !utf8.ValidString(email) || strings.ContainsAny(email, " \t\r\n") {
		return "邮箱格式不对"
	}
	// PHP 的 FILTER_VALIDATE_EMAIL 要求域名里有点：a@b 不行，a@b.c 才行
	at := strings.LastIndex(email, "@")
	if at <= 0 || at == len(email)-1 {
		return "邮箱格式不对"
	}
	domain := email[at+1:]
	if !strings.Contains(domain, ".") || strings.HasPrefix(domain, ".") ||
		strings.HasSuffix(domain, ".") || strings.Contains(domain, "..") {
		return "邮箱格式不对"
	}
	addr, err := mail.ParseAddress(email)
	if err != nil || addr.Address != email {
		return "邮箱格式不对"
	}
	return ""
}

func (a *App) emailTakenByOther(c *web.Ctx, userID int, email string) bool {
	row, err := a.Store.QueryOne(c.R.Context(),
		"SELECT id FROM vb_user WHERE email=? AND id<>? LIMIT 1", email, userID)
	return err == nil && row != nil
}
