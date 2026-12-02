# nas-go

`nas-php` 的 Go 重写版。单进程同时提供 API 和 `public/` 静态文件，接口路径、
请求参数、返回结构和中文提示都尽量与 PHP 版保持一致，前端（`nas-web`、`note-vue`、
`search-vue`、`user-vue`、uni-app）不需要改任何一行。

- Go 1.23+
- 依赖只有 `go-sql-driver/mysql` 和 Windows 磁盘容量用的 `golang.org/x/sys`
- 数据库、SMTP、短信的配置键沿用原 PHP 后端，迁移过来的 `.env` 可直接用

## 目录

```
nas-go/
├── main.go                    启动、监听、优雅退出
├── internal/
│   ├── config/                .env 解析和目录约定
│   ├── store/                 MySQL 连接池、查询辅助、鉴权/日志/选项
│   ├── web/                   param 解析、die_json 响应、CORS
│   ├── service/               阿里云短信、SMTP 发信
│   ├── disk/                  目录所在磁盘容量（Windows / Unix）
│   └── handler/               按领域拆开的接口实现
├── data/                      repos.json（Workspace 仓库清单）
└── public/                    avatar/、public-drive/、robots.txt
```

## 配置

优先读进程环境变量，其次读 `.env`。`.env` 的查找顺序：

1. `NAS_GO_ENV` 指定的路径
2. 当前目录的 `.env`
3. 可执行文件旁的 `.env`
4. `nas-go/` 目录下的 `.env`（在项目根跑 `go run ./nas-go` 时也能找到）

可用的额外配置：

| 变量 | 默认 | 说明 |
| --- | --- | --- |
| `NAS_GO_ADDR` | `:8000` | 监听地址；也可以用 `PORT` |
| `APP_ROOT` | `nas-go` 的上一层 | Workspace 相对路径的基准目录 |
| `DATA_DIR` | `nas-go/data` | `repos.json` 所在目录 |
| `PUBLIC_DIR` | `nas-go/public` | 静态文件目录 |
| `DB_CONNECT_RETRY_SECONDS` | `60` | 启动时等数据库唤醒的最长秒数 |
| `DB_RETRY_SECONDS` | `20` | 单次数据库操作遇到可重试错误时的最长等待秒数 |

在 `nas-go/` 里跑、或在项目根跑 `go run ./nas-go` 都能找到正确的目录；单独把
二进制放到别处时用 `APP_ROOT` / `DATA_DIR` / `PUBLIC_DIR` 指定。

### 首次安装

`.env` 里的 `DB_NAME` 为空时，nas-go 不连库，而是启动一个安装服务：
`GET /install/status`、`POST /install/test`、`POST /install/run`。
浏览器打开 nas-web 的 `/install.html` 填数据库信息即可。

安装服务会确认数据库是空的，按 `internal/install/schema.sql` 建全部表，
把 `DB_*` 写回 `.env`，然后进程原地重新加载配置、切换成正常服务。
正常模式下这几个安装接口会返回已安装或 409，不会再次执行安装。

### 数据库重连

CynosDB serverless 空闲后会挂起，恢复过程中连接会返回 `9449 CynosDB serverless
instance is resuming`。nas-go 的处理：

- 启动时 `Ping` 遇到这类可重试错误会按退避一直等到 `DB_CONNECT_RETRY_SECONDS`
- 运行中每次查询/写入也带重试；可识别 9449、2006、2013、网络断开/EOF 等
- 连接池的空闲连接 2 分钟就换掉，减少拿到已被服务端掐掉的旧连接

账号密码错、库不存在、语法错这类永久错误不会重试，直接返回。

## 本地运行

仓库根目录的 dev 启动器用 [air](https://github.com/air-verse/air) 起 nas-go：
改 `.go` 文件后自动 `go build` 并重启，编译错误和运行日志都显示在 nas-go 窗口里。

首次使用先安装 air：

```bash
go install github.com/air-verse/air@latest
```

然后：

```bash
node start        # air 起 nas-go（:8000），改代码自动重载
node stop         # 停 air（连同 nas-go.exe），以及 nginx 和各 vite
```

配置在 [`nas-go/.air.toml`](.air.toml)，构建产物写到 `nas-go/tmp/`（已忽略）。
`public/` 静态文件不触发重建，改完刷新页面即可；`data/`、`public/` 也不监视。

也可以不用 air 单独跑：

```bash
cd nas-go
go run .
# 或
go build -o nas-go.exe .
./nas-go.exe
```

默认监听 `:8000`，和本地 Nginx 配置（`nas-web-nginx-dev/nginx.conf`）里
`/api/` 反代的目标一致。验证：

```bash
curl -s http://127.0.0.1:8000/think
curl -s http://127.0.0.1:8000/desktop/loadInstanceName
```

> 端口被别的进程占用时，可以用 `NAS_GO_ADDR=:8001` 换一个端口。

## 接口

已实现 PHP 版 `app/controller/` 下的全部公开接口（含自动路由和
`route/app.php` 显式注册的那些）：

- 登录：`/login/doLogin`、`/login/verifyCode`、`/admin/login/login`、`/login` 跳转
- 桌面：`/desktop/loadGrid|saveGrid|loadSites|saveSites|loadInstanceName|loadIcons|saveIcons|loadWallpaper|saveWallpaper`
- 设置：`/manage/*`、`/account/*`、`/env/load`、`/database/load`、`/log/load`、`/mount/*`
- 用户：`/users/members|count|info`
- 最近应用：`/index/recent`（GET/POST）
- 文件 / 音乐 / 搜索：`/file/*`、`/music/*`（`visit` 往 `vb_file_visit_log` 插一条播放记录并累加 `vb_file_user_rel.visit_count`，`hot` 汇总所有用户的 `visit_count` 取热门，`latest` 按 `vb_file.create_at` 取最新入库，`recent` 按文件取最近访问时间，`rank` 的 `days>0` 统计近 N 天日志播放次数、`days=0` 按 `visit_count` 取所有时间累计；`recent`/`rank` 针对登录用户）、`/search/index`（含 `/song/search` 别名）
- 视频：`/videos/list|likes|liked|like|autonext|comments|comment`（`comments` 按 `file_id` 查评论，`comment` 发表评论；评论表 `vb_file_comment` 首次使用时自动创建）
- 笔记：`/note/list|save|history|op`
- 个人主页：`/profile/*`（三段经历、公开范围、基本资料、账号、安全邮箱）
- 题库：`/tiku/*`
- wiki：`/wiki/list|getDetail|visits|save2|delete`
- 工作台：`/workspace/refresh|dirs|add|remove|repo|day|commit`
- 静态：`/avatar/*`、`/public-drive/*`、`/robots.txt`

响应格式和 PHP 版一致：

```json
{"code": 200, "msg": "success", "data": {}}
```

业务码放在 `code` 里，HTTP 状态码始终是 200（和 `die_json` 一致）；未登录/参数
错误分别回 `code: 401` / `400`。

## 和 PHP 版的差异

这些都是有意为之、且不影响现有前端的地方：

- **500 错误返回 JSON**（`{"code":500,...}`），PHP 调试模式下返回的是 HTML 异常页。
- **不存在的路径返回纯文本 404**，PHP 版是 ThinkPHP 的错误页。
- **`/env/load` 的运行时字段**（操作系统、运行方式、版本号）按 Go 的实际情况填；
  字段名和页面结构不变。
- **静态文件只服务 `public/` 下真实存在的文件**，不列目录；`public/` 之外的内容
  一律不经过 Go。
- **`data/repos.json` 在 `nas-go/data/` 下**（从原 PHP 版迁移时把文件拷过来即可）。
  要沿用原来的仓库清单，把文件拷过来即可。
- 写接口一律要求正确的 HTTP 方法（GET 不会像 PHP 自动路由那样跑 POST action）。

## Docker

```bash
cd nas-go
cp .env.example .env     # 迁移时直接从原 nas-php/.env 拷过来更省事
docker compose up -d --build
```

`docker-compose.yml` 把 `.env` 以 `configs` 文件的形式挂到容器里（不是 `env_file`）：
原 PHP 版的 `.env` 是 `KEY = VALUE` 写法，等号两边有空格，Docker 的 env_file 解析不了，
而 nas-go 自己的解析器两种写法都认。

镜像只绑 `127.0.0.1:8000`，前端 Nginx 的 `/api/` 继续反代到这里即可。镜像内已装
`git`（Workspace 需要）和 `tzdata`。若不想用 `.env` 文件，也可以用 `environment:`
直接给容器传环境变量，进程环境变量优先于文件。

根目录的 `docker-compose.yml` 已经改为构建/运行 `nas-go`（服务名 `nas-go`，容器内
8000），`nas-web` 的 `/api/` 上游也指向 `nas-go:8000`；生产部署直接用根目录那份即可。
