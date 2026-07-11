import { reactive } from 'vue'

const STORAGE_KEY_SITES = 'siteStore_sites'
const STORAGE_KEY_AUTO = 'siteStore_autoPlay'
const STORAGE_KEY_NEXT = 'siteStore_nextId'

function loadSites() {
  try {
    const raw = uni.getStorageSync(STORAGE_KEY_SITES)
    return raw ? JSON.parse(raw) : []
  } catch { return [] }
}

function saveSites(sites) {
  uni.setStorageSync(STORAGE_KEY_SITES, JSON.stringify(sites))
}

function loadAutoPlay() {
  try {
    const raw = uni.getStorageSync(STORAGE_KEY_AUTO)
    return raw != null ? Number(raw) : null
  } catch { return null }
}

function saveAutoPlay(id) {
  uni.setStorageSync(STORAGE_KEY_AUTO, id)
}

const defaultSites = [
  { id: 1, name: '百度', url: 'https://www.baidu.com', color: '#4e6ef2' },
  { id: 2, name: 'QQ', url: 'https://www.qq.com', color: '#12b7f5' },
  { id: 3, name: '清泉音乐', url: 'http://josephbee.cn', color: '#34c759' },
]

const saved = loadSites()
const sites = saved.length ? saved : defaultSites

let nextId = (() => {
  try {
    const raw = uni.getStorageSync(STORAGE_KEY_NEXT)
    return raw ? Number(raw) : 4
  } catch { return 4 }
})()

export const siteStore = reactive({
  sites: sites,
  autoPlaySiteId: loadAutoPlay(),

  add(name, url, color) {
    this.sites.push({ id: nextId++, name, url, color })
    uni.setStorageSync(STORAGE_KEY_NEXT, nextId)
    saveSites(this.sites)
  },

  remove(id) {
    this.sites = this.sites.filter(s => s.id !== id)
    saveSites(this.sites)
  },

  setAutoPlay(id) {
    this.autoPlaySiteId = id
    saveAutoPlay(id)
  },
})
