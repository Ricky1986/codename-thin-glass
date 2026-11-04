# nas-web

`nas-php` 的前端工程，前后端分离后的桌面站点：

- `index.html` —— 桌面页，来自 `nas-php/view/index/desktop.html`
- `login.html` —— 登录页，来自 `nas-php/public/login.html`

## 子应用

`app/` 目录是从 `nas-php/public/app` 整体搬过来的桌面子应用，访问路径保持不变
（`/app/settings.html`、`/app/videos/` 等）。迁移时只做了两类路径改写：

- 后端接口统一加 `/api` 前缀：`/note/list` → `/api/note/list`；
- 未登录跳转改到前端的登录页：`/login` → `/login.html`。

页面之间的 `/app/...` 内部链接、`/avatar/...` 头像（已改为 `/api/avatar/...`）都按原有
相对关系处理。

## 开发

```bash
npm install
cp .env.example .env.local   # 改成自己的 PHP 服务地址
npm run dev                  # http://localhost:5175
```

开发服务器把 `/api/*` 代理到 `nas-php`，页面与 `static/` 留在前端自己这里，
避免跨域。打开的入口是 <http://localhost:5175/login.html>。

## 接口前缀

页面里的接口地址统一由 `public/config.js` 的 `nasApi()` 拼出来，默认 `apiPrefix` 是
`/api`，所以：

```
nasApi('/users/info')  ->  /api/users/info
```

开发时 Vite 把 `/api` 转发到 `nas-php` 并把这一层去掉，实际请求后端的是
`/users/info`。

`apiBase` 留空表示同源（构建时 `config.js` 会原样复制到站点根目录）。
前后端分域名部署时，把 `apiBase` 改成后端地址（例如 `https://nas.example.com`），
这时后端需要允许跨域，包括 `Authorization` 请求头。

## 构建 / 部署

```bash
npm run build
```

产物在 `dist/`，`base` 是相对路径，可以挂在任意目录下。构建后会由
`scripts/copy-static.js` 把 `app/` 和 `favicon.png` 原样拷进 `dist/`。
把 `dist/` 交给静态服务器，再把 `/api/` 反代到 `nas-php`（转发时去掉 `/api` 前缀）即可，例如 Nginx：

```nginx
location /api/ {
    proxy_pass http://127.0.0.1:8000/;   # 结尾的 / 负责去掉 /api
    proxy_set_header Host $host;
}
```
