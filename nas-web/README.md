# nas-web

`nas-web` 的纯静态版本：没有 npm、没有构建、没有 `dist`，目录里是什么，部署的就是什么。

## 目录

```
nas-web/
├── index.html          桌面页
├── login.html          登录页
├── install.html        首次安装页（填写数据库、测试连接、建表）
├── config.js           接口地址配置
├── app.json            桌面应用清单（id / 名称 / 图标 / 地址 / 窗口尺寸）
├── favicon.png
├── static/             登录页样式与背景图
└── app/                桌面子应用（settings、note、tiku、videos、wiki ...）
```

## 首次安装

数据库还没配置时（`nas-go/.env` 的 `DB_NAME` 为空），打开 <http://127.0.0.1:9527/install.html>：

1. 填数据库地址、端口、库名、用户名和密码
2. 点「测试连接」确认账号能连上、库也是空的
3. 点「开始安装」，页面会建好全部表并把配置写回 `.env`

安装接口由 nas-go 提供，装完后自动关闭。页面本身是纯静态的，不依赖构建。

## 桌面应用清单

桌面上的应用和图标统一写在 `app.json`，`index.html` 启动时读取：

```json
{
  "id": "app-videos-index-html",
  "name": "视频",
  "icon": "📽️",
  "url": "/app/videos/index.html"
}
```

`id` / `name` / `icon` / `url` 必填，`icon` 是 emoji 文本，不引用图片文件；`width` / `height` /
`noMax` / `noResize` 可选，控制窗口尺寸和行为。`id` 是窗口的稳定 DOM id，只许小写字母、
数字和连字符，整个清单里唯一（漏写或不合法时桌面会退回按 url 推导，并在控制台告警）。
加应用 = 页面放进 `app/` + 在 `app.json` 加一行，不用改 `index.html`。每个用户桌面实际
显示哪几个，仍由数据库 `vb_user_app_option.desktop_web` 里的清单决定。

Nginx 配置与运行时的日志、临时文件都在仓库根目录的 `nas-web-nginx-dev/`，本目录只放静态文件。

所有接口由 `config.js` 里的 `nasApi()` 统一拼成 `/api/...`。

## 本地预览

用仓库根目录 `nas-web-nginx-dev/` 里的 `nginx.conf` 起静态站（端口 9527），由它把静态文件
指向 `nas-web`、把 `/api/` 反代到 nas-go。先在项目根 `node start`，再在 `nas-web-nginx-dev` 目录下执行：

```bash
nginx -p . -c nginx.conf
```

然后访问 <http://127.0.0.1:9527/login.html>。

停止 / 重载：

```bash
nginx -p . -c nginx.conf -s stop
nginx -p . -c nginx.conf -s reload
```

Windows 下 nginx 一般不在 PATH，用完整路径调用，`-p` 也给绝对路径：

```powershell
C:\nginx\nginx.exe -p D:/_project/codename-thin-glass/nas-web-nginx-dev -c nginx.conf
```

`nginx.conf` 默认把 `/api/` 转发到 `http://127.0.0.1:8000/`（nas-go），后端在别的
地址就改里面的 `proxy_pass`。配置里的 `root ../nas-web` 相对前缀目录（`nas-web-nginx-dev/`）
解析，所以本目录可以直接拷走部署。日志写在 `nas-web-nginx-dev/logs/`、临时文件写在
`nas-web-nginx-dev/temp/`，这两个目录靠 `.gitkeep` 随仓库保留，里面的运行时文件已加进
`.gitignore`。

如果不想走反向代理，也可以让页面直接跨域连后端：改 `config.js` 为

```js
window.NAS_WEB_CONFIG = {
  apiBase: 'http://127.0.0.1:8000',   // nas-go 的地址
  apiPrefix: ''
};
```

后端已允许跨域，浏览器可以直接访问。`apiPrefix` 置空是因为 nas-go 的路由本身
就在根路径（`/users/info`），没有 `/api` 这一层。

## 生产部署

推荐同源部署：静态文件交给 Nginx，再把 `/api/` 反代到 nas-go（转发时去掉 `/api`）。
`config.js` 保持默认即可。仓库里 `nas-web-nginx-dev/nginx.conf` 可以直接作为模板，把 `listen`
和 `root` 换成线上地址：

```nginx
server {
    listen 80;
    root /path/to/nas-web;
    index index.html;

    location /api/ {
        proxy_pass http://127.0.0.1:8000/;   # 结尾的 / 负责去掉 /api
        proxy_set_header Host $host;
    }
}
```

页面和子应用里用的是 `/app/...` 绝对路径，所以站点要挂在**根路径**下
（例如 `https://nas.example.com/`），不能挂在 `/nas-web/` 之类的子目录。
