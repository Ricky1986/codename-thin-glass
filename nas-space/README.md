# nas-web2

`nas-web` 的纯静态版本：没有 npm、没有构建、没有 `dist`，目录里是什么，部署的就是什么。

## 目录

```
nas-web2/
├── index.html          桌面页
├── login.html          登录页
├── config.js           接口地址配置
├── favicon.png
├── static/             登录页样式与背景图
└── app/                桌面子应用（settings、note、tiku、videos、wiki ...）
```

所有接口由 `config.js` 里的 `nasApi()` 统一拼成 `/api/...`。

## 本地预览

任意静态服务器都行，例如用 PHP 自带的：

```bash
php -S 127.0.0.1:5176 -t nas-web2
```

然后访问 <http://127.0.0.1:5176/login.html>。

本地预览没有反向代理，需要让接口直接连后端：改 `config.js` 为

```js
window.NAS_WEB_CONFIG = {
  apiBase: 'http://127.0.0.1:8000',   // nas-php 的地址
  apiPrefix: ''
};
```

后端已允许跨域，浏览器可以直接访问。`apiPrefix` 置空是因为 nas-php 的路由本身
就在根路径（`/users/info`），没有 `/api` 这一层。

## 生产部署

推荐同源部署：静态文件交给 Nginx，再把 `/api/` 反代到 nas-php（转发时去掉 `/api`）。
`config.js` 保持默认即可。

```nginx
server {
    root /path/to/nas-web2;
    index index.html;

    location /api/ {
        proxy_pass http://127.0.0.1:8000/;   # 结尾的 / 负责去掉 /api
        proxy_set_header Host $host;
    }
}
```

页面和子应用里用的是 `/app/...` 绝对路径，所以站点要挂在**根路径**下
（例如 `https://nas.example.com/`），不能挂在 `/nas-web2/` 之类的子目录。
