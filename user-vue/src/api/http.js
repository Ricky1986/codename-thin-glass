// 所有请求统一带上登录 token（放在 Authorization 头），参数按表单编码发送。
// token 的读写和登录态统一由 useAuth 管。
import { getToken, markUnauthorized } from '../composables/useAuth'

function encodeParams(params = {}) {
  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null) {
      search.append(key, value)
    }
  })

  return search.toString()
}

async function request(url, options = {}) {
  const headers = { ...(options.headers || {}) }
  const token = getToken()

  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  const res = await fetch(url, { ...options, headers })

  if (res.status === 401) {
    markUnauthorized()
    throw new Error('HTTP 401')
  }

  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`)
  }

  const data = await res.json()

  // 后端把业务码放在 body 里：未登录时 HTTP 状态仍是 200（见 die_json）
  if (data && Number(data.code) === 401) {
    markUnauthorized()
  }

  return data
}

export function get(url, params) {
  const query = encodeParams(params)
  return request(query ? `${url}?${query}` : url)
}

export function post(url, data) {
  return request(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
    },
    body: encodeParams(data),
  })
}

// 带文件的表单（目前只有头像）。Content-Type 不能自己设：
// 得让浏览器把 multipart 的 boundary 一起写上，手写的那个后端解不出来。
export function postForm(url, formData) {
  return request(url, { method: 'POST', body: formData })
}
