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

「我喜欢的」需要登录 token（`localStorage.access_token`）。开发版跑在 localhost，
和桌面不同源，拿不到桌面那边的 token；播放、最近播放、排行榜都不受影响，
只有点喜欢时后端可能返回 401，此时和原来的页面一样跳到 `/login.html`。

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
│   └── music.js         /api/music/list、/api/music/likes、/api/music/like、/api/music/visit
├── composables/         状态与业务逻辑
│   ├── usePlayer.js     播放器单例：取歌、队列、喜欢、最近播放、时长探测、歌词时间轴
│   ├── useRoute.js      hash 路由：首页 / 子页 / 全屏播放页 / 播放列表弹层
│   ├── useAuth.js       token 读取（喜欢接口要用）
│   └── useToast.js      全局轻提示
├── components/          展示组件
│   ├── HomeView.vue     首页：全站热门静态卡
│   ├── RandomView.vue / RecentView.vue / LikeView.vue / RankView.vue
│   ├── MineView.vue     我的
│   ├── SongList.vue / SongRow.vue
│   ├── MiniPlayer.vue / PlayerView.vue
│   ├── QueueSheet.vue   当前播放列表
│   ├── AppIcon.vue      内联 SVG 图标
│   └── ToastHost.vue
├── data/music.js        封面渐变 + 两个写死的榜单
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

- 随机FM：从 `/api/music/list` 取 30 首，「换一批」重新取；进入该视图会自动播放这一批。
- 点击列表按所在列表决定播放队列；点正在播的那首只切播放/暂停。
- 「我喜欢的」存在服务端，启动时拉取；点播放页右上角的心切换。
- 每开始播一首会调 `/api/music/visit` 记一次访问（登录后写 `vb_file_user_rel` 的
  访问次数和最后访问时间）；暂停后接着放、自动播放被拦下都不计数。
- 「最近播放」存在本地（最多 50 首），不进服务端。
- 播放模式：列表循环 / 单曲循环 / 顺序播放 / 随机播放，记在 `h5music.mode`。
- 进度、播放位置、时长缓存都在本地：下次打开接着上次的位置，但不会自动播。
- 歌词：带足够多 `[mm:ss]` 时间轴的按 LRC 逐行滚动，否则整篇静态显示。
- 快捷键：空格播放/暂停；`←` / `→` 上一首 / 下一首；`Esc` 关播放列表或播放页。
