// 所有请求统一带上登录 token（存在 localStorage，放进 Authorization 头），
// 参数按表单编码发送，和原先 $.ajax 的行为保持一致。
const TOKEN_KEY = 'access_token'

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
  const token = localStorage.getItem(TOKEN_KEY)

  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  const res = await fetch(url, { ...options, headers })

  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`)
  }

  return res.json()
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
