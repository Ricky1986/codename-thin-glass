# search-new

`search-vue` 的 Vite 迁移版：Vue 3.5 `<script setup>` + 组合式函数。

**定位：移动端搜索引擎（只适配手机）**。按 360–440px 宽度设计，宽屏也只保留一条
手机宽度的内容列，不再维护桌面布局。

与原版的区别：

- Vue CLI / webpack 4 → Vite（不再有 MD4 / OpenSSL 兼容问题）
- 移除 jQuery、Element Plus、NProgress、core-js
- 请求改为 `fetch`，按 `api/` 分层
- 搜索与分页逻辑收进 `composables/useSearchResult.js`
- 保留 vue-router：搜索词和页码仍在 URL 里，可刷新、可分享

## 开发

```bash
npm install
npm run dev      # http://localhost:5284
```

接口走同源 `/api`，开发时由 vite 代理到本机 nas-go（去掉 `/api` 前缀）；线上由 nginx 反代。
先在项目根 `node start` 启动后端，代理目标可用 `.env.local` 覆盖：

```
VITE_PROXY_TARGET=http://127.0.0.1:8000
```

## 构建

```bash
npm run build    # 产物在 dist/
npm run preview
```

## 目录

```
src/
├── api/
│   ├── http.js           fetch 封装 + 参数编码
│   └── search.js         /song/search/index
├── composables/
│   ├── useSearchResult.js 路由驱动查询、加载态、分页跳转
│   └── useToast.js        全局轻提示
├── components/           SearchBox / Pager / Loading / Footer / ToastHost
├── utils/highlight.js    关键词高亮（含正则转义）
├── views/                Home / Result
├── router/index.js       / 与 /s
├── config.js             站点名、接口地址、每页条数
└── styles/theme.css      设计 token 与全局样式
```
