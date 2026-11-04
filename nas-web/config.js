// nas-space 的运行时配置。纯静态站，没有构建步骤，改完刷新页面即生效。
//
// 默认按「同源 + /api 反向代理」部署：
//   浏览器请求 /api/users/info  ->  由 Nginx 等转发到 nas-php 的 /users/info
//
// 如果静态站前面没有反向代理，也可以直接跨域连后端：
//   apiBase: 'http://127.0.0.1:8000',
//   apiPrefix: ''
// 此时请求会直接打到 http://127.0.0.1:8000/users/info。
// nas-php 已经允许跨域（Access-Control-Allow-Origin: *），无需额外配置。
window.NAS_WEB_CONFIG = {
  apiBase: '',
  apiPrefix: '/api'
};

// 接口地址：apiBase + apiPrefix + 后端路由
window.nasApi = function (path) {
  var conf = window.NAS_WEB_CONFIG || {};
  var base = (conf.apiBase || '').replace(/\/+$/, '');
  var prefix = conf.apiPrefix == null ? '/api' : String(conf.apiPrefix);
  return base + prefix.replace(/\/+$/, '') + path;
};
