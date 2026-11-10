import { get } from './http'

export const searchApi = {
  search(params = {}) {
    return get('/song/search/index', params)
  },
}
