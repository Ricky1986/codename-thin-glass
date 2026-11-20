# note-vue

`nas-php/public/app/note.html` 的工程化版本：Vite + Vue 3（`<script setup>`）+ 组合式函数。
界面、接口和交互行为与原来的单文件页面一致，去掉了 jQuery 和 layui 依赖。

## 开发

```bash
npm install
cp .env.example .env.local   # 改成自己的 PHP 服务地址
npm run dev                  # http://localhost:5274
```

`VITE_PROXY_TARGET` 只用于开发时把 `/api/note/*` 代理到后端（去掉 `/api`），避免跨域；
线上同源，由 nginx 把 `/api/` 反代到后端，所以接口地址统一写成 `/api/note/*`。

## 登录

开发版通常是被 `nas-web/index.html` 的桌面用 iframe 打开的（「笔记 [开发版]」图标），
而 `localhost:5274` 和桌面不同源，localStorage 不共享，所以这里拿不到桌面那边的
`access_token`。未登录（没有 token，或接口返回 401）时页面会显示登录浮层：

1. 用户点「从父窗口登录」，页面向 `window.parent` 发
   `{ type: 'request-access-token' }`；
2. 桌面页确认来源是清单里的外部应用、且来自自己开着的 iframe 后，回
   `{ type: 'access-token', token }`；
3. 页面把 token 写进自己的 localStorage，并重新拉取列表。

只在父窗口存在时可用；直接以顶层页面打开（生产环境 `/app/note-vue/`）时同源，
登录页写入的 token 本来就能读到，不需要这条通道。

## 构建 / 部署

```bash
npm run build
```

产物会直接输出到 `../nas-php/public/app/note-vue/`，访问 `/app/note-vue/` 即可。
`base` 用的是相对路径，站点挂在任意子目录下都能正常加载资源。

## 目录结构

```
src/
├── api/                 接口层
│   ├── http.js          fetch 封装：统一带 Authorization、表单编码
│   └── note.js          /api/note/list、/api/note/save、/api/note/op、/api/note/history
├── composables/         状态与业务逻辑
│   ├── useNoteList.js   列表、搜索防抖、滚动分页、就地更新条目
│   ├── useNoteEditor.js 当前笔记、保存、冲突、历史版本、置顶/加星
│   ├── useIdleGuard.js  空闲判定、自动保存、退出空闲时的保存与列表刷新
│   └── useToast.js      全局轻提示
├── components/          展示组件
│   ├── SearchBox.vue
│   ├── NoteList.vue / NoteItem.vue
│   ├── EditPad.vue      一块编辑区：工具栏 + 正文 + 历史版本，左右两块共用
│   ├── EditorToolbar.vue
│   ├── NoteEditor.vue   编辑区 + 关键词高亮层 + Tab/整行复制剪切
│   ├── HistoryPanel.vue
│   ├── BaseModal.vue / HistoryPreviewDialog.vue / ShortcutsDialog.vue
│   ├── ContextMenu.vue
│   └── ToastHost.vue / DebugBadge.vue
├── utils/               纯函数
│   ├── text.js          预览行、关键词高亮、HTML 转义
│   ├── indent.js        Tab / Shift+Tab 缩进计算
│   ├── clipboard.js     剪贴板（含非安全上下文回退）
│   └── date.js          时间格式化
├── styles/base.css      设计变量、布局、按钮、弹窗、菜单、提示
├── App.vue              组装各模块，持有纯前端 UI 状态
└── main.js
```

## 行为约定

- 自动保存：每 30 秒一次；无改动时只向后端探测有没有别处写入的新版本。
- 空闲：10 分钟无操作进入空闲，锁住编辑区并保存一次；有活动后先保存，返回前盖住编辑区，随后重拉一次左侧列表。
- 切换笔记 / 新建前，未保存的改动会先发一次保存请求。
- 打开至右侧：列表条目右键可把另一条笔记开在右边，成为第二块独立编辑区，两边各自保存；
  同一支笔记不会同时在两边打开，右侧收起时会先存掉未保存的改动。
- 冲突：后端返回 `conflict` 时，把冲突版本在历史面板里标成「由其他界面保存」。
- 快捷键：`Ctrl+S` 保存；`Ctrl+C` / `Ctrl+X` 在没有选区时复制 / 剪切整行；`Tab` / `Shift+Tab` 缩进。
