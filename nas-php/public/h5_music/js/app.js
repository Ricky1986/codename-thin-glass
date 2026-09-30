/**
 * 音乐 H5
 *
 * 四个视图（首页 / 歌单 / 我的 / 全屏播放页）走 hash 路由。
 * 之所以做成一个页面而不是四个 html，是因为 <audio> 挂在当前文档上：
 * 一翻页音频就断了，而且浏览器也不允许新页面在没有用户手势的情况下自动播放。
 */
(function () {
  'use strict'

  var DATA = window.MUSIC_DATA
  var SONGS = DATA.songs
  var COVERS = DATA.covers
  var PLAYLISTS = DATA.playlists

  var $ = function (sel, root) { return (root || document).querySelector(sel) }

  // ---------- 小工具 ----------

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

  function firstChar(s) { return (s || '').trim().charAt(0) }

  var COVER_OF = {}
  SONGS.forEach(function (s, i) { COVER_OF[s.id] = COVERS[i % COVERS.length] })

  function coverOf(id) { return COVER_OF[id] || COVERS[0] }

  function songById(id) {
    for (var i = 0; i < SONGS.length; i++) if (SONGS[i].id === id) return SONGS[i]
    return null
  }

  function playlistById(id) {
    for (var i = 0; i < PLAYLISTS.length; i++) if (PLAYLISTS[i].id === id) return PLAYLISTS[i]
    return null
  }

  function allIds() { return SONGS.map(function (s) { return s.id }) }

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
  var miniInfo = $('#miniInfo')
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
  var homePlaylists = $('#homePlaylists')
  var homeSongs = $('#homeSongs')
  var plCover = $('#plCover')
  var plCoverSm = $('#plCoverSm')
  var plName = $('#plName')
  var plDesc = $('#plDesc')
  var plPlayAll = $('#plPlayAll')
  var plSongs = $('#plSongs')
  var likeSongs = $('#likeSongs')
  var likeCount = $('#likeCount')
  var recentSongs = $('#recentSongs')
  var mineSub = $('#mineSub')

  var audio = $('#audio')

  // ---------- 状态 ----------

  var MODES = [
    { key: 'loop', name: '列表循环', icon: '#i-repeat' },
    { key: 'single', name: '单曲循环', icon: '#i-repeat' },
    { key: 'order', name: '顺序播放', icon: '#i-order' },
    { key: 'shuffle', name: '随机播放', icon: '#i-shuffle' }
  ]

  var state = {
    queue: [],        // 队列里的歌曲 id
    queueName: '',
    index: -1,
    mode: store.get('mode', 'loop'),
    playing: false,
    view: 'home'
  }

  var likes = store.get('likes', [])
  var recent = store.get('recent', [])
  var durations = store.get('durations', {})
  var currentPlaylist = null

  function current() {
    return state.index >= 0 ? songById(state.queue[state.index]) : null
  }

  function durOf(id) { return durations[id] ? fmtTime(durations[id]) : '--:--' }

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

  function songRowHtml(song, n) {
    var playing = current() && current().id === song.id
    return '<div class="song' + (playing ? ' playing' : '') + (playing && !state.playing ? ' paused' : '') +
      '" data-id="' + song.id + '">' +
      '<div class="song-idx" data-n="' + pad2(n) + '">' +
      (playing ? '<span class="bars"><i></i><i></i><i></i></span>' : pad2(n)) +
      '</div>' +
      '<div class="song-main">' +
      '<div class="song-title">' + esc(song.title) + '</div>' +
      '<div class="song-sub">' + esc(song.artist) + ' · ' + esc(song.album) + '</div>' +
      '</div>' +
      '<div class="song-dur">' + durOf(song.id) + '</div>' +
      '</div>'
  }

  function songListHtml(ids, empty) {
    var rows = ids.map(function (id, i) {
      var s = songById(id)
      return s ? songRowHtml(s, i + 1) : ''
    }).join('')

    return rows || '<div class="song-empty">' + empty + '</div>'
  }

  function renderHome() {
    homePlaylists.innerHTML = PLAYLISTS.map(function (p) {
      return '<a class="pl-card" href="#/playlist/' + p.id + '">' +
        '<div class="cover" style="--cover:' + COVERS[p.cover] + '"></div>' +
        '<div class="pl-card-name">' + esc(p.name) + '</div>' +
        '</a>'
    }).join('')

    homeSongs.innerHTML = songListHtml(allIds(), '还没有歌曲')
  }

  function renderPlaylist(id) {
    var p = playlistById(id)
    if (!p) return false

    currentPlaylist = p
    plCover.style.setProperty('--cover', COVERS[p.cover])
    plCoverSm.style.setProperty('--cover', COVERS[p.cover])
    plName.textContent = p.name
    plDesc.textContent = p.desc + ' · ' + p.songIds.length + ' 首'
    plSongs.innerHTML = songListHtml(p.songIds, '这个歌单还是空的')
    return true
  }

  function renderMine() {
    mineSub.textContent = recent.length ? '最近播放 ' + recent.length + ' 首' : '还没有听过歌'
    likeCount.textContent = likes.length ? likes.length + ' 首' : ''
    likeSongs.innerHTML = songListHtml(likes, '还没有喜欢的音乐，在播放页点右上角的心')
    recentSongs.innerHTML = songListHtml(recent, '还没有播放记录')
  }

  function renderSheet() {
    sheetTitle.textContent = '当前播放 (' + state.queue.length + ')'
    sheetBody.innerHTML = songListHtml(state.queue, '播放列表是空的')
  }

  // 只改「正在播」的标记，不重建列表 —— 免得播放/暂停把列表滚动位置顶掉
  function refreshPlayingMarks() {
    var cur = current()
    var curId = cur ? cur.id : ''
    var rows = document.querySelectorAll('.song')

    for (var i = 0; i < rows.length; i++) {
      var on = rows[i].dataset.id === curId
      rows[i].classList.toggle('playing', on)
      rows[i].classList.toggle('paused', on && !state.playing)

      var idx = rows[i].querySelector('.song-idx')
      if (!idx) continue
      var hasBars = !!idx.querySelector('.bars')

      if (on && !hasBars) idx.innerHTML = '<span class="bars"><i></i><i></i><i></i></span>'
      else if (!on && hasBars) idx.textContent = idx.dataset.n || ''
    }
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
    discLabel.textContent = firstChar(song.title)
    pTitle.textContent = song.title
    pArtist.textContent = song.artist
    playerHeart.classList.toggle('liked', likes.indexOf(song.id) >= 0)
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

  // 换歌之后要刷的东西
  function onTrackChange() {
    updateMini()
    updatePlayer()
    refreshPlayingMarks()
    renderSheetIfOpen()
    if (state.view === 'mine') renderMine()
  }

  function renderSheetIfOpen() {
    if (sheet.classList.contains('show')) renderSheet()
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

    if (!song || !song.lrc) {
      lyricLines = []
      lyricEl.innerHTML = '<div class="lyric-empty">纯音乐，请欣赏</div>'
      return
    }

    lyricLines = parseLrc(song.lrc)
    lyricEl.innerHTML = '<div class="lyric-in">' + lyricLines.map(function (l) {
      return '<div class="lyric-line">' + (esc(l.text) || '&nbsp;') + '</div>'
    }).join('') + '</div>'

    var nodes = lyricEl.querySelectorAll('.lyric-line')
    for (var i = 0; i < lyricLines.length; i++) lyricLines[i].el = nodes[i]
    lyricEl.scrollTop = 0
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

  function playList(ids, startIndex, name) {
    if (!ids.length) return
    state.queue = ids.slice()
    state.queueName = name || ''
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

    pushRecent(song.id)
    onTrackChange()
    saveLast(true)
  }

  function togglePlay() {
    if (!state.queue.length) {
      playList(allIds(), 0, '全部歌曲')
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

    state.mode = MODES[(i + 1) % MODES.length].key
    store.set('mode', state.mode)
    updateModeBtn()
    toast(MODES[(i + 1) % MODES.length].name)
  }

  function toggleLike() {
    var song = current()
    if (!song) return

    var i = likes.indexOf(song.id)
    if (i >= 0) {
      likes.splice(i, 1)
      toast('已取消喜欢')
    } else {
      likes.unshift(song.id)
      toast('已加入我喜欢的音乐')
    }

    store.set('likes', likes)
    playerHeart.classList.toggle('liked', likes.indexOf(song.id) >= 0)
    if (state.view === 'mine') renderMine()
  }

  function pushRecent(id) {
    var i = recent.indexOf(id)
    if (i >= 0) recent.splice(i, 1)
    recent.unshift(id)
    if (recent.length > 50) recent.length = 50
    store.set('recent', recent)
  }

  // 记下「听到哪儿了」，下次打开能接着放（不自动播，等用户点）
  var lastSaveAt = 0

  function saveLast(force) {
    var song = current()
    if (!song) return

    var now = Date.now()
    if (!force && now - lastSaveAt < 4000) return
    lastSaveAt = now

    store.set('last', {
      id: song.id,
      index: state.index,
      queue: state.queue,
      time: audio.currentTime || 0
    })
  }

  // ==========================================================================
  // 路由
  // ==========================================================================

  function showView(name) {
    // 关掉播放页返回时也会走到这，同一个视图就别把列表滚回顶部了
    var changed = state.view !== name
    state.view = name

    ;['home', 'playlist', 'mine'].forEach(function (n) {
      $('#view-' + n).classList.toggle('active', n === name)
    })

    var tabs = document.querySelectorAll('.tab')
    for (var i = 0; i < tabs.length; i++) {
      // 歌单页算在首页那一支
      var on = tabs[i].dataset.tab === (name === 'playlist' ? 'home' : name)
      tabs[i].classList.toggle('active', on)
    }

    if (changed) viewsEl.scrollTop = 0
  }

  function onRoute() {
    var m = (location.hash || '#/home').match(/^#\/?([a-z]+)(?:\/([^?]+))?/)
    var name = m ? m[1] : 'home'
    var arg = m ? m[2] : null

    // 播放页是盖在当前视图上的浮层，路由到它时底下的页面不动
    if (name === 'player') {
      player.classList.add('show')
      return
    }

    player.classList.remove('show')
    setLyric(false)
    closeSheet()

    if (name === 'playlist' && renderPlaylist(arg)) showView('playlist')
    else if (name === 'mine') { renderMine(); showView('mine') }
    else { renderHome(); showView('home') }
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

  // ---------- 弹层 ----------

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

    if (ctx === 'home') ids = allIds()
    else if (ctx === 'pl') ids = currentPlaylist ? currentPlaylist.songIds : []
    else if (ctx === 'like') ids = likes.slice()
    else if (ctx === 'recent') ids = recent.slice()
    else ids = state.queue

    var i = ids.indexOf(row.dataset.id)
    if (i < 0) return

    // 点的就是当前队列里正在播的那首，那只是播放/暂停，不用重开
    if (i === state.index && state.queue.join() === ids.join()) {
      togglePlay()
      return
    }

    playList(ids, i, {
      home: '全部歌曲',
      pl: currentPlaylist ? currentPlaylist.name : '',
      like: '我喜欢的音乐',
      recent: '最近播放',
      queue: '当前播放'
    }[ctx] || '')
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

  plPlayAll.addEventListener('click', function () {
    if (!currentPlaylist) return
    playList(currentPlaylist.songIds, 0, currentPlaylist.name)
    toast('开始播放：' + currentPlaylist.name)
  })

  // 从首页点进来的，返回上一条历史；直接拿链接打开的就退回首页
  $('#plBack').addEventListener('click', function () {
    if (history.length > 1) history.back()
    else location.hash = '#/home'
  })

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
  // 列表里的时长要读音频元数据才知道，一次性探完存起来，之后直接读缓存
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
        var cells = document.querySelectorAll('.song[data-id="' + song.id + '"] .song-dur')
        for (var k = 0; k < cells.length; k++) cells[k].textContent = durOf(song.id)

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
    var last = store.get('last', null)

    if (last && last.queue && last.queue.length && songById(last.id)) {
      state.queue = last.queue.slice()
      state.queueName = '上次播放'
      state.index = Math.min(Math.max(last.index | 0, 0), state.queue.length - 1)

      audio.src = songById(state.queue[state.index]).url
      // 元数据没到之前设 currentTime 是无效的，等 loadedmetadata
      audio.addEventListener('loadedmetadata', function once() {
        audio.removeEventListener('loadedmetadata', once)
        audio.currentTime = last.time || 0
      })
    }

    onRoute()
    updateModeBtn()
    paintPlayIcons()
    updateMini()
    updatePlayer()
    refreshPlayingMarks()

    setTimeout(probeDurations, 600)
  }

  init()
})()
