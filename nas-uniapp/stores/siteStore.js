import { reactive } from 'vue'
import { request } from '@/utils/api'

const STORAGE_KEY_SITES = 'siteStore_sites_local'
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
          console.error('[siteStore] loadSites 返回异常:', data)
          resolve(null)
        }
      },
      fail: (err) => {
        // 只打日志不弹窗：首页每次创建都会拉一次，弹窗会刷屏
        console.error('[siteStore] loadSites 请求未送达:', err)
        resolve(null)
      },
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
        const ok = !!(data && data.code === 200)
        if (!ok) console.error('[siteStore] saveSites 被拒绝:', data)
        resolve(ok)
      },
      fail: (err) => {
        // 写失败必须让用户看见：否则本地列表已经删了、服务端没删，下次拉取会「复活」
        console.error('[siteStore] saveSites 请求未送达:', err)
        uni.showToast({ title: '站点未能保存到服务器', icon: 'none' })
        resolve(false)
      },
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
   * 从本地存储重新装载站点列表（外部改写 siteStore_sites_local 之后调用，如存储管理页的初始化）
   */
  reload() {
    const saved = loadSites()
    const source = saved.length ? saved : defaultSites
    this.sites.length = 0
    this.sites.push(...source)
    // nextId 跟着列表走：它的默认值 4 会和种子里已有的 id 4 撞号
    const maxId = source.reduce((max, s) => Math.max(max, s.id || 0), 0)
    if (maxId >= nextId) nextId = maxId + 1
    // 初始化会把当前实例切回「本机」，远程标志必须一并复位，否则后续 add() 仍会往远程推
    _remote = false
    this._remoteReady = false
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
