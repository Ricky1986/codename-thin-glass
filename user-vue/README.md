# user-vue

按 `note-vue` 的架构搭的空项目（Vite + Vue 3 + 组合式函数），业务代码待补充。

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
├── composables/         状态与业务逻辑
├── components/          展示组件
├── utils/               纯函数
├── styles/base.css      全局基础样式
├── App.vue              页面入口
└── main.js
```
