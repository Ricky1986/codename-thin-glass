declare const uni: any

const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

function getInstanceConfig(): { baseUrl: string; token: string } {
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
        return { baseUrl, token }
      }
    }
  } catch {}
  return { baseUrl: '', token: '' }
}

export function request(options: UniNamespace.RequestOptions) {
  const { baseUrl, token } = getInstanceConfig()
  const headers: Record<string, string> = {
    ...(options.header as Record<string, string> || {}),
  }
  if (token) {
    headers['Authorization'] = `Bearer ${token}`
  }

  return uni.request({
    ...options,
    url: baseUrl + options.url,
    header: headers,
  })
}
