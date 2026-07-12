import { reactive } from 'vue'
import { request } from '@/utils/api'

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

// --- remote mode helpers ---
let _remote = false

async function fetchSitesFromRemote() {
  return new Promise((resolve) => {
    request({
      url: '/desktop/loadSites',
      method: 'GET',
      success: (res) => {
        const data = res.data
        if (data && data.code === 200 && Array.isArray(data.data)) {
          resolve(data.data)
        } else {
          resolve(null)
        }
      },
      fail: () => resolve(null),
    })
  })
}

async function pushSitesToRemote(sitesArr) {
  return new Promise((resolve) => {
    request({
      url: '/desktop/saveSites',
      method: 'POST',
      data: { sites: sitesArr },
      success: (res) => {
        const data = res.data
        resolve(data && data.code === 200)
      },
      fail: () => resolve(false),
    })
  })
}

export const siteStore = reactive({
  sites: sites,
  autoPlaySiteId: loadAutoPlay(),
  _remoteReady: false,

  /**
   * 切换到远程模式，从远程 API 加载站点数据
   */
  async useRemote() {
    _remote = true
    const remoteSites = await fetchSitesFromRemote()
    if (remoteSites !== null && remoteSites.length > 0) {
      this.sites.length = 0
      this.sites.push(...remoteSites)
      // 同步 nextId
      const maxId = remoteSites.reduce((max, s) => Math.max(max, s.id || 0), 0)
      if (maxId >= nextId) {
        nextId = maxId + 1
      }
    }
    this._remoteReady = true
  },

  /**
   * 是否处于远程模式
   */
  get isRemote() {
    return _remote
  },

  add(name, url, color) {
    this.sites.push({ id: nextId++, name, url, color })
    if (_remote) {
      pushSitesToRemote(this.sites)
    } else {
      uni.setStorageSync(STORAGE_KEY_NEXT, nextId)
      saveSites(this.sites)
    }
  },

  remove(id) {
    this.sites = this.sites.filter(s => s.id !== id)
    if (_remote) {
      pushSitesToRemote(this.sites)
    } else {
      saveSites(this.sites)
    }
  },

  setAutoPlay(id) {
    this.autoPlaySiteId = id
    saveAutoPlay(id)
  },
})
