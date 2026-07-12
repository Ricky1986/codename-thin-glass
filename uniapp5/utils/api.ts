declare const uni: any

const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

function getBaseUrl(): string {
  let currentId = 1
  let instances: any[] = []
  try {
    const raw = uni.getStorageSync(LIST_KEY)
    if (raw) instances = JSON.parse(raw)
    const cid = uni.getStorageSync(CURRENT_KEY)
    if (cid != null) currentId = Number(cid)
  } catch {}

  const inst = instances.find((i: any) => i.id === currentId)
  const u = (inst && inst.url) ? inst.url : ''
  if (!u) return ''
  return /^https?:\/\//.test(u) ? u : `http://${u}`
}

export function request(options: UniNamespace.RequestOptions) {
  const base = getBaseUrl()
  return uni.request({
    ...options,
    url: base + options.url,
  })
}
