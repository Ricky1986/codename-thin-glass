# audio-vue

音频页面的工程化版本：Vite + Vue 3（`<script setup>`）+ 组合式函数。
界面、接口和交互行为与原来的单文件页面一致，去掉了手写 DOM 和事件委托。

## 开发

```bash
npm install
cp .env.example .env.local   # 改成自己的后端服务地址
npm run dev                  # http://localhost:5304
```

`VITE_PROXY_TARGET` 只用于开发时把 `/api/music/*` 代理到后端（去掉 `/api`），避免跨域；
线上同源，由 nginx 把 `/api/` 反代到后端，所以接口地址统一写成 `/api/music/*`。

音频页需要登录后才能使用：没有 token 时整个应用被登录浮层盖住，不取歌也不能播放。
token 存在 `localStorage.access_token`。生产版 `/app/audio/` 和桌面同源，能直接读到；
开发版跑在 localhost，被桌面用 iframe 嵌进去时是跨源的，启动后会像 note-vue / user-vue
一样向父窗口发 `request-access-token`，由桌面把 token 递进来，拿到后浮层消失并开始
加载。如果在桌面之外单独打开且没有登录 token，只会看到登录浮层。

## 构建 / 部署

```bash
npm run build
```

产物会直接输出到 `../nas-web/app/audio/`，访问 `/app/audio/index.html` 即可
（桌面清单 `nas-web/app.json` 里的「音频」入口不用改）。
`base` 用的是相对路径，站点挂在任意子目录下都能正常加载资源。

## 目录结构

```
src/
├── api/                 接口层
│   ├── http.js          fetch 封装：统一带 Authorization、表单编码
│   └── music.js         /api/music/list、detail、likes、recent、rank、like、visit
├── composables/         状态与业务逻辑
│   ├── usePlayer.js     播放器单例：取歌、队列、喜欢、最近播放、时长探测、歌词时间轴
│   ├── useRoute.js      hash 路由：首页 / 子页 / 全屏播放页 / 播放列表弹层
│   ├── useAuth.js       token 读取；跨源 iframe 时向父窗口要 token
│   └── useToast.js      全局轻提示
├── components/          展示组件
│   ├── HomeView.vue     首页：全站热门 + 最新（均为服务端数据）
│   ├── RandomView.vue / RecentView.vue / LikeView.vue / RankView.vue
│   ├── MineView.vue     我的
│   ├── SongList.vue / SongRow.vue
│   ├── MiniPlayer.vue / PlayerView.vue
│   ├── QueueSheet.vue   当前播放列表
│   ├── LoginGate.vue    未登录时盖住应用的登录浮层
│   ├── AppIcon.vue      内联 SVG 图标
│   └── ToastHost.vue
├── data/music.js        封面渐变 + 静态榜单（榜单已由服务端数据取代）
├── utils/               纯函数
│   ├── format.js        时间、序号
│   ├── lyric.js         LRC 解析
│   ├── cover.js         按 id 算稳定封面
│   └── storage.js       localStorage（沿用 h5music.* 键名）
├── styles/base.css      设计变量、布局、列表、播放页、弹层、提示
├── App.vue              组装各视图，持有路由与纯前端 UI 状态
└── main.js
```

## 行为约定

- 首页「全站热门」来自 `/api/music/hot`：汇总所有用户的
  `vb_file_user_rel.visit_count`，按次数降序取前 10 首，回到首页时刷新。
- 首页「最新」来自 `/api/music/latest`：按 `vb_file.create_at` 倒序取最近入库的
  5 首音频，回到首页时刷新。
- 随机FM：从 `/api/music/list` 取 30 首，「换一批」重新取；进入该视图会自动播放这一批。
- 外部入口：`/#/player?file_id=123` 会按 id 拉 `/api/music/detail`，直接把这首歌
  放进单独的队列并打开播放页（搜索结果卡片的 `open_audio(file_id)` 最终落到这里）。
- 点击列表按所在列表决定播放队列；点正在播的那首只切播放/暂停。
- 「我喜欢的」存在服务端，启动时拉取；点播放页右上角的心切换。
- 每开始播一首会调 `/api/music/visit`：往 `vb_file_visit_log` 插一条
  `(user_id, file_id, visit_time)`，同时累加 `vb_file_user_rel.visit_count` 并刷新
  `last_visit_time`；暂停后接着放、自动播放被拦下都不计数。
- 「最近播放」存在服务端：从 `vb_file_visit_log` 按文件聚合，取最后访问时间最近的
  50 首，换设备也一致，需要登录 token。
- 「我最常听」两个 tab 都来自 `/api/music/rank`，各取前 100 首：
  - 「近7日」统计 7 天内 `vb_file_visit_log` 每个文件的记录数；
  - 「所有时间」按 `vb_file_user_rel.visit_count` 的累计次数排。
  打开这个视图时重新拉取当前 tab。
- 播放模式：列表循环 / 单曲循环 / 顺序播放 / 随机播放，记在 `h5music.mode`。
- 进度、播放位置、时长缓存都在本地：下次打开接着上次的位置，但不会自动播。
- 歌词：带足够多 `[mm:ss]` 时间轴的按 LRC 逐行滚动，否则整篇静态显示。
- 快捷键：空格播放/暂停；`←` / `→` 上一首 / 下一首；`Esc` 关播放列表或播放页。
