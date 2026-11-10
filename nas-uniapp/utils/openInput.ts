import { siteStore } from '@/stores/siteStore'
import { openUrl } from '@/composables/useBrowser'

declare const uni: any

/** 地址不合法的统一文案：搜索页和扫码弹的是同一句 */
export const INVALID_URL_MSG = '地址不合法'

/** 合法 http(s) 地址：必须带协议头，且主机名含点或等于 localhost */
export function isValidHttpUrl(str: string): boolean {
  if (!/^https?:\/\//i.test(str)) return false
  const hostname = str.replace(/^https?:\/\//i, '').split(/[/?#]/)[0]
  return hostname.includes('.') || hostname === 'localhost'
}

/**
 * 「用户输入的这段文字」→ 要打开的 URL。
 * 没写协议就按 https 补；补完仍不合法返回 null，提示由调用方决定
 */
export function normalizeToUrl(input: string): string | null {
  const text = String(input ?? '').trim()
  if (!text) return null
  const url = /^https?:\/\//i.test(text) ? text : 'https://' + text
  return isValidHttpUrl(url) ? url : null
}

// 末尾斜杠和大小写不算差异
function normalizeForCompare(u: string) {
  return u.replace(/\/+$/, '').toLowerCase()
}

/** 在站点列表里找同一个 URL */
export function findMatchingSite(url: string) {
  const target = normalizeForCompare(url)
  return siteStore.sites.find((s: any) => normalizeForCompare(s.url) === target)
}

/**
 * 打开一个已经确定合法的 URL。
 * 匹配到已有站点就用站点名当标题，否则用 URL 本身并显示收藏按钮
 */
export function openMatchedUrl(url: string) {
  const site = findMatchingSite(url)
  if (site) openUrl(url, site.name)
  else openUrl(url, url, { showSave: true })
}

/**
 * 「把这段文字填进搜索框，再点打开」：补协议 → 校验 → 匹配站点后打开。
 * 扫码走的就是这条路径，和手输共用同一份逻辑，不会各自漂移
 * @returns 是否打开成功；不合法时已弹提示
 */
export function openInputText(input: string): boolean {
  const url = normalizeToUrl(input)
  if (!url) {
    uni.showToast({ title: INVALID_URL_MSG, icon: 'none' })
    return false
  }
  openMatchedUrl(url)
  return true
}
