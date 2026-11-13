import { reactive } from 'vue'

declare const uni: any

const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

// 用户端只能登录这一个实例，地址写死
export const DEFAULT_INSTANCE_URL = 'https://www.class4ever.com/api'

function getInstanceConfig(): { id: number; baseUrl: string; token: string } {
  let currentId = 1
  try {
    const raw = uni.getStorageSync(LIST_KEY)
    if (raw) {
      const instances = JSON.parse(raw)
      const cid = uni.getStorageSync(CURRENT_KEY)
      if (cid != null) currentId = Number(cid)
      const inst = instances.find((i: any) => i.id === currentId)
      if (inst) {
        const u = inst.url || ''
        const baseUrl = /^https?:\/\//.test(u) ? u : (u ? `http://${u}` : '')
        const token = inst.access_token || ''
        return { id: currentId, baseUrl, token }
      }
    }
  } catch {}
  return { id: currentId, baseUrl: '', token: '' }
}

/**
 * 当前实例的 id。
 * 站点/桌面数据都是按实例隔离的，内存里那份列表属于哪个实例要靠它判断
 */
export function getCurrentInstanceId(): number {
  return getInstanceConfig().id
}

/** 请求未送达（断网、服务不可达、超时）时给用户看的话 */
export const NETWORK_ERROR_MSG = '无法连接服务器'

/**
 * 响应拿到了但不算成功：HTTP 非 2xx、业务 code 不是 200，或 code=200 但数据形状不对。
 * 返回一句给用户看的话，把「服务端报错」和「响应格式不对」区分开
 */
export function describeResponseError(res: any): string {
  const status = res ? res.statusCode : 0
  const body = res ? res.data : null
  if (status && (status < 200 || status >= 300)) return `服务器返回异常（HTTP ${status}）`
  if (body && typeof body === 'object') {
    if (body.code != null && body.code !== 200) return `服务器返回异常（code ${body.code}）`
    if (body.code === 200) return '响应格式异常'
  }
  return '服务器返回异常'
}

// --- 请求日志 ---
// 真机运行看不到 console，把每次请求的结果留在内存里给调试面板读
const REQ_LOG_MAX = 20
export const reqLog = reactive<{ items: any[] }>({ items: [] })

// 只描述形状和条数，不 dump 内容：面板宽度有限，响应体也可能很大
function describeShape(data: any): string {
  if (data === null) return 'null'
  if (data === undefined) return 'undefined'
  if (Array.isArray(data)) return `array(${data.length})`
  return typeof data
}

function pushReqLog(entry: any) {
  reqLog.items.unshift(entry)
  if (reqLog.items.length > REQ_LOG_MAX) reqLog.items.length = REQ_LOG_MAX
}

/**
 * 发起请求。
 *
 * 返回的是我们自己造的 Promise，不是 uni.request 的返回值 —— 这点必须自己兜住：
 * uni.request 只在「不传 success/fail/complete 回调」时才返回 Promise，
 * 一旦传了回调它返回的是 RequestTask（没有 .data）。
 * 这个包装器为了记请求日志必然要传回调，于是 `await request(...)` 拿到的是个
 * RequestTask，`res.data` 是 undefined，紧接着 `.data` 就抛
 * 「Cannot read property 'data' of undefined」——报错发生在请求真正有结果之前。
 * 所以这里显式包一层，两种调用方式都能用：
 *   await request({...})                    → 成功拿响应，失败 reject(err)
 *   request({ ..., success, fail })         → 回调照旧触发
 */
export function request(options: UniNamespace.RequestOptions): Promise<any> {
  const { baseUrl, token } = getInstanceConfig()
  const headers: Record<string, string> = {
    ...(options.header as Record<string, string> || {}),
  }
  if (token) {
    headers['Authorization'] = `Bearer ${token}`
  }

  const url = baseUrl + options.url
  const method = (options.method as string) || 'GET'
  const startedAt = Date.now()
  // 包装而非覆盖：调用方的 success/fail 必须继续被调用，否则请求结果会被吞掉
  const onSuccess = options.success as any
  const onFail = options.fail as any

  const promise = new Promise((resolve, reject) => {
    uni.request({
      ...options,
      url,
      header: headers,
      success: (res: any) => {
        const body = res ? res.data : null
        const isObj = body !== null && typeof body === 'object'
        pushReqLog({
          method,
          url,
          status: res ? res.statusCode : 0,
          code: isObj ? body.code : undefined,
          shape: describeShape(isObj ? body.data : body),
          // 服务端排查空结果的原因写在 msg 里，别丢
          msg: isObj ? body.msg : undefined,
          err: isObj ? undefined : '响应不是 JSON',
          ms: Date.now() - startedAt,
        })
        if (onSuccess) onSuccess(res)
        resolve(res)
      },
      fail: (err: any) => {
        pushReqLog({
          method,
          url,
          status: 0,
          err: (err && err.errMsg) || '请求未送达',
          ms: Date.now() - startedAt,
        })
        if (onFail) onFail(err)
        reject(err)
      },
    })
  })

  // 回调式调用方（home.vue、siteStore.js）只传 success/fail 并把返回值丢掉，
  // 失败时这个 promise 无人接手，会冒 unhandled rejection。
  // 挂个空 catch 只是把它标记成「已处理」，await 它的调用方照样收到同一次 reject。
  promise.catch(() => {})
  return promise
}
