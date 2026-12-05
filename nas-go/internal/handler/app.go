// Package handler 实现原 PHP 后端的全部接口。
package handler

import (
	"net/http"
	"os"
	"path"
	"path/filepath"
	"strings"
	"sync"

	"nas-go/internal/config"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

// Handler 是一条接口的处理函数。
type Handler func(*web.Ctx)

// App 持有依赖和路由表。
type App struct {
	Store *store.Store
	Cfg   *config.Config
	mux   *http.ServeMux

	// 评论表懒创建：首次读写评论时建表，之后直接复用
	commentMu    sync.Mutex
	commentReady bool
}

// New 组装路由。
func New(st *store.Store, cfg *config.Config) *App {
	a := &App{Store: st, Cfg: cfg, mux: http.NewServeMux()}
	a.routes()
	return a
}

// ServeHTTP 实现 http.Handler。
func (a *App) ServeHTTP(w http.ResponseWriter, r *http.Request) {
	a.mux.ServeHTTP(w, r)
}

func (a *App) route(p string, methods []string, fn Handler) {
	a.mux.HandleFunc(p, func(w http.ResponseWriter, r *http.Request) {
		c := web.NewCtx(w, r, a.Store)
		allowed := false
		for _, m := range methods {
			if r.Method == m || (m == http.MethodGet && r.Method == http.MethodHead) {
				allowed = true
				break
			}
		}
		if !allowed {
			c.Fail(405, "该接口仅支持 "+strings.Join(methods, " / "))
			return
		}
		fn(c)
	})
}

func (a *App) GET(p string, fn Handler)  { a.route(p, []string{http.MethodGet}, fn) }
func (a *App) POST(p string, fn Handler) { a.route(p, []string{http.MethodPost}, fn) }
func (a *App) GETPOST(p string, fn Handler) {
	a.route(p, []string{http.MethodGet, http.MethodPost}, fn)
}
func (a *App) ANY(p string, fn Handler) {
	a.route(p, []string{http.MethodGet, http.MethodPost, http.MethodPut, http.MethodDelete}, fn)
}

func (a *App) routes() {
	// 基础
	a.GET("/think", a.think)
	a.GET("/hello/{name}", a.hello)
	a.GET("/login", a.loginRedirect)
	a.GET("/site/domain", a.siteDomain)
	a.GET("/site/demoMode", a.siteDemoMode)

	// 登录
	a.POST("/login/doLogin", a.doLogin)
	a.POST("/login/verifyCode", a.verifyCode)
	a.POST("/login/demoLogin", a.demoLogin)
	a.POST("/admin/login/login", a.adminLogin)

	// 桌面
	a.GET("/desktop/loadGrid", a.loadGrid)
	a.POST("/desktop/saveGrid", a.saveGrid)
	a.GET("/desktop/loadSites", a.loadSites)
	a.POST("/desktop/saveSites", a.saveSites)
	a.GET("/desktop/loadInstanceName", a.loadInstanceName)
	a.GET("/desktop/loadIcons", a.loadIcons)
	a.POST("/desktop/saveIcons", a.saveIcons)
	a.GET("/desktop/loadWallpaper", a.loadWallpaper)
	a.POST("/desktop/saveWallpaper", a.saveWallpaper)

	// 设置
	a.GET("/manage/load", a.manageLoad)
	a.POST("/manage/save", a.manageSave)
	a.GET("/account/load", a.accountLoad)
	a.POST("/account/save", a.accountSave)
	a.GET("/env/load", a.envLoad)
	a.GET("/database/load", a.databaseLoad)
	a.GET("/log/load", a.logLoad)

	// 安装页在正常模式下也要能打开：status 告诉它已经装好了，
	// test / run 直接拒绝，免得装完之后还能继续建表、改 .env。
	a.GET("/install/status", a.installStatus)
	a.POST("/install/test", a.installFinished)
	a.POST("/install/run", a.installFinished)
	a.GET("/mount/load", a.mountLoad)
	a.POST("/mount/save", a.mountSave)

	// 用户
	a.GET("/users/members", a.usersMembers)
	a.GET("/users/count", a.usersCount)
	a.GET("/users/info", a.usersInfo)
	a.GET("/users/chat", a.usersChat)

	// 最近应用
	a.GETPOST("/index/recent", a.recent)

	// 实例
	a.GET("/instance/add", a.instanceAdd)

	// 文件 / 音乐 / 搜索
	a.GET("/file/list", a.fileList)
	a.GET("/file/publicCount", a.filePublicCount)
	a.GET("/file/publicSize", a.filePublicSize)
	a.GET("/file/refreshTotal", a.fileRefreshTotal)
	a.GET("/music/list", a.musicList)
	a.GET("/music/hot", a.musicHot)
	a.GET("/music/latest", a.musicLatest)
	a.GET("/music/detail", a.musicDetail)
	a.GET("/music/likes", a.musicLikes)
	a.GET("/music/recent", a.musicRecent)
	a.GET("/music/rank", a.musicRank)
	a.POST("/music/like", a.musicLike)
	a.POST("/music/visit", a.musicVisit)
	a.GET("/search/index", a.searchIndex)
	a.GET("/search/counts", a.searchCounts)
	a.GET("/song/search", a.searchIndex)
	a.GET("/song/search/index", a.searchIndex)

	// 视频
	a.GET("/videos/list", a.videosList)
	a.GET("/videos/likes", a.videosLikes)
	a.GET("/videos/liked", a.videosLiked)
	a.POST("/videos/like", a.videosLike)
	a.GETPOST("/videos/autonext", a.videosAutonext)
	a.GET("/videos/comments", a.videosComments)
	a.POST("/videos/comment", a.videosCommentCreate)

	// 笔记
	a.GET("/note/list", a.noteList)
	a.POST("/note/save", a.noteSave)
	a.GET("/note/history", a.noteHistory)
	a.POST("/note/op", a.noteOp)

	// 个人主页
	a.GET("/profile/jobs", a.profileJobs)
	a.GET("/profile/education", a.profileEducation)
	a.GET("/profile/residence", a.profileResidence)
	a.GET("/profile/info", a.profileInfo)
	a.POST("/profile/saveSnapshot", a.profileSaveSnapshot)
	a.POST("/profile/saveJobs", a.profileSaveJobs)
	a.POST("/profile/saveEducation", a.profileSaveEducation)
	a.POST("/profile/saveResidence", a.profileSaveResidence)
	a.GETPOST("/profile/scopes", a.profileScopes)
	a.GETPOST("/profile/basic", a.profileBasic)
	a.GETPOST("/profile/account", a.profileAccount)
	a.POST("/profile/sendEmailCode", a.profileSendEmailCode)
	a.POST("/profile/bindEmail", a.profileBindEmail)

	// 题库
	a.GET("/tiku/list", a.tikuList)
	a.GET("/tiku/modules", a.tikuModules)
	a.GET("/tiku/tags", a.tikuTags)
	a.POST("/tiku/save", a.tikuSave)
	a.POST("/tiku/update", a.tikuUpdate)
	a.POST("/tiku/tag", a.tikuTag)
	a.POST("/tiku/saveModule", a.tikuSaveModule)
	a.POST("/tiku/updateModule", a.tikuUpdateModule)
	a.POST("/tiku/deleteModule", a.tikuDeleteModule)
	a.POST("/tiku/moduleOrder", a.tikuModuleOrder)
	a.GETPOST("/tiku/filter", a.tikuFilter)
	a.GETPOST("/tiku/showall", a.tikuShowall)

	// wiki
	a.GET("/wiki/list", a.wikiList)
	a.GET("/wiki/getDetail", a.wikiGetDetail)
	a.GET("/wiki/visits", a.wikiVisits)
	a.POST("/wiki/save2", a.wikiSave2)
	a.POST("/wiki/delete", a.wikiDelete)

	// 工作台
	a.GET("/workspace/refresh", a.workspaceRefresh)
	a.GET("/workspace/dirs", a.workspaceDirs)
	a.POST("/workspace/add", a.workspaceAdd)
	a.POST("/workspace/remove", a.workspaceRemove)
	a.GET("/workspace/repo", a.workspaceRepo)
	a.GET("/workspace/day", a.workspaceDay)
	a.GET("/workspace/commit", a.workspaceCommit)

	// public/ 下的静态文件（头像、公开盘等）
	a.mux.HandleFunc("/", a.static)
}

// static 服务 public 目录。目录本身不给列，找不到就 404。
func (a *App) static(w http.ResponseWriter, r *http.Request) {
	if r.Method != http.MethodGet && r.Method != http.MethodHead {
		web.NewCtx(w, r, a.Store).Fail(405, "该接口仅支持 GET")
		return
	}

	clean := path.Clean("/" + r.URL.Path)
	fp := filepath.Join(a.Cfg.PublicDir, filepath.FromSlash(clean))

	// 最后再确认一次没跑出 public（Windows 盘符之类的边角情况）
	rel, err := filepath.Rel(a.Cfg.PublicDir, fp)
	if err != nil || rel == ".." || strings.HasPrefix(rel, ".."+string(os.PathSeparator)) {
		http.NotFound(w, r)
		return
	}

	st, err := os.Stat(fp)
	if err != nil || st.IsDir() {
		http.NotFound(w, r)
		return
	}
	http.ServeFile(w, r, fp)
}

func (a *App) installStatus(c *web.Ctx) {
	c.W.Header().Set("Cache-Control", "no-store")
	c.OK(map[string]any{
		"installed":     true,
		"db_configured": a.Cfg.DBConfigured(),
		"env_file":      a.Cfg.EnvFile,
	})
}

func (a *App) installFinished(c *web.Ctx) {
	c.Fail(409, "系统已经完成安装")
}

func (a *App) think(c *web.Ctx) {
	c.W.Header().Set("Content-Type", "text/html; charset=utf-8")
	_, _ = c.W.Write([]byte("hello,ThinkPHP6!"))
}

func (a *App) hello(c *web.Ctx) {
	name := c.R.PathValue("name")
	c.W.Header().Set("Content-Type", "text/html; charset=utf-8")
	_, _ = c.W.Write([]byte("hello," + name))
}

func (a *App) loginRedirect(c *web.Ctx) {
	http.Redirect(c.W, c.R, "/login.html", http.StatusFound)
}
