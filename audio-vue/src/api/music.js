import { get, post } from './http'

// 音频相关接口。响应统一是 { code, msg, data }。
// 统一带 /api 前缀：线上由 nginx 反代到后端（并去掉 /api），
// 开发时由 vite 代理做同样的处理。
export const musicApi = {
  // 随机一批歌：vb_file 里 uri 以 .mp3 结尾的条目
  list(limit = 30) {
    return get('/api/music/list', { limit })
  },

  // 我喜欢的：要带登录 token
  likes() {
    return get('/api/music/likes')
  },

  // 点 / 取消喜欢：切换由后端做，返回什么就是什么
  like(id) {
    return post('/api/music/like', { id })
  },
}
