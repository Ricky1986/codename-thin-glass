import { get, post } from './http'

// 音频相关接口。响应统一是 { code, msg, data }。
// 统一带 /api 前缀：线上由 nginx 反代到后端（并去掉 /api），
// 开发时由 vite 代理做同样的处理。
export const musicApi = {
  // 随机一批歌：vb_file 里 uri 以 .mp3 结尾的条目
  list(limit = 30) {
    return get('/api/music/list', { limit })
  },

  // 首页全站热门：所有用户累计播放次数最多的歌
  hot(limit = 10) {
    return get('/api/music/hot', { limit })
  },

  // 首页最新：按 vb_file.create_at 倒序最近入库的音频
  latest(limit = 5) {
    return get('/api/music/latest', { limit })
  },

  // 单首歌详情：给 /#/player?file_id=123 这种外部入口用
  detail(id) {
    return get('/api/music/detail', { id })
  },

  // 我喜欢的：要带登录 token
  likes() {
    return get('/api/music/likes')
  },

  // 最近播放：按服务端记录的最后访问时间倒序，要带登录 token
  recent(limit = 50) {
    return get('/api/music/recent', { limit })
  },

  // 我最常听：近 days 天里播放次数最多的歌（最多 100 条），要带登录 token
  rank(limit = 100, days = 7) {
    return get('/api/music/rank', { limit, days })
  },

  // 我最常听「所有时间」：按 vb_file_user_rel.visit_count 累计次数排（最多 100 条）
  rankAll(limit = 100) {
    return get('/api/music/rank', { limit, days: 0 })
  },

  // 点 / 取消喜欢：切换由后端做，返回什么就是什么
  like(id) {
    return post('/api/music/like', { id })
  },

  // 播放上报：后端往 vb_file_visit_log 插一条记录，并累加 vb_file_user_rel 的
  // visit_count（未登录时后端直接跳过）
  visit(id) {
    return post('/api/music/visit', { id })
  },
}
