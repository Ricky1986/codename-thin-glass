import { ref } from 'vue'

// 登录态。
//
// token 存在 localStorage，按 origin 隔离。user-vue 的开发版跑在 localhost:5294，
// 是被 nas-web 桌面用 iframe 嵌进去的：跨源意味着它读不到桌面那个 origin 的
// localStorage，所以未登录时要向父窗口要一份（见 requestTokenFromParent）。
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

// 单例状态：http.js 收到 401 会调用 markUnauthorized()，App 据此显示登录浮层
export const authed = ref(!!(readToken() || memoryToken))
export const loginPending = ref(false)
export const loginError = ref('')

let replyTimer = null

export function getToken() {
  return readToken() || memoryToken
}

export function markUnauthorized() {
  authed.value = false
}

// 向父窗口（桌面页 nas-web/index.html）要 token。
// 请求本身不带任何凭据，targetOrigin 用 '*' 即可 —— 收到回复时会校验来源。
export function requestTokenFromParent() {
  if (window.parent === window) {
    loginError.value = '当前不在桌面窗口中，请从桌面的「我的主页 [开发版]」打开。'
    return
  }

  loginPending.value = true
  loginError.value = ''
  window.parent.postMessage({ type: 'request-access-token' }, '*')

  // 父窗口没有监听（不是 nas-web 桌面）时不会有回复，别让按钮一直转
  clearTimeout(replyTimer)
  replyTimer = setTimeout(() => {
    if (!loginPending.value) return
    loginPending.value = false
    loginError.value = '父窗口没有响应，请确认页面是从桌面打开的。'
  }, 3000)
}

// 只认父窗口发来的 token：别的页面同样能往这个 iframe postMessage，
// 不能只凭 data.type 就收下。父窗口的 origin 事先不知道（开发版和桌面不同源），
// 但 event.source 一定是嵌入它的那个 window。
window.addEventListener('message', (event) => {
  if (event.source !== window.parent) return
  if (!event.data || event.data.type !== 'access-token') return

  clearTimeout(replyTimer)
  loginPending.value = false

  if (typeof event.data.token !== 'string' || !event.data.token) {
    loginError.value = '父窗口也没有登录，请先在桌面登录后再试。'
    return
  }

  memoryToken = event.data.token
  try {
    localStorage.setItem(TOKEN_KEY, event.data.token)
  } catch (err) {
    // 存不进去就只在本次会话里用；重新加载后会再要一次
  }

  loginError.value = ''
  authed.value = true
})
