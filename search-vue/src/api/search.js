import { get } from './http'

export const searchApi = {
  search(params = {}) {
    return get('/song/search/index', params)
  },
  // 首页标语用：各类型公开文件数
  counts() {
    return get('/search/counts')
  },
}
