import { ref } from 'vue'

// 视图（首页 / 我的 / 全屏播放页）走 hash 路由。之所以做成一个页面而不是几个页面，
// 是因为音频挂在当前文档上：一翻页就断了，而且浏览器也不允许新页面在
// 没有用户手势的情况下自动播放。
//
// playerOpen 是盖在当前视图上的全屏播放页，不改变底下的 view；
// queueOpen 是播放列表弹层，也不进路由（和原来的页面一致）。
export const view = ref('home')
export const playerOpen = ref(false)
export const queueOpen = ref(false)
// 路由里带的 file_id（/#/player?file_id=123）。外部入口进来时先记在这里，
// 由 App 监听它去拉歌曲详情并打开播放页。
export const playerFileId = ref('')
// 当前解析出来的路由名（包含 player）。view 只在子页之间变化，
// routeName 每次都变，返回随机FM 这类“视图没变但要重新进来一次”的场景靠它。
export const routeName = ref('home')

const KNOWN_VIEWS = ['home', 'random', 'mine', 'like', 'recent', 'rank']

function parseHash() {
  const match = (location.hash || '#/home').match(/^#\/?([a-z]+)/)
  return match ? match[1] : 'home'
}

function parsePlayerFileId() {
  const query = (location.hash || '').split('?')[1] || ''
  return new URLSearchParams(query).get('file_id') || ''
}

function onRoute() {
  const name = parseHash()
  routeName.value = name

  // 播放页是盖在当前视图上的浮层，路由到它时底下的页面不动
  if (name === 'player') {
    playerOpen.value = true
    playerFileId.value = parsePlayerFileId()
    return
  }

  playerOpen.value = false
  playerFileId.value = ''
  queueOpen.value = false
  view.value = KNOWN_VIEWS.includes(name) ? name : 'home'
}

// 在 App 挂载时调用；返回值用来在卸载时摘掉监听
export function startRouting() {
  window.addEventListener('hashchange', onRoute)
  window.addEventListener('popstate', onRoute)
  onRoute()

  return () => {
    window.removeEventListener('hashchange', onRoute)
    window.removeEventListener('popstate', onRoute)
  }
}

// 子页都挂在首页下，进去时压了一条记录，返回键退回去
export function closeSub(hash) {
  if (location.hash === hash) history.back()
}

export function openPlayer() {
  playerOpen.value = true
  if (!isPlayerHash()) {
    // pushState 不触发 hashchange，这里手动把路由名跟上，
    // 关播放页返回随机FM 时 routeName 才会从 player 变回 random
    routeName.value = 'player'
    history.pushState({ player: 1 }, '', '#/player')
  }
}

export function closePlayer() {
  playerOpen.value = false
  if (isPlayerHash()) history.back()
}

// 播放页的 hash 可能带查询串（/#/player?file_id=123），比较时只看路径部分
function isPlayerHash() {
  return (location.hash || '').split('?')[0] === '#/player'
}

export function openQueue() {
  queueOpen.value = true
}

export function closeQueue() {
  queueOpen.value = false
}
