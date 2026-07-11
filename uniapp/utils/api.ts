import { instanceStore } from '@/stores/instanceStore'

function getBaseUrl(): string {
  const inst = instanceStore.instances.find(i => i.id === instanceStore.currentId)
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
