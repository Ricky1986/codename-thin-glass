import { reactive } from 'vue'

declare const uni: any

const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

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

export function request(options: UniNamespace.RequestOptions) {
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

  return uni.request({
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
    },
  })
}
