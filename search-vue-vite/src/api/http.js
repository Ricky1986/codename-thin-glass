import config from '../config'

function encodeParams(params = {}) {
  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      search.append(key, value)
    }
  })

  return search.toString()
}

// 搜索接口是公开的，不需要登录态；响应统一是 { code, msg, data }。
export async function get(path, params) {
  const query = encodeParams(params)
  const url = `${config.apiBase}${path}${query ? `?${query}` : ''}`

  const res = await fetch(url)

  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`)
  }

  return res.json()
}
