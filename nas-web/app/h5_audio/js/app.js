/**
 * 音乐 H5
 *
 * 歌单没了：歌是从 /music/list 随机取的（vb_file 里 uri 以 .mp3 结尾的条目），
 * 库里没有歌单这个概念，所以首页就是一批随机歌 + 「换一批」。
 *
 * 视图（首页 / 我的 / 全屏播放页）走 hash 路由。之所以做成一个页面而不是几个 html，
 * 是因为 <audio> 挂在当前文档上：一翻页音频就断了，而且浏览器也不允许新页面
 * 在没有用户手势的情况下自动播放。
 */
(function () {
  'use strict'

  var COVERS = window.MUSIC_DATA.covers
  // 我最常听两个 tab 都是写死的（见 data.js），不改动，也不参与「最近播放」那套存储
  var RANK = window.MUSIC_DATA.rank || {}
  // 接口在后端(nas-php),得写全域名 —— 见 /config.js 的 API_BASE。
  // 不能省成相对地址:fetch('/music/list') 里的 '/' 指的是本页所在的源,
  // 也就是 nas-web 这个静态站自己,它会去站里找一个叫 music 的文件,404。
  var API = API_BASE + '/music/list'
  var API_LIKES = API_BASE + '/music/likes'  // 我喜欢的，要带登录 token
  var API_LIKE = API_BASE + '/music/like'    // 点/取消喜欢，要带登录 token
  var PAGE_SIZE = 30

  var $ = function (sel, root) { return (root || document).querySelector(sel) }
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)) }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
  }

  function fmtTime(sec) {
    if (!isFinite(sec) || sec < 0) sec = 0
    var m = Math.floor(sec / 60)
    var s = Math.floor(sec % 60)
    return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s)
  }

  function pad2(n) { return n < 10 ? '0' + n : '' + n }
  function idOf(song) { return song.id }

  // localStorage 在无痕模式下可能直接抛错，全部包一层
  var store = {
    get: function (k, d) {
      try {
        var v = localStorage.getItem('h5music.' + k)
        return v === null ? d : JSON.parse(v)
      } catch (e) { return d }
    },
    set: function (k, v) {
      try { localStorage.setItem('h5music.' + k, JSON.stringify(v)) } catch (e) { }
    }
  }

  // ---------- 元素 ----------
  var viewsEl = $('#views')
  var mini = $('#mini')
  var miniCover = $('#miniCover')
  var miniTitle = $('#miniTitle')
  var miniArtist = $('#miniArtist')
  var miniPlay = $('#miniPlay')
  var miniNext = $('#miniNext')
  var miniProgress = $('#miniProgress')
  var player = $('#player')
  var playerBg = $('#playerBg')
  var playerClose = $('#playerClose')
  var playerHeart = $('#playerHeart')
  var playerStage = $('#playerStage')
  var discArt = $('#discArt')
  var discLabel = $('#discLabel')
  var lyricEl = $('#lyric')
  var pTitle = $('#pTitle')
  var pArtist = $('#pArtist')
  var progress = $('#progress')
  var progressFill = $('#progressFill')
  var tCur = $('#tCur')
  var tDur = $('#tDur')
  var btnMode = $('#btnMode')
  var btnPrev = $('#btnPrev')
  var btnPlay = $('#btnPlay')
  var btnNext = $('#btnNext')
  var btnQueue = $('#btnQueue')
  var sheet = $('#sheet')
  var sheetTitle = $('#sheetTitle')
  var sheetBody = $('#sheetBody')
  var sheetClear = $('#sheetClear')
  var mask = $('#mask')
  var toastEl = $('#toast')
  var dock = $('#dock')
  var randomBack = $('#randomBack')
  var randomSongs = $('#randomSongs')
  var btnRefresh = $('#btnRefresh')
  var likeBack = $('#likeBack')
  var likeSongs = $('#likeSongs')
  var recentBack = $('#recentBack')
  var recentSongs = $('#recentSongs')
  var mineSub = $('#mineSub')
  var rankBack = $('#rankBack')
  var rankTabs = $('#rankTabs')
  var rankSongs = $('#rankSongs')

  var audio = $('#audio')

  // ---------- 状态 ----------

  var MODES = [
    { key: 'loop', name: '列表循环', icon: '#i-repeat' },
    { key: 'single', name: '单曲循环', icon: '#i-repeat' },
    { key: 'order', name: '顺序播放', icon: '#i-order' },
    { key: 'shuffle', name: '随机播放', icon: '#i-shuffle' }
  ]

  var SONGS = []       // 当前这批随机歌
  var COVER_OF = {}    // id -> 渐变
  var extra = {}       // id -> song，不在当前批里的（我喜欢的 / 最近播放 / 上次播的）
  var lastSong = null  // 上次听到的那首，单独拎着，免得被 reindexExtra 清掉
  var listState = 'loading'
  var loading = false
  var rankTab = 'week'  // 我最常听当前选中的 tab

  var state = {
    queue: [],
    index: -1,
    mode: store.get('mode', 'loop'),
    playing: false,
    view: 'home'
  }

  // 喜欢在服务端（vb_file_user_rel），登录后换台设备也还在，启动时 loadLikes() 取回来。
  // 接口给的是整首歌，不是 id —— 列表每次都是新随机的一批，
  // 光有 id 的话这些歌下次打开就查不到了（歌词、播放地址全没了）
  var likes = []
  // 最近播放还在本地：它只对这台机器有意义，没必要往服务端存
  var recent = loadSongList('recent')
  var durations = store.get('durations', {})

  function loadSongList(key) {
    var raw = store.get(key, [])
    if (!Array.isArray(raw)) return []
    // 早先版本存的是 id 字符串数组，顺手滤掉
    return raw.filter(function (s) { return s && typeof s === 'object' && s.url })
  }

  function songById(id) {
    for (var i = 0; i < SONGS.length; i++) if (SONGS[i].id === id) return SONGS[i]
    return extra[id] || null
  }

  function allIds() { return SONGS.map(idOf) }

  function current() { return state.index >= 0 ? songById(state.queue[state.index]) : null }

  function durOf(id) { return durations[id] ? fmtTime(durations[id]) : '--:--' }

  function coverOf(id) {
    if (COVER_OF[id]) return COVER_OF[id]

    // 不在当前这批里的（我喜欢的 / 最近播放的），按 id 算个稳定的封面，别都挤在第一张
    var h = 0
    for (var i = 0; i < id.length; i++) h = (h * 31 + id.charCodeAt(i)) >>> 0
    return COVERS[h % COVERS.length]
  }

  // 这批之外的歌（喜欢/最近/排行里/上次播的）也要能查到。
  // 榜上的歌基本都不在当前这批随机歌里，不塞进 extra 点开就找不到歌、放不出来。
  // 两个榜都塞：切到另一个 tab 时，队列里还留着上一个榜的歌。
  function reindexExtra() {
    extra = {}
    likes.concat(recent).forEach(function (s) { extra[s.id] = s })
    Object.keys(RANK).forEach(function (k) {
      (RANK[k] || []).forEach(function (s) { extra[s.id] = s })
    })
    if (lastSong) extra[lastSong.id] = lastSong
  }

  function rankList() { return RANK[rankTab] || [] }

  // ---------- 轻提示 ----------
  var toastTimer = null

  function toast(msg) {
    toastEl.textContent = msg
    toastEl.classList.add('show')
    clearTimeout(toastTimer)
    toastTimer = setTimeout(function () { toastEl.classList.remove('show') }, 1400)
  }

  // ==========================================================================
  // 渲染
  // ==========================================================================

  // tail 给了就顶掉右边的时长格子（排行里放播放次数）
  function songRowHtml(song, n, tail) {
    var cur = current()
    var playing = cur && cur.id === song.id
    var sub = song.artist + (song.album ? ' · ' + song.album : '')

    return '<div class="song' + (playing ? ' playing' : '') + (playing && !state.playing ? ' paused' : '') +
      '" data-id="' + esc(song.id) + '">' +
      '<div class="song-idx" data-n="' + pad2(n) + '">' +
      (playing ? '<span class="bars"><i></i><i></i><i></i></span>' : pad2(n)) +
      '</div>' +
      '<div class="song-main">' +
      '<div class="song-title">' + esc(song.title) + '</div>' +
      '<div class="song-sub">' + esc(sub) + '</div>' +
      '</div>' +
      (tail == null
        ? '<div class="song-dur">' + durOf(song.id) + '</div>'
        : '<div class="song-count">' + esc(tail) + '</div>') +
      '</div>'
  }

  function songListHtml(ids, empty) {
    var rows = ids.map(function (id, i) {
      var s = songById(id)
      return s ? songRowHtml(s, i + 1) : ''
    }).join('')

    return rows || '<div class="song-empty">' + empty + '</div>'
  }

  function renderRandom() {
    if (!SONGS.length) {
      randomSongs.innerHTML = listState === 'error'
        ? '<div class="song-empty retry">没取到歌曲，点这里重试</div>'
        : '<div class="song-empty">加载中…</div>'
      return
    }

    randomSongs.innerHTML = songListHtml(allIds(), '一首歌都没有')
  }

  function renderMine() {
    mineSub.textContent = recent.length ? '最近播放 ' + recent.length + ' 首' : '还没有听过歌'
  }

  function renderRecent() {
    recentSongs.innerHTML = songListHtml(recent.map(idOf), '还没有播放记录')
  }

  function renderLike() {
    likeSongs.innerHTML = songListHtml(likes.map(idOf), '还没有喜欢的音乐，在播放页点右上角的心')
  }

  function renderRank() {
    var list = rankList()
    rankSongs.innerHTML = list.map(function (song, i) {
      return songRowHtml(song, i + 1, song.n + ' 次')
    }).join('') || '<div class="song-empty">榜单是空的</div>'

    $$('.rank-tab', rankTabs).forEach(function (t) {
      t.classList.toggle('active', t.dataset.tab === rankTab)
    })
  }

  function renderSheet() {
    sheetTitle.textContent = '当前播放 (' + state.queue.length + ')'
    sheetBody.innerHTML = songListHtml(state.queue, '播放列表是空的')
  }

  // 只改「正在播」的标记，不重建列表 —— 免得播放/暂停把列表滚动位置顶掉
  function refreshPlayingMarks() {
    var cur = current()
    var curId = cur ? cur.id : ''

    $$('.song').forEach(function (row) {
      var on = row.dataset.id === curId
      row.classList.toggle('playing', on)
      row.classList.toggle('paused', on && !state.playing)

      var idx = row.querySelector('.song-idx')
      if (!idx) return
      var hasBars = !!idx.querySelector('.bars')

      if (on && !hasBars) idx.innerHTML = '<span class="bars"><i></i><i></i><i></i></span>'
      else if (!on && hasBars) idx.textContent = idx.dataset.n || ''
    })
  }

  // ==========================================================================
  // 取歌
  // ==========================================================================

  function loadSongs() {
    if (loading) return

    loading = true
    btnRefresh.disabled = true
    // 手上已经有列表就留着，等新的回来了整体换掉，别先闪一下空白
    if (!SONGS.length) renderRandom()

    fetch(API + '?limit=' + PAGE_SIZE)
      .then(function (r) { return r.json() })
      .then(function (res) {
        var list = res && res.code === 200 && res.data ? res.data.list : null
        if (!list || !list.length) throw new Error('empty')

        SONGS = list.map(normalize)
        COVER_OF = {}
        SONGS.forEach(function (s, i) { COVER_OF[s.id] = COVERS[i % COVERS.length] })

        renderRandom()
        refreshPlayingMarks()
        // 进随机FM时列表还在路上（冷启动常见），回来了就补上自动播放
        if (state.view === 'random') autoPlayRandom()
        setTimeout(probeDurations, 300)
      })
      .catch(function () {
        if (SONGS.length) toast('没取到新歌，稍后再试')
        else { listState = 'error'; renderRandom() }
      })
      .then(function () {
        loading = false
        btnRefresh.disabled = false
      })
  }

  function normalize(s) {
    return {
      id: String(s.id),
      title: s.title || '未命名',
      artist: s.artist || '未知歌手',
      album: s.album || '',
      url: s.url,
      lyric: s.lyric || ''
    }
  }

  // ---------- 我喜欢的 ----------

  // /music/likes、/music/like 要认人，得带上登录 token
  // （和 videos/note 那些页同一个键）。token 是裸字符串，不能走上面的 store.get。
  function tokenHeaders() {
    var token = null
    try { token = localStorage.getItem('access_token') } catch (e) { }

    return token ? { 'Authorization': 'Bearer ' + token } : {}
  }

  function loadLikes() {
    fetch(API_LIKES, { headers: tokenHeaders() })
      .then(function (r) { return r.json() })
      .then(function (res) {
        if (!res || res.code !== 200) return

        likes = (res.data && res.data.list || []).map(normalize)
        // 喜欢里的歌多半不在当前这批随机歌里，塞进 extra 点开才找得到
        reindexExtra()
        updatePlayer()
        refreshPlayingMarks()
        if (state.view === 'like') renderLike()
      })
      .catch(function () { })
  }

  // ==========================================================================
  // 迷你播放条 / 播放页
  // ==========================================================================

  function paintPlayIcons() {
    var icon = state.playing ? '#i-pause' : '#i-play'
    miniPlay.querySelector('use').setAttribute('href', icon)
    btnPlay.querySelector('use').setAttribute('href', icon)
  }

  function updateMini() {
    var song = current()
    if (!song) { mini.classList.remove('show'); return }

    mini.classList.add('show')
    mini.classList.toggle('playing', state.playing)
    miniTitle.textContent = song.title
    miniArtist.textContent = song.artist
    miniCover.style.setProperty('--cover', coverOf(song.id))
  }

  function updatePlayer() {
    var song = current()
    if (!song) return

    var cov = coverOf(song.id)
    discArt.style.setProperty('--cover', cov)
    playerBg.style.setProperty('--cover', cov)
    discLabel.textContent = (song.title || '').trim().charAt(0)
    pTitle.textContent = song.title
    pArtist.textContent = song.artist
    playerHeart.classList.toggle('liked', likes.some(function (s) { return s.id === song.id }))
    updateModeBtn()
    renderLyric(song)
  }

  function updateModeBtn() {
    var mode = MODES.filter(function (m) { return m.key === state.mode })[0] || MODES[0]
    btnMode.querySelector('use').setAttribute('href', mode.icon)
    btnMode.classList.toggle('single', state.mode === 'single')
    btnMode.classList.toggle('shuffle', state.mode === 'shuffle')
  }

  function setPlaying(on) {
    state.playing = on
    player.classList.toggle('playing', on)
    mini.classList.toggle('playing', on)
    paintPlayIcons()
    refreshPlayingMarks()
  }

  function onTrackChange() {
    updateMini()
    updatePlayer()
    refreshPlayingMarks()
    if (sheet.classList.contains('show')) renderSheet()
    if (state.view === 'mine') renderMine()
    if (state.view === 'recent') renderRecent()
  }

  // ==========================================================================
  // 进度条
  // ==========================================================================

  function renderProgress(c, d) {
    var pct = d ? Math.min(100, c / d * 100) : 0
    progressFill.style.width = pct + '%'
    miniProgress.style.width = pct + '%'
    tCur.textContent = fmtTime(c)
    tDur.textContent = d ? fmtTime(d) : '--:--'
  }

  function onTime() {
    var c = audio.currentTime || 0
    var d = audio.duration || 0

    if (!dragging) {
      renderProgress(c, d)
      syncLyric(c)
    }
    saveLast(false)
  }

  // ==========================================================================
  // 歌词
  //
  // 库里的 lyric 两种都有：带 [mm:ss] 时间轴的 LRC，和不带时间轴的纯文本
  // （有的还用 [Verse 1:] 这种段落标记，别当成时间轴）。带时间轴的才逐行滚动。
  // ==========================================================================

  var lyricLines = []
  var activeLyric = -1

  function parseLrc(text) {
    var out = []

    text.split('\n').forEach(function (line) {
      var m = line.match(/^\s*((?:\[\d{1,2}:\d{1,2}(?:\.\d{1,3})?\])+)\s*(.*)$/)
      if (!m) return

      var content = m[2].trim()
      var tags = m[1].match(/\[\d{1,2}:\d{1,2}(?:\.\d{1,3})?\]/g) || []

      tags.forEach(function (tag) {
        var t = tag.match(/\[(\d{1,2}):(\d{1,2}(?:\.\d{1,3})?)\]/)
        out.push({ time: parseInt(t[1], 10) * 60 + parseFloat(t[2]), text: content })
      })
    })

    return out.sort(function (a, b) { return a.time - b.time })
  }

  function renderLyric(song) {
    activeLyric = -1

    var raw = song && song.lyric ? song.lyric.replace(/\r\n?/g, '\n').trim() : ''
    if (!raw) {
      lyricLines = []
      lyricEl.innerHTML = '<div class="lyric-empty">暂无歌词</div>'
      return
    }

    var timed = parseLrc(raw)

    // 零星几行带时间轴的不算，得够多才按 LRC 走
    if (timed.length >= 5) {
      lyricLines = timed
      lyricEl.innerHTML = '<div class="lyric-in">' + timed.map(function (l) {
        return '<div class="lyric-line">' + (esc(l.text) || '&nbsp;') + '</div>'
      }).join('') + '</div>'

      var nodes = $$('.lyric-line', lyricEl)
      for (var i = 0; i < timed.length; i++) timed[i].el = nodes[i]
      lyricEl.scrollTop = 0
      return
    }

    lyricLines = []
    lyricEl.innerHTML = '<div class="lyric-plain">' + raw.split('\n').map(function (l) {
      return '<div>' + (esc(l.trim()) || '&nbsp;') + '</div>'
    }).join('') + '</div>'
  }

  function syncLyric(t) {
    if (!lyricLines.length || !player.classList.contains('show-lyric')) return

    var idx = -1
    for (var i = 0; i < lyricLines.length; i++) {
      if (lyricLines[i].time <= t + 0.2) idx = i
      else break
    }
    if (idx === activeLyric) return

    if (activeLyric >= 0 && lyricLines[activeLyric].el) {
      lyricLines[activeLyric].el.classList.remove('active')
    }
    activeLyric = idx
    if (idx < 0) return

    var line = lyricLines[idx]
    line.el.classList.add('active')
    lyricEl.scrollTo({
      top: line.el.offsetTop - lyricEl.clientHeight / 2 + line.el.offsetHeight / 2,
      behavior: 'smooth'
    })
  }

  function setLyric(on) {
    player.classList.toggle('show-lyric', on)
    if (on) {
      activeLyric = -1
      syncLyric(audio.currentTime || 0)
    }
  }

  // ==========================================================================
  // 播放
  // ==========================================================================

  // 点开随机FM就出声：播的已经是这批（比如从播放页返回）就别重头再来，单纯接着放
  function autoPlayRandom() {
    if (!SONGS.length) return

    var ids = allIds()
    if (state.queue.join() !== ids.join()) { playList(ids, 0); return }
    if (audio.paused) audio.play().catch(function () { })
  }

  function playList(ids, startIndex) {
    if (!ids.length) return
    state.queue = ids.slice()
    playAt(startIndex || 0)
  }

  function playAt(i) {
    if (!state.queue.length) return
    if (i < 0) i = 0
    if (i >= state.queue.length) i = state.queue.length - 1

    var song = songById(state.queue[i])
    if (!song) return

    state.index = i
    audio.src = song.url
    audio.play().catch(function () { /* 被浏览器拦下就等用户点播放键 */ })

    pushRecent(song)
    onTrackChange()
    saveLast(true)
  }

  function togglePlay() {
    if (!state.queue.length) {
      if (SONGS.length) playList(allIds(), 0)
      return
    }
    if (audio.paused) audio.play().catch(function () { })
    else audio.pause()
  }

  // auto 为 true 表示是上一首播完自动切的，单曲循环只在这种时候生效
  function next(auto) {
    if (!state.queue.length) return

    if (auto && state.mode === 'single') {
      audio.currentTime = 0
      audio.play().catch(function () { })
      return
    }

    var i = state.index

    if (state.mode === 'shuffle') {
      if (state.queue.length === 1) i = 0
      else do { i = Math.floor(Math.random() * state.queue.length) } while (i === state.index)
    } else if (i + 1 >= state.queue.length) {
      if (state.mode === 'order') { audio.pause(); return }  // 顺序播放到底就停下
      i = 0
    } else {
      i = i + 1
    }

    playAt(i)
  }

  function prev() {
    if (!state.queue.length) return

    // 播过几秒的，先回到开头；刚切的才真的跳上一首
    if (audio.currentTime > 3) {
      audio.currentTime = 0
      return
    }

    var i = state.index

    if (state.mode === 'shuffle') {
      if (state.queue.length === 1) i = 0
      else do { i = Math.floor(Math.random() * state.queue.length) } while (i === state.index)
    } else {
      i = i - 1 < 0 ? state.queue.length - 1 : i - 1
    }

    playAt(i)
  }

  function cycleMode() {
    var i = 0
    for (var k = 0; k < MODES.length; k++) if (MODES[k].key === state.mode) i = k

    var nextMode = MODES[(i + 1) % MODES.length]
    state.mode = nextMode.key
    store.set('mode', state.mode)
    updateModeBtn()
    toast(nextMode.name)
  }

  // 点喜欢：切换由后端做，返回什么就是什么，前端不自己算
  function toggleLike() {
    var song = current()
    if (!song) return

    var headers = tokenHeaders()
    headers['Content-Type'] = 'application/x-www-form-urlencoded'

    fetch(API_LIKE, {
      method: 'POST',
      headers: headers,
      body: 'id=' + encodeURIComponent(song.id)
    })
      .then(function (r) { return r.json() })
      .then(function (res) {
        if (res && res.code === 401) return (location.href = '/login.html')
        if (!res || res.code !== 200) return toast('操作失败，稍后再试')

        if (res.data.liked) {
          likes.unshift(song)
          toast('已加入我喜欢的')
        } else {
          likes = likes.filter(function (s) { return s.id !== song.id })
          toast('已取消喜欢')
        }

        reindexExtra()
        playerHeart.classList.toggle('liked', !!res.data.liked)
        if (state.view === 'like') renderLike()
      })
      .catch(function () { toast('操作失败，稍后再试') })
  }

  function pushRecent(song) {
    var i = -1
    for (var k = 0; k < recent.length; k++) if (recent[k].id === song.id) i = k

    if (i >= 0) recent.splice(i, 1)
    recent.unshift(song)
    if (recent.length > 50) recent.length = 50

    store.set('recent', recent)
    reindexExtra()
  }

  // 记下「听到哪儿了」，下次打开能接着放（不自动播，等用户点）
  var lastSaveAt = 0

  function saveLast(force) {
    var song = current()
    if (!song) return

    var now = Date.now()
    if (!force && now - lastSaveAt < 15000) return
    lastSaveAt = now

    store.set('last', { song: song, time: audio.currentTime || 0 })
  }

  function restoreLast() {
    var last = store.get('last', null)
    if (!last || !last.song || !last.song.url) return

    var song = normalize(last.song)
    lastSong = song
    extra[song.id] = song
    state.queue = [song.id]
    state.index = 0

    audio.src = song.url
    // 元数据没到之前设 currentTime 是无效的，等 loadedmetadata
    audio.addEventListener('loadedmetadata', function once() {
      audio.removeEventListener('loadedmetadata', once)
      audio.currentTime = last.time || 0
    })
  }

  // ==========================================================================
  // 路由
  // ==========================================================================

  function showView(name) {
    // 关掉播放页返回时也会走到这，同一个视图就别把列表滚回顶部了
    var changed = state.view !== name
    state.view = name

    ;['home', 'random', 'mine', 'like', 'recent', 'rank'].forEach(function (n) {
      $('#view-' + n).classList.toggle('active', n === name)
    })

    // 入口那排只跟着首页出现，子页上让位给内容
    dock.classList.toggle('show', name === 'home')

    if (changed) viewsEl.scrollTop = 0
  }

  function onRoute() {
    var m = (location.hash || '#/home').match(/^#\/?([a-z]+)/)
    var name = m ? m[1] : 'home'

    // 播放页是盖在当前视图上的浮层，路由到它时底下的页面不动
    if (name === 'player') {
      player.classList.add('show')
      return
    }

    player.classList.remove('show')
    setLyric(false)
    closeSheet()

    if (name === 'random') { renderRandom(); showView('random'); autoPlayRandom() }
    else if (name === 'mine') { renderMine(); showView('mine') }
    else if (name === 'like') { renderLike(); showView('like') }
    else if (name === 'recent') { renderRecent(); showView('recent') }
    else if (name === 'rank') { renderRank(); showView('rank') }
    else showView('home')
  }

  // 四个子页都挂在首页下，进去时压了一条记录，返回键退回去
  function closeSub(hash) {
    if (location.hash === hash) history.back()
  }

  function openPlayer() {
    player.classList.add('show')
    if (location.hash !== '#/player') history.pushState({ player: 1 }, '', '#/player')
  }

  function closePlayer() {
    player.classList.remove('show')
    setLyric(false)
    if (location.hash === '#/player') history.back()
  }

  function openSheet() {
    renderSheet()
    sheet.classList.add('show')
    mask.classList.add('show')
  }

  function closeSheet() {
    sheet.classList.remove('show')
    mask.classList.remove('show')
  }

  // ==========================================================================
  // 事件
  // ==========================================================================

  // 列表点击：按所在列表决定播放队列，点到正在播的那首就切播放状态
  $('#app').addEventListener('click', function (e) {
    var row = e.target.closest ? e.target.closest('.song') : null
    if (!row || !row.dataset.id) return

    var box = row.closest('.song-list')
    var ctx = box ? box.dataset.ctx : ''
    var ids

    if (ctx === 'random') ids = allIds()
    else if (ctx === 'like') ids = likes.map(idOf)
    else if (ctx === 'recent') ids = recent.map(idOf)
    else if (ctx === 'rank') ids = rankList().map(idOf)
    else ids = state.queue

    var i = ids.indexOf(row.dataset.id)
    if (i < 0) return

    // 点的就是当前队列里正在播的那首，那只是播放/暂停，不用重开
    if (i === state.index && state.queue.join() === ids.join()) {
      togglePlay()
      return
    }

    playList(ids, i)
  })

  randomSongs.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('.song-empty.retry')) loadSongs()
  })

  randomBack.addEventListener('click', function () { closeSub('#/random') })
  likeBack.addEventListener('click', function () { closeSub('#/like') })
  recentBack.addEventListener('click', function () { closeSub('#/recent') })
  rankBack.addEventListener('click', function () { closeSub('#/rank') })

  rankTabs.addEventListener('click', function (e) {
    var tab = e.target.closest ? e.target.closest('.rank-tab') : null
    if (!tab || tab.dataset.tab === rankTab) return

    rankTab = tab.dataset.tab
    renderRank()
    viewsEl.scrollTop = 0
  })

  btnRefresh.addEventListener('click', function () {
    if (btnRefresh.disabled) return
    loadSongs()
  })

  mini.addEventListener('click', function (e) {
    if (e.target.closest('.icon-btn')) return
    openPlayer()
  })

  miniPlay.addEventListener('click', function (e) { e.stopPropagation(); togglePlay() })
  miniNext.addEventListener('click', function (e) { e.stopPropagation(); next(false) })

  playerClose.addEventListener('click', closePlayer)
  playerHeart.addEventListener('click', toggleLike)
  playerStage.addEventListener('click', function () {
    // 点唱片/歌词区域，在封面和歌词之间切
    if (!current()) return
    setLyric(!player.classList.contains('show-lyric'))
  })

  btnPlay.addEventListener('click', togglePlay)
  btnNext.addEventListener('click', function () { next(false) })
  btnPrev.addEventListener('click', prev)
  btnMode.addEventListener('click', cycleMode)
  btnQueue.addEventListener('click', openSheet)

  sheetClear.addEventListener('click', function () {
    if (!state.queue.length) return
    audio.pause()
    audio.removeAttribute('src')
    state.queue = []
    state.index = -1
    audio.load()
    mini.classList.remove('show')
    closeSheet()
    toast('已清空播放列表')
  })

  mask.addEventListener('click', closeSheet)

  // ---------- 进度条拖拽 ----------

  var dragging = false
  var dragRatio = 0

  function ratioOf(e) {
    var r = progress.getBoundingClientRect()
    return Math.min(1, Math.max(0, (e.clientX - r.left) / r.width))
  }

  progress.addEventListener('pointerdown', function (e) {
    if (!audio.duration) return
    dragging = true
    progress.classList.add('dragging')
    progress.setPointerCapture(e.pointerId)
    dragRatio = ratioOf(e)
    renderProgress(dragRatio * audio.duration, audio.duration)
  })

  progress.addEventListener('pointermove', function (e) {
    if (!dragging) return
    dragRatio = ratioOf(e)
    renderProgress(dragRatio * audio.duration, audio.duration)
  })

  progress.addEventListener('pointerup', function (e) {
    if (!dragging) return
    dragging = false
    progress.classList.remove('dragging')
    if (audio.duration) audio.currentTime = ratioOf(e) * audio.duration
  })

  progress.addEventListener('pointercancel', function () {
    dragging = false
    progress.classList.remove('dragging')
  })

  // ---------- 音频事件 ----------

  audio.addEventListener('play', function () { setPlaying(true) })
  audio.addEventListener('pause', function () { setPlaying(false) })
  audio.addEventListener('timeupdate', onTime)
  audio.addEventListener('loadedmetadata', onTime)
  audio.addEventListener('ended', function () { next(true) })
  audio.addEventListener('error', function () {
    if (!audio.getAttribute('src')) return
    toast('这首放不出来，试试下一首')
  })

  window.addEventListener('pagehide', function () { saveLast(true) })

  window.addEventListener('hashchange', onRoute)
  window.addEventListener('popstate', onRoute)

  document.addEventListener('keydown', function (e) {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return

    if (e.code === 'Space') { e.preventDefault(); togglePlay() }
    else if (e.code === 'ArrowRight') next(false)
    else if (e.code === 'ArrowLeft') prev()
    else if (e.code === 'Escape') {
      if (sheet.classList.contains('show')) closeSheet()
      else if (player.classList.contains('show')) closePlayer()
    }
  })

  // ==========================================================================
  // 补时长
  // 列表里的时长要读音频元数据才知道（vb_file.length 是文件字节数，不是时长），
  // 探到就存起来，之后直接读缓存。只取头部，不整首下载。
  // ==========================================================================

  function probeDurations() {
    var todo = SONGS.filter(function (s) { return !durations[s.id] })
    if (!todo.length) return

    var probe = new Audio()
    probe.preload = 'metadata'
    var i = 0

    function step() {
      if (i >= todo.length) return
      var song = todo[i++]

      probe.onloadedmetadata = function () {
        durations[song.id] = Math.round(probe.duration) || 0
        store.set('durations', durations)

        // 只改这一首的时长格子，不重建列表
        $$('.song[data-id="' + song.id + '"] .song-dur').forEach(function (cell) {
          cell.textContent = durOf(song.id)
        })

        step()
      }
      probe.onerror = step
      probe.src = song.url
    }

    step()
  }

  // ==========================================================================
  // 启动
  // ==========================================================================

  function init() {
    reindexExtra()
    restoreLast()

    onRoute()
    updateModeBtn()
    paintPlayIcons()
    updateMini()
    updatePlayer()
    refreshPlayingMarks()
    renderMine()

    loadSongs()
    loadLikes()
  }

  init()
})()
