import { computed, reactive, ref } from 'vue'
import { musicApi } from '../api/music'
import { COVERS, RANK } from '../data/music'
import { store } from '../utils/storage'
import { fmtTime } from '../utils/format'
import { hashCover } from '../utils/cover'
import { authed } from './useAuth'
import { playerOpen, view } from './useRoute'

// 播放模式：单曲循环和列表循环共用同一个图标，靠按钮上的角标区分
export const MODES = [
  { key: 'loop', name: '列表循环', icon: 'repeat' },
  { key: 'single', name: '单曲循环', icon: 'repeat' },
  { key: 'order', name: '顺序播放', icon: 'order' },
  { key: 'shuffle', name: '随机播放', icon: 'shuffle' },
]

const PAGE_SIZE = 30

// 整个应用共用一份播放器状态：音频元素、队列、喜欢、最近播放都在这儿。
// App 在 setup 里先调用 usePlayer({ toast })，子组件之后调用 usePlayer() 拿同一个实例。
let instance = null

export function usePlayer(options) {
  if (!instance) {
    if (!options) throw new Error('usePlayer() 需要先在 App 里初始化')
    instance = createPlayer(options)
  }
  return instance
}

function normalize(song) {
  return {
    id: String(song.id),
    title: song.title || '未命名',
    artist: song.artist || '未知歌手',
    album: song.album || '',
    url: song.url,
    lyric: song.lyric || '',
    n: Number(song.n) || 0,
  }
}

function createPlayer({ toast }) {
  // ---------- 列表 / 库 ----------
  const songs = ref([])          // 当前这批随机歌
  const coverMap = reactive({})  // id -> 渐变（当前这批）
  const extra = reactive({})     // id -> song，不在当前批里的（喜欢 / 最近 / 排行 / 上次播的）
  let lastSong = null            // 上次听到的那首，单独拎着，免得被 reindexExtra 清掉
  const listState = ref('loading') // loading | error | ready
  const loading = ref(false)

  // 喜欢在服务端（vb_file_user_rel），登录后换台设备也还在，启动时 loadLikes() 取回来。
  // 接口给的是整首歌，不是 id —— 列表每次都是新随机的一批，
  // 光有 id 的话这些歌下次打开就查不到了（歌词、播放地址全没了）
  const likes = ref([])
  // 最近播放也在服务端：按 vb_file_visit_log 里每个文件最后一次访问时间倒序，换台设备也一致
  const recent = ref([])
  // 首页全站热门：所有用户累计 visit_count 最多的歌
  const hot = ref([])
  // 首页最新：按 vb_file.create_at 倒序最近入库的音频
  const latest = ref([])
  // 近7日榜：服务端按近 7 天 vb_file_visit_log 的播放次数排好
  const rankWeek = ref([])
  // 所有时间榜：服务端按 vb_file_user_rel.visit_count 累计次数排好
  const rankAll = ref([])
  // 列表里的时长要读音频元数据才知道，探到就存缓存
  const durations = reactive({ ...store.get('durations', {}) })

  // ---------- 播放状态 ----------
  const queue = ref([])
  const index = ref(-1)
  const mode = ref(store.get('mode', 'loop'))
  const playing = ref(false)
  const currentTime = ref(0)
  const duration = ref(0)

  const audio = new Audio()
  audio.preload = 'metadata'

  // ---------- 派生值 ----------
  const currentSong = computed(() => (index.value >= 0 ? songById(queue.value[index.value]) : null))
  const currentId = computed(() => (currentSong.value ? currentSong.value.id : ''))
  const isLiked = computed(() => !!currentSong.value && likes.value.some((song) => song.id === currentSong.value.id))
  const modeInfo = computed(() => MODES.find((item) => item.key === mode.value) || MODES[0])
  const currentCover = computed(() => coverOf(currentId.value))
  const progressPercent = computed(() => {
    if (!duration.value) return 0
    return Math.min(100, (currentTime.value / duration.value) * 100)
  })
  const currentTimeText = computed(() => fmtTime(currentTime.value))
  const durationText = computed(() => (duration.value ? fmtTime(duration.value) : '--:--'))
  const recentCount = computed(() => recent.value.length)

  function songById(id) {
    const found = songs.value.find((song) => song.id === id)
    return found || extra[id] || null
  }

  function coverOf(id) {
    if (!id) return COVERS[0]
    return coverMap[id] || hashCover(id, COVERS)
  }

  // 这批之外的歌（喜欢/最近/排行里/上次播的）也要能查到。
  // 榜上的歌基本都不在当前这批随机歌里，不塞进 extra 点开就找不到歌、放不出来。
  // 两个榜都塞：切到另一个 tab 时，队列里还留着上一个榜的歌。
  function reindexExtra() {
    Object.keys(extra).forEach((key) => {
      delete extra[key]
    })

    likes.value.concat(recent.value).forEach((song) => {
      extra[song.id] = song
    })
    Object.keys(RANK).forEach((key) => {
      ;(RANK[key] || []).forEach((song) => {
        extra[song.id] = song
      })
    })
    // 服务端榜单放最后：和静态榜有重叠时以服务端的次数为准
    rankWeek.value.forEach((song) => {
      extra[song.id] = song
    })
    rankAll.value.forEach((song) => {
      extra[song.id] = song
    })
    hot.value.forEach((song) => {
      extra[song.id] = song
    })
    latest.value.forEach((song) => {
      extra[song.id] = song
    })
    if (lastSong) extra[lastSong.id] = lastSong
  }

  // ---------- 取歌 ----------

  async function loadSongs() {
    if (loading.value) return

    loading.value = true
    // 手上已经有列表就留着，等新的回来了整体换掉，别先闪一下空白

    try {
      const res = await musicApi.list(PAGE_SIZE)
      const list = res && Number(res.code) === 200 && res.data ? res.data.list : null
      if (!list || !list.length) throw new Error('empty')

      songs.value = list.map(normalize)
      Object.keys(coverMap).forEach((key) => {
        delete coverMap[key]
      })
      songs.value.forEach((song, i) => {
        coverMap[song.id] = COVERS[i % COVERS.length]
      })
      listState.value = 'ready'

      // 进随机FM时列表还在路上（冷启动常见），回来了就补上自动播放
      if (view.value === 'random') autoPlayRandom()
      setTimeout(probeDurations, 300)
    } catch (err) {
      if (songs.value.length) toast('没取到新歌，稍后再试')
      else listState.value = 'error'
    } finally {
      loading.value = false
    }
  }

  // 全站热门：所有用户的累计次数，首页展示前 10 首
  async function loadHot() {
    try {
      const res = await musicApi.hot(10)
      if (!res || Number(res.code) !== 200) return

      hot.value = ((res.data && res.data.list) || []).map(normalize)
      reindexExtra()
    } catch (err) {
      // 网络失败：热门是空的，播放照常
    }
  }

  // 最新：按入库时间倒序，首页展示前 5 首
  async function loadLatest() {
    try {
      const res = await musicApi.latest(5)
      if (!res || Number(res.code) !== 200) return

      latest.value = ((res.data && res.data.list) || []).map(normalize)
      reindexExtra()
    } catch (err) {
      // 网络失败：最新是空的，播放照常
    }
  }

  async function loadLikes() {
    try {
      const res = await musicApi.likes()
      if (!res || Number(res.code) !== 200) return

      likes.value = ((res.data && res.data.list) || []).map(normalize)
      // 喜欢里的歌多半不在当前这批随机歌里，塞进 extra 点开才找得到
      reindexExtra()
    } catch (err) {
      // 未登录 / 网络失败：喜欢是空的，播放照常
    }
  }

  async function loadRecent() {
    try {
      const res = await musicApi.recent()
      if (!res || Number(res.code) !== 200) return

      recent.value = ((res.data && res.data.list) || []).map(normalize)
      reindexExtra()
    } catch (err) {
      // 未登录 / 网络失败：最近播放是空的，播放照常
    }
  }

  // 近7日榜：登录后才拉；近 7 天在 vb_file_visit_log 里有播放记录的歌，
  // 按播放次数从多到少取前 100 首
  async function loadWeekRank() {
    if (!authed.value) return
    try {
      const res = await musicApi.rank(100, 7)
      if (!res || Number(res.code) !== 200) return

      rankWeek.value = ((res.data && res.data.list) || []).map(normalize)
      reindexExtra()
    } catch (err) {
      // 未登录 / 网络失败：榜单是空的，播放照常
    }
  }

  // 所有时间榜：按 vb_file_user_rel 的累计 visit_count 排，取前 100 首
  async function loadAllRank() {
    if (!authed.value) return
    try {
      const res = await musicApi.rankAll(100)
      if (!res || Number(res.code) !== 200) return

      rankAll.value = ((res.data && res.data.list) || []).map(normalize)
      reindexExtra()
    } catch (err) {
      // 未登录 / 网络失败：榜单是空的，播放照常
    }
  }

  // 从父窗口拿到 token 后要补拉的数据由 App 的 watch(authed) 负责：
  // 未登录时不会 init()，所以这里不用再监听登录状态

  // 点喜欢：切换由后端做，返回什么就是什么，前端不自己算
  async function toggleLike() {
    const song = currentSong.value
    if (!song) return

    try {
      const res = await musicApi.like(song.id)
      if (res && Number(res.code) === 401) {
        location.href = '/login.html'
        return
      }
      if (!res || Number(res.code) !== 200) {
        toast('操作失败，稍后再试')
        return
      }

      if (res.data && res.data.liked) {
        likes.value.unshift(song)
        toast('已加入我喜欢的')
      } else {
        likes.value = likes.value.filter((item) => item.id !== song.id)
        toast('已取消喜欢')
      }

      reindexExtra()
    } catch (err) {
      if (err && err.message === 'HTTP 401') {
        location.href = '/login.html'
        return
      }
      toast('操作失败，稍后再试')
    }
  }

  // ---------- 播放 ----------

  // 点开随机FM就出声：播的已经是这批（比如从播放页返回）就别重头再来，单纯接着放
  function autoPlayRandom() {
    if (!songs.value.length) return

    const ids = songs.value.map((song) => song.id)
    if (queue.value.join() !== ids.join()) {
      playList(ids, 0)
      return
    }
    if (audio.paused) audio.play().catch(() => {})
  }

  function playList(ids, startIndex = 0) {
    if (!ids || !ids.length) return
    queue.value = ids.slice()
    playAt(startIndex || 0)
  }

  // 自动播放被浏览器拦下时（常见于外部入口刚打开页面、还没有用户手势），
  // 等用户第一次点按 / 按键再补播。延迟到本次事件处理完再判断：
  // 如果点的是「收起播放页」，播放页已经关了就不再出声。
  let resumeOnGesture = null

  function armResumeOnGesture() {
    if (resumeOnGesture) return
    resumeOnGesture = () => {
      cancelResumeOnGesture()
      setTimeout(() => {
        if (playerOpen.value && audio.paused && queue.value.length) {
          audio.play().catch(() => {})
        }
      }, 0)
    }
    document.addEventListener('pointerdown', resumeOnGesture, true)
    document.addEventListener('keydown', resumeOnGesture, true)
    document.addEventListener('touchstart', resumeOnGesture, true)
  }

  function cancelResumeOnGesture() {
    if (!resumeOnGesture) return
    document.removeEventListener('pointerdown', resumeOnGesture, true)
    document.removeEventListener('keydown', resumeOnGesture, true)
    document.removeEventListener('touchstart', resumeOnGesture, true)
    resumeOnGesture = null
  }

  function tryPlay() {
    audio.play().catch((err) => {
      // NotAllowedError：被自动播放策略拦下。其它错误（比如换源打断）不重试
      if (err && err.name === 'NotAllowedError') armResumeOnGesture()
    })
  }

  function playAt(i) {
    if (!queue.value.length) return
    if (i < 0) i = 0
    if (i >= queue.value.length) i = queue.value.length - 1

    const song = songById(queue.value[i])
    if (!song) return

    // 上一次恢复播放位置用的 loadedmetadata 监听如果还没触发，先摘掉：
    // 否则它会在这一首的元数据加载完后把进度跳到上一首存下的位置
    cancelRestoreSeek()
    cancelResumeOnGesture()

    index.value = i
    currentTime.value = 0
    duration.value = 0
    audio.src = song.url
    pendingVisitId = song.id
    tryPlay()

    saveLast(true)
  }

  // 外部入口（/#/player?file_id=123）指定要播的那首：拉到详情后单独成一个队列。
  // 详情里的歌不在任何列表中，塞进 extra 才能被 songById 找到；
  // 同时记成 lastSong，免得之后 reindexExtra 把它清掉。
  async function playSongById(fileId) {
    const id = String(fileId || '')
    if (!id) return

    if (currentSong.value && currentSong.value.id === id) {
      if (audio.paused) tryPlay()
      return
    }

    try {
      const res = await musicApi.detail(id)
      const data = res && Number(res.code) === 200 ? res.data : null
      if (!data || !data.url) {
        toast('这首歌不存在或无法播放')
        return
      }

      const song = normalize(data)
      lastSong = song
      extra[song.id] = song
      queue.value = [song.id]
      playAt(0)
    } catch (err) {
      toast('这首歌不存在或无法播放')
    }
  }

  function togglePlay() {
    if (!queue.value.length) {
      if (songs.value.length) playList(songs.value.map((song) => song.id), 0)
      return
    }
    if (audio.paused) audio.play().catch(() => {})
    else audio.pause()
  }

  // 登录失效时由 App 调用：立刻停声，并丢掉还没上报的那次访问
  function pause() {
    pendingVisitId = ''
    cancelResumeOnGesture()
    audio.pause()
  }

  // auto 为 true 表示是上一首播完自动切的，单曲循环只在这种时候生效
  function next(auto = false) {
    if (!queue.value.length) return

    if (auto && mode.value === 'single') {
      audio.currentTime = 0
      audio.play().catch(() => {})
      return
    }

    let i = index.value

    if (mode.value === 'shuffle') {
      if (queue.value.length === 1) i = 0
      else {
        do {
          i = Math.floor(Math.random() * queue.value.length)
        } while (i === index.value)
      }
    } else if (i + 1 >= queue.value.length) {
      if (mode.value === 'order') {
        audio.pause()
        return // 顺序播放到底就停下
      }
      i = 0
    } else {
      i += 1
    }

    playAt(i)
  }

  function prev() {
    if (!queue.value.length) return

    // 播过几秒的，先回到开头；刚切的才真的跳上一首
    if (audio.currentTime > 3) {
      audio.currentTime = 0
      return
    }

    let i = index.value

    if (mode.value === 'shuffle') {
      if (queue.value.length === 1) i = 0
      else {
        do {
          i = Math.floor(Math.random() * queue.value.length)
        } while (i === index.value)
      }
    } else {
      i = i - 1 < 0 ? queue.value.length - 1 : i - 1
    }

    playAt(i)
  }

  function cycleMode() {
    const i = Math.max(0, MODES.findIndex((item) => item.key === mode.value))
    const nextMode = MODES[(i + 1) % MODES.length]

    mode.value = nextMode.key
    store.set('mode', mode.value)
    toast(nextMode.name)
  }

  // 列表点击：按所在列表决定播放队列，点到正在播的那首就切播放状态
  function playFrom(list, song) {
    const ids = list.map((item) => item.id)
    const i = ids.indexOf(song.id)
    if (i < 0) return

    if (i === index.value && queue.value.join() === ids.join()) {
      togglePlay()
      return
    }

    playList(ids, i)
  }

  // 当前播放列表弹层里点一首：队列就是它自己，不用重建
  function selectQueueSong(song) {
    const i = queue.value.indexOf(song.id)
    if (i < 0) return

    if (i === index.value) {
      togglePlay()
      return
    }

    playAt(i)
  }

  function clearQueue() {
    if (!queue.value.length) return

    cancelRestoreSeek()
    cancelResumeOnGesture()
    audio.pause()
    audio.removeAttribute('src')
    queue.value = []
    index.value = -1
    currentTime.value = 0
    duration.value = 0
    audio.load()
    toast('已清空播放列表')
  }

  function seek(seconds) {
    if (!isFinite(seconds) || seconds < 0) return
    audio.currentTime = seconds
    currentTime.value = seconds
  }

  // ---------- 访问上报 ----------
  // 每开始播一首往服务端记一次（vb_file_visit_log 插一条 +
  // vb_file_user_rel.visit_count 累加）。
  // 先记在 pendingVisitId 里，等真正出声（play 事件）再发：自动播放被浏览器拦下的
  // 那首不算访问；同一首暂停后接着放也不会重复记。
  let pendingVisitId = ''

  function reportVisit() {
    const id = pendingVisitId
    if (!id) return
    pendingVisitId = ''

    if (!authed.value) return
    musicApi.visit(id).then((res) => {
      if (!res || Number(res.code) !== 200 || !res.data || !res.data.recorded) return
      // 服务端记成功，本地列表同步挪到最前，不用再拉一次 /music/recent
      const song = songById(id)
      if (song) pushRecent(song)
    }).catch(() => {
      // 上报失败不影响播放
    })
  }

  // ---------- 本地记录 ----------

  function pushRecent(song) {
    const i = recent.value.findIndex((item) => item.id === song.id)
    if (i >= 0) recent.value.splice(i, 1)

    recent.value.unshift(song)
    if (recent.value.length > 50) recent.value.length = 50

    reindexExtra()
  }

  // 记下「听到哪儿了」，下次打开能接着放（不自动播，等用户点）
  let lastSaveAt = 0
  // restoreLast() 挂上的 loadedmetadata 监听；换歌时还没触发就摘掉
  let restoreSeekHandler = null

  function saveLast(force) {
    const song = currentSong.value
    if (!song) return

    const now = Date.now()
    if (!force && now - lastSaveAt < 15000) return
    lastSaveAt = now

    store.set('last', { song, time: audio.currentTime || 0 })
  }

  function restoreLast() {
    const last = store.get('last', null)
    if (!last || !last.song || !last.song.url) return

    const song = normalize(last.song)
    lastSong = song
    extra[song.id] = song
    queue.value = [song.id]
    index.value = 0

    audio.src = song.url
    // 元数据没到之前设 currentTime 是无效的，等 loadedmetadata
    restoreSeekHandler = function once() {
      cancelRestoreSeek()
      const time = last.time || 0
      audio.currentTime = time
      currentTime.value = time
    }
    audio.addEventListener('loadedmetadata', restoreSeekHandler)
  }

  // 摘掉还没触发的「恢复上次播放位置」监听
  function cancelRestoreSeek() {
    if (!restoreSeekHandler) return
    audio.removeEventListener('loadedmetadata', restoreSeekHandler)
    restoreSeekHandler = null
  }

  // ---------- 音频事件 ----------

  function onTime() {
    currentTime.value = audio.currentTime || 0
    duration.value = audio.duration || 0
    saveLast(false)
  }

  audio.addEventListener('play', () => {
    playing.value = true
    reportVisit()
  })
  audio.addEventListener('pause', () => {
    playing.value = false
  })
  audio.addEventListener('timeupdate', onTime)
  audio.addEventListener('loadedmetadata', onTime)
  audio.addEventListener('ended', () => next(true))
  audio.addEventListener('error', () => {
    if (!audio.getAttribute('src')) return
    toast('这首放不出来，试试下一首')
  })

  window.addEventListener('pagehide', () => saveLast(true))

  // ---------- 补时长 ----------
  // 列表里的时长要读音频元数据才知道（vb_file.length 是文件字节数，不是时长），
  // 探到就存起来，之后直接读缓存。只取头部，不整首下载。
  function probeDurations() {
    const todo = songs.value.filter((song) => !durations[song.id])
    if (!todo.length) return

    const probe = new Audio()
    probe.preload = 'metadata'
    let i = 0

    function step() {
      if (i >= todo.length) return
      const song = todo[i++]

      probe.onloadedmetadata = () => {
        durations[song.id] = Math.round(probe.duration) || 0
        store.set('durations', durations)
        step()
      }
      probe.onerror = step
      probe.src = song.url
    }

    step()
  }

  function init() {
    reindexExtra()
    restoreLast()
    loadSongs()
    loadHot()
    loadLatest()

    // App 只在登录后调用 init()；用户相关的数据再确认一次 token 才拉
    if (authed.value) {
      loadLikes()
      loadRecent()
      loadWeekRank()
      loadAllRank()
    }
  }

  return {
    songs,
    listState,
    loading,
    likes,
    recent,
    hot,
    latest,
    rankWeek,
    rankAll,
    durations,
    queue,
    index,
    mode,
    playing,
    currentTime,
    duration,
    currentSong,
    currentId,
    isLiked,
    modeInfo,
    currentCover,
    progressPercent,
    currentTimeText,
    durationText,
    recentCount,
    songById,
    init,
    loadSongs,
    loadHot,
    loadLatest,
    loadLikes,
    loadRecent,
    loadWeekRank,
    loadAllRank,
    toggleLike,
    autoPlayRandom,
    playList,
    playAt,
    playSongById,
    togglePlay,
    pause,
    next,
    prev,
    cycleMode,
    playFrom,
    selectQueueSong,
    clearQueue,
    seek,
    saveLast,
  }
}
