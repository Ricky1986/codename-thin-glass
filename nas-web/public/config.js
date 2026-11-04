// nas-web 的运行时配置。
//
// apiBase：后端（nas-php）的源地址。
//   - 留空 = 同源。开发时由 vite.config.js 的代理转发，生产时由反向代理转发；
//   - 前后端分域名部署时填后端地址，例如 'https://nas.example.com'。
//     此时后端需要允许跨域（含 Authorization 头）。
// apiPrefix：接口统一前缀。转发到 nas-php 时会把这一层去掉，
//   /api/users/info -> 后端 /users/info。
window.NAS_WEB_CONFIG = {
  apiBase: '',
  apiPrefix: '/api'
};

// 接口地址：/api + 后端路由
window.nasApi = function (path) {
  var conf = window.NAS_WEB_CONFIG || {};
  var base = (conf.apiBase || '').replace(/\/+$/, '');
  var prefix = conf.apiPrefix == null ? '/api' : String(conf.apiPrefix);
  return base + prefix.replace(/\/+$/, '') + path;
};
