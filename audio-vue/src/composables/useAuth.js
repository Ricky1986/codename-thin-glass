import { ref } from 'vue'

// 登录态。音频页本身不强制登录：播放和本地记录都不需要 token，
// 只有「我喜欢的」要带一份。token 存在 localStorage，按 origin 隔离。
const TOKEN_KEY = 'access_token'

// localStorage 不可用时（隐私模式、禁用存储）退回内存，至少本次会话还能用
let memoryToken = ''

function readToken() {
  try {
    return localStorage.getItem(TOKEN_KEY) || ''
  } catch (err) {
    return ''
  }
}

export const authed = ref(!!(readToken() || memoryToken))

export function getToken() {
  return readToken() || memoryToken
}

// http.js 收到 401 时调用。音频页没有登录浮层，
// 具体怎么处理（去登录页 / 提示）交给发起请求的调用方。
export function markUnauthorized() {
  authed.value = false
}
