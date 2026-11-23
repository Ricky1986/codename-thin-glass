package handler

import (
	"strings"
	"testing"
)

func TestCheckJobsNormalizes(t *testing.T) {
	raw := `[
		{"title":"  Dev  ","company":" X ","start_year":"2020","start_month":"5",
		 "end_year":"2022","end_month":"6","still_this_job":false,
		 "desc":[" a ","","b"],"is_deleted":false,"extra":"drop"},
		{"title":"Lead","still_this_job":true,"desc":"one line","is_deleted":1}
	]`

	jobs, alive, err := checkJobs(raw)
	if err != nil {
		t.Fatalf("checkJobs: %v", err)
	}
	if alive != 1 {
		t.Fatalf("alive = %d, want 1", alive)
	}
	if len(jobs) != 2 {
		t.Fatalf("len(jobs) = %d, want 2", len(jobs))
	}

	first := jobs[0]
	if first.Title != "Dev" || first.Company != "X" {
		t.Errorf("title/company = %q/%q", first.Title, first.Company)
	}
	if first.StartYear == nil || *first.StartYear != 2020 || first.StartMonth == nil || *first.StartMonth != 5 {
		t.Errorf("start year/month normalization failed: %+v", first)
	}
	if first.EndYear == nil || *first.EndYear != 2022 || first.EndMonth == nil || *first.EndMonth != 6 {
		t.Errorf("end year/month normalization failed: %+v", first)
	}
	if first.StillThisJob || first.IsDeleted {
		t.Errorf("booleans = still:%v deleted:%v", first.StillThisJob, first.IsDeleted)
	}
	if strings.Join(first.Desc, "|") != "a|b" {
		t.Errorf("desc = %#v", first.Desc)
	}

	second := jobs[1]
	if !second.StillThisJob {
		t.Error("second still_this_job should be true")
	}
	if second.EndYear != nil || second.EndMonth != nil {
		t.Errorf("still_this_job should null end date: %+v", second)
	}
	if !second.IsDeleted {
		t.Error("second is_deleted should be true")
	}
	if strings.Join(second.Desc, "|") != "one line" {
		t.Errorf("desc = %#v", second.Desc)
	}
}

func TestCheckJobsErrors(t *testing.T) {
	cases := []struct {
		name string
		raw  string
		want string
	}{
		{"not json", "nope", "jobs 必须是一个 JSON 数组"},
		{"not array", `{"title":"x"}`, "jobs 必须是一个 JSON 数组"},
		{"item not object", `[1]`, "每条工作经历都得是对象"},
		{"empty title", `[{"company":"x"}]`, "职位名称不能为空"},
	}
	for _, tc := range cases {
		t.Run(tc.name, func(t *testing.T) {
			if _, _, err := checkJobs(tc.raw); err == nil || err.Error() != tc.want {
				t.Fatalf("err = %v, want %q", err, tc.want)
			}
		})
	}
}

func TestCheckEducationAndResidence(t *testing.T) {
	edu, alive, err := checkEducation(`[{"school":"  A  ","major":"M","start_year":"2010","is_deleted":false}]`)
	if err != nil || alive != 1 {
		t.Fatalf("education: alive=%d err=%v", alive, err)
	}
	if edu[0].School != "A" || edu[0].StartYear == nil || *edu[0].StartYear != 2010 {
		t.Errorf("education normalized = %+v", edu[0])
	}

	res, alive, err := checkResidence(`[{"district":"D","city":"C","start_year":2020,"still_living_here":true,"end_year":2024}]`)
	if err != nil || alive != 1 {
		t.Fatalf("residence: alive=%d err=%v", alive, err)
	}
	if res[0].EndYear != nil {
		t.Errorf("still_living_here should null end_year: %+v", res[0])
	}

	if _, _, err := checkResidence(`[{"district":"D"}]`); err == nil || err.Error() != "城市不能为空" {
		t.Errorf("residence empty city err = %v", err)
	}
}

func TestSplitPatch(t *testing.T) {
	patch := strings.Join([]string{
		"diff --git a/a.txt b/a.txt",
		"index 111..222 100644",
		"--- a/a.txt",
		"+++ b/a.txt",
		"@@ -1,2 +1,3 @@",
		"-old",
		"+new",
		"+added",
		" context",
		"diff --git a/img.png b/img.png",
		"index 333..444 100644",
		"Binary files a/img.png and b/img.png differ",
		"",
	}, "\n")

	files := splitPatch(patch)
	if len(files) != 2 {
		t.Fatalf("len(files) = %d, want 2", len(files))
	}
	if files[0]["path"] != "a.txt" || files[0]["additions"] != 2 || files[0]["deletions"] != 1 {
		t.Errorf("text file = %#v", files[0])
	}
	if files[0]["binary"] != false || !strings.Contains(files[0]["patch"].(string), "@@") {
		t.Errorf("text patch = %#v", files[0])
	}
	if files[1]["path"] != "img.png" || files[1]["binary"] != true || files[1]["patch"] != "" {
		t.Errorf("binary file = %#v", files[1])
	}
}

func TestPhpDateValid(t *testing.T) {
	valid := []string{"1995-03-02", "2000-02-29", "2024-12-31", "1995-3-2"}
	for _, s := range valid {
		if !phpDateValid(s) {
			t.Errorf("phpDateValid(%q) = false, want true", s)
		}
	}
	invalid := []string{"1995-02-31", "2023-02-29", "1995-13-01", "1995-00-10", "abc", ""}
	for _, s := range invalid {
		if phpDateValid(s) {
			t.Errorf("phpDateValid(%q) = true, want false", s)
		}
	}
}

func TestEscapeLike(t *testing.T) {
	if got := escapeLike(`a%b_c\d`); got != `a\%b\_c\\d` {
		t.Errorf("escapeLike = %q", got)
	}
	if got := likeArg("x"); got != "%x%" {
		t.Errorf("likeArg = %q", got)
	}
}

func TestClampPage(t *testing.T) {
	cases := []struct{ page, last, want int }{
		{1, 3, 1},
		{5, 3, 3},
		{0, 3, 1},
		{9, 0, 1},
	}
	for _, c := range cases {
		if got := clampPage(c.page, c.last); got != c.want {
			t.Errorf("clampPage(%d,%d) = %d, want %d", c.page, c.last, got, c.want)
		}
	}
}
