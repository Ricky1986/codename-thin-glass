import { get } from './http'

// 用户相关接口。响应统一是 { code, msg, data }。
// 统一带 /api 前缀：线上由 nginx 反代到后端（并去掉 /api），
// 开发时由 vite 代理做同样的处理。
export const userApi = {
  // 按 id 或用户名读一个人；两个都不给就是当前登录用户（见 Users::info）。
  // user_id 优先于 username。
  info({ userId = 0, userName = '' } = {}) {
    return get('/api/users/info', {
      user_id: userId || undefined,
      username: userName || undefined,
    })
  },
}
