# user-vue

用户资料 + 个人主页，Vite + Vue 3（`<script setup>`）+ 组合式函数。

两个页面：

- `/{id}` 或 `/{username}` — 用户主页（`/user/{id}`）的工程化版本：
  头像、名字、性别、ID、个人简介三块卡片 + 三个操作按钮。路径上是纯数字就按用户 id 查，
  否则按 `vb_user.username` 查。
- `/{id}/profile` 或 `/{username}/profile` — `nas-web/app/profile.html` 的工程化版本：
  头图、头像、资料、主要工作经历、居住历史、教育经历、简介、动态和底部 tabbar；
  从资料页的「主页」按钮进入，按钮沿用访问时是 id 还是用户名。

开发时是 `http://localhost:5294/3`、`http://localhost:5294/RickyC`、
`http://localhost:5294/3/profile`，打包后在 `/user/` 下，前面加 `/user`。
`/_me` 会先读当前登录用户，再跳到 `/{id}`（打包后是 `/user/{id}`）。

数据走 `/api/users/info`（按 id 或 username 读名字、头像、性别、生日）和
`/api/profile/jobs`、`/api/profile/residence`、`/api/profile/education`（主要工作经历、居住历史、教育经历，都带 `user_id`）；
头像走 `/api/avatar/*`，和接口同一条反代。
根路径 `/` 什么都不显示，也不发请求；要看某个用户就带上 id 或用户名，或者用 `?user_id=2`。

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

产物输出到 `../nas-web/user/`，访问 `/user/` 即可。

## 目录结构

```
src/
├── api/                 接口层
│   ├── http.js          fetch 封装：统一带 Authorization、表单编码
│   ├── user.js          /api/users/info
│   └── profile.js       /api/profile/jobs、/residence、/education
├── composables/         状态与业务逻辑
│   ├── useAuth.js       登录态、向桌面父窗口要 token
│   ├── useUserProfile.js 拉取用户资料
│   └── useProfileList.js 拉取工作经历 / 居住历史 / 教育经历
├── components/          展示组件
│   ├── User.vue             资料卡（/{id}）
│   ├── Profile.vue          个人主页（/{id}/profile）
│   └── LoginGate.vue        未登录时的浮层
├── utils/               纯函数
│   ├── route.js         路径 -> 页面和用户 id
│   ├── date.js          生日 -> 年龄文字
│   └── job.js           工作经历的年月、时长
├── styles/base.css      设计变量、全局基础样式
├── App.vue              组装各模块
└── main.js
```

## 登录

开发版通常是被 `nas-web/index.html` 的桌面用 iframe 打开的（「我 [开发版]」图标），
而 `localhost:5294` 和桌面不同源，localStorage 不共享，拿不到桌面的 `access_token`。
未登录时显示浮层，点「从父窗口登录」后向 `window.parent` 发
`{ type: 'request-access-token' }`，桌面确认来源后回 `{ type: 'access-token', token }`。
