import { reactive } from 'vue'
import { request, getCurrentInstanceId, NETWORK_ERROR_MSG, describeResponseError } from '@/utils/api'

const STORAGE_KEY_SITES = 'siteStore_sites_local'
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

const defaultSites = [
  { id: 1, name: '百度', url: 'https://www.baidu.com', color: '#4e6ef2' },
  { id: 2, name: 'QQ', url: 'https://www.qq.com', color: '#12b7f5' },
  { id: 3, name: '清泉音乐', url: 'http://josephbee.cn', color: '#34c759' },
]

// 新站点的图标底色。桌面图标就是「圆圈 + 首字」，没有底色的话首字会落在深色背景上看不见。
// 取种子站点用的那几个色，再加两个，按 url 定色：同一个站点每次保存都是同一个颜色
const SITE_COLORS = ['#4e6ef2', '#12b7f5', '#34c759', '#ff9500', '#af52de', '#ff2d55']

export function colorForSite(url) {
  let hash = 0
  for (let i = 0; i < url.length; i++) {
    hash = (hash * 31 + url.charCodeAt(i)) >>> 0
  }
  return SITE_COLORS[hash % SITE_COLORS.length]
}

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

/**
 * 拉取当前实例的站点列表。
 * 返回 { ok: true, sites } 或 { ok: false, error }：失败原因要交给首页显示，
 * 只返回 null 的话界面分不清「没有站点」和「接口挂了」
 */
async function fetchSitesFromRemote() {
  return new Promise((resolve) => {
    request({
      url: '/desktop/loadSites',
      method: 'GET',
      success: (res) => {
        const data = res.data
        if (data && data.code === 200 && Array.isArray(data.data)) {
          resolve({ ok: true, sites: data.data })
        } else {
          console.error('[siteStore] loadSites 返回异常:', data)
          resolve({ ok: false, error: describeResponseError(res) })
        }
      },
      fail: (err) => {
        // 不在 store 里弹窗：首页会依据 error 在桌面上挂提示条，避免每次进页面刷一次 toast
        console.error('[siteStore] loadSites 请求未送达:', err)
        resolve({ ok: false, error: NETWORK_ERROR_MSG })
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
        if (!ok) {
          console.error('[siteStore] saveSites 被拒绝:', data)
          // 和下面的 fail 分支同理：不提示的话，删除失败会静默「复活」，
          // 新增失败则是点了保存却毫无动静
          uni.showToast({ title: '站点未能保存到服务器', icon: 'none' })
        }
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
  // 内存里这份 sites 属于哪个实例。null = 还没按实例装载过。
  // 不能用「装载过一次」的布尔标志代替：切换实例后必须重新装载
  _sitesInstanceId: null,

  /**
   * 装载当前实例的站点列表（远程 API）。
   * 按实例 id 幂等：内存这份已经属于当前实例时直接返回，不重复请求
   * @param {boolean} force 强制重新拉取（刷新桌面用）
   * @returns {Promise<{ok: boolean, error?: string}>} error 是给用户看的失败原因
   */
  async useRemote(force = false) {
    const instId = getCurrentInstanceId()
    // 必须同时满足「已属于该实例」和「确实处于远程模式」：
    // reload() 认领的是本机实例的 id，若同一 id 后来变成远程实例（改了 url），
    // 只看 id 会误判成已装载，跳过拉取且 _remote 还留在 false
    if (!force && this._sitesInstanceId === instId && _remote) return { ok: true }

    _remote = true
    const result = await fetchSitesFromRemote()
    if (!result.ok) {
      // 拉取失败：保留现有列表，也不认领归属，下次进首页会再试。
      // 认领了就等于把上一个实例（或本机）的站点当成当前实例的，写回时会覆盖远程
      return result
    }

    // 空数组是合法结果（该实例确实没有站点），必须照样替换内存列表；
    // 只有「失败」才保留旧值 —— 否则空列表的实例会一直显示上一个实例的站点
    const remoteSites = result.sites
    this.sites.length = 0
    this.sites.push(...remoteSites)
    // 同步 nextId
    const maxId = remoteSites.reduce((max, s) => Math.max(max, s.id || 0), 0)
    if (maxId >= nextId) {
      nextId = maxId + 1
    }
    this._sitesInstanceId = instId
    return { ok: true }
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
    // 本机列表就是当前实例的，认领归属；不认领的话切到远程再切回来会误判成「已装载」
    this._sitesInstanceId = getCurrentInstanceId()
  },

  /**
   * 是否处于远程模式
   */
  get isRemote() {
    return _remote
  },

  /**
   * 把内存里的列表写回当前实例，返回「是否写成功」的 Promise。
   * 远程写回前必须先确认这份列表确实属于当前实例：loadSites 失败时它可能还是
   * 上一个实例（或本机）的，直接推过去会把对方的站点整份覆盖掉
   */
  _syncToCurrentInstance() {
    if (_remote) {
      if (this._sitesInstanceId !== getCurrentInstanceId()) {
        console.error('[siteStore] 内存列表不属于当前实例，已拒绝写回远程:', this._sitesInstanceId)
        uni.showToast({ title: '站点列表尚未同步，未保存到服务器', icon: 'none' })
        return Promise.resolve(false)
      }
      return pushSitesToRemote(this.sites)
    }
    uni.setStorageSync(STORAGE_KEY_NEXT, nextId)
    saveSites(this.sites)
    return Promise.resolve(true)
  },

  /**
   * 加一个站点，并等它真正落到当前实例上。
   * 保存流程要「写完再刷新桌面」，而 remote 的写是异步的，所以这里必须能 await；
   * 本机走 setStorageSync，同步完成
   * @returns 落盘成功的站点；失败返回 null（内存里那条会被后续重新装载冲掉）
   */
  async add(name, url, color) {
    const site = { id: nextId++, name, url, color }
    this.sites.push(site)
    const ok = await this._syncToCurrentInstance()
    return ok ? site : null
  },

  remove(id) {
    this.sites = this.sites.filter(s => s.id !== id)
    this._syncToCurrentInstance()
  },
})
