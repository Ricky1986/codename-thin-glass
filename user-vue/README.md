# user-vue

用户资料页，Vite + Vue 3（`<script setup>`）+ 组合式函数。
默认页是 `nas-php/view/user/show.html`（`/user/:user`）的工程化版本：
头像、名字、性别、ID、个人简介三块卡片 + 三个操作按钮。

数据走 `/api/users/info`：不带参数是当前登录用户；路径末尾的数字是用户 id
（开发时 `http://localhost:5294/3`，打包后 `/app/user/3`），也可以用 `?user_id=2`。
头像走 `/api/avatar/*`，和接口同一条反代。

## 开发

```bash
npm install
cp .env.example .env.local   # 改成自己的 PHP 服务地址
npm run dev                  # http://localhost:5294
```

`VITE_PROXY_TARGET` 只用于开发时把 `/api/*` 代理到后端（去掉 `/api`），避免跨域；
线上同源，由 nginx 把 `/api/` 反代到后端。

## 构建 / 部署

```bash
npm run build
```

产物输出到 `../nas-web/app/user/`，访问 `/app/user/` 即可。

## 目录结构

```
src/
├── api/                 接口层
│   ├── http.js          fetch 封装：统一带 Authorization、表单编码
│   └── user.js          /api/users/info
├── composables/         状态与业务逻辑
│   ├── useAuth.js       登录态、向桌面父窗口要 token
│   └── useUserProfile.js 拉取并整理当前资料
├── components/          展示组件
│   ├── UserProfile.vue  头像 / 资料 / 简介 / 操作按钮
│   └── LoginGate.vue    未登录时的浮层
├── utils/               纯函数
├── styles/base.css      设计变量、全局基础样式
├── App.vue              组装各模块
└── main.js
```

## 登录

开发版通常是被 `nas-web/index.html` 的桌面用 iframe 打开的（「我的主页 [开发版]」图标），
而 `localhost:5294` 和桌面不同源，localStorage 不共享，拿不到桌面的 `access_token`。
未登录时显示浮层，点「从父窗口登录」后向 `window.parent` 发
`{ type: 'request-access-token' }`，桌面确认来源后回 `{ type: 'access-token', token }`。
