import { get } from './http'

// 用户相关接口。响应统一是 { code, msg, data }。
// 统一带 /api 前缀：线上由 nginx 反代到后端（并去掉 /api），
// 开发时由 vite 代理做同样的处理。
export const userApi = {
  // 不带 user_id 就是当前登录用户（见 Users::info）
  info(userId) {
    return get('/api/users/info', userId ? { user_id: userId } : {})
  },
}
