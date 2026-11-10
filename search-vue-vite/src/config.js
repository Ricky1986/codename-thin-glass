// 站点配置。接口地址可用 .env.local 里的 VITE_API_BASE 覆盖。
export default {
  siteName: '泥土搜索',
  apiBase: (import.meta.env.VITE_API_BASE || 'https://api.class4ever.com/v3').replace(/\/+$/, ''),
  pageSize: 10,
}
