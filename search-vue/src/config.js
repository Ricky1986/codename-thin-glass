// 站点配置。接口默认走同源 /api：开发时由 vite 代理到后端，线上由 nginx 反代。
// 需要直连时用 .env.local 里的 VITE_API_BASE 覆盖。
export default {
  siteName: '泥土搜索',
  apiBase: (import.meta.env.VITE_API_BASE || '/api').replace(/\/+$/, ''),
  pageSize: 10,
}
