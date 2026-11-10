import { get } from './http'

export const searchApi = {
  search(params = {}) {
    return get('/search/index', params)
  },
}
