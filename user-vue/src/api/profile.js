import { get } from './http'

// 用户主页（简历）相关接口。响应统一是 { code, msg, data }。
export const profileApi = {
  // 不带 user_id 就是当前登录用户（见 Profile::readUserId）
  jobs(userId) {
    return get('/api/profile/jobs', userId ? { user_id: userId } : {})
  },
  residence(userId) {
    return get('/api/profile/residence', userId ? { user_id: userId } : {})
  },
  education(userId) {
    return get('/api/profile/education', userId ? { user_id: userId } : {})
  },
}
