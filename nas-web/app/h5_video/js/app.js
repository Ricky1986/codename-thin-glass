/**
 * 视频 H5 —— 抖音式的上下刷视频。
 *
 * 数据跟 app/videos.html 用的是同一个接口：/videos/list
 * （vb_file 里 uri 以 .mp4 结尾的条目，服务端已经排好序：推荐权重高的在前，剩下的新老混排）。
 *
 * 页面就是一条纵向滚动容器，翻页交给 CSS scroll-snap，当前是第几条用 IntersectionObserver 判断，
 * 自己不用算滚了多少。之所以不上 Vue，是因为整页只有"当前第几条"一个状态。
 *
 * 列表可能有几百条，全挂上 <video> 手机会直接卡死：只有当前条前后几条是真的 <video>，
 * 滚出这个窗口的会把 src 摘掉把缓冲还给系统，其余条只留一张 OSS 截帧当底图。
 */
(function () {
  'use strict'

  // 接口在后端(nas-php),得写全域名 —— 见 /config.js 的 API_BASE。
  // 不能省成相对地址:fetch('/videos/list') 里的 '/' 指的是本页所在的源,
  // 也就是 nas-web 这个静态站自己,它会去站里找一个叫 videos 的文件,404。
  var API = API_BASE + '/videos/list'
  var BEFORE = 1 // 当前条往前保留成真视频的条数
  var AFTER = 2  // 往后保留的条数；越大越吃内存，越小切下一条越容易转圈

  var $ = function (sel, root) { return (root || document).querySelector(sel) }
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)) }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
  }

  function pad2(n) { return n < 10 ? '0' + n : '' + n }

  function fmtDate(d, withTime) {
    var s = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate())
    if (withTime) s += ' ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds())
    return s
  }

  // 跟 app/videos.html 一个口径：有 event_time 就显示事件时间，否则显示上传时间
  function timeText(video) {
    var m = video.metadata || {}
    var et = parseInt(m.event_time, 10)
    if (!isNaN(et) && et > 0) return '事件时间 ' + fmtDate(new Date(et * 1000), false)

    var ca = parseInt(m.create_at, 10)
    return isNaN(ca) ? '' : '上传 ' + fmtDate(new Date(ca * 1000), true)
  }

  // 阿里云 OSS 的截帧，取第 1 秒那一帧当底图；不是 OSS 的话这个参数一般会被忽略，取不到就黑着
  function snapshot(uri) {
    uri = uri || ''
    if (!uri) return ''
    return uri + (uri.indexOf('?') < 0 ? '?' : '&') + 'x-oss-process=video/snapshot,t_1000,m_fast'
  }

  // ---------- 元素 ----------
  var feed = $('#feed')
  var rail = $('#rail')
  var hint = $('#hint')
  var bigPlay = $('#bigPlay')
  var btnSound = $('#btnSound')
  var soundUse = $('#soundUse')
  var boot = $('#boot')
  var bootText = $('#bootText')
  var bootRetry = $('#bootRetry')

  // ---------- 状态 ----------
  var list = []   // /videos/list 的结果
  var items = []  // 每一条的 .item 元素
  var vids = []   // 每一条里的 <video>，用到才建，稀疏数组
  var index = -1  // 当前是第几条
  var current = null // 当前那个 <video>，用来暂停/播放
  var muted = false
  var winLo = 0   // 当前挂了 <video> 的区间
  var winHi = -1

  var io = new IntersectionObserver(onIntersect, { root: feed, threshold: 0.6 })

  // ---------- 取数据 ----------
  function load() {
    boot.classList.remove('error')
    boot.hidden = false
    bootText.textContent = '加载中…'
    bootRetry.hidden = true
    rail.hidden = true

    fetch(API, { credentials: 'same-origin' })
      .then(function (r) { return r.json() })
      .then(function (res) {
        if (!res || res.code !== 200 || !res.data || !res.data.length) throw new Error('没有视频')
        list = res.data
        build()
      })
      .catch(function (e) {
        boot.classList.add('error')
        bootText.textContent = '加载失败：' + ((e && e.message) || e)
        bootRetry.hidden = false
      })
  }

  function build() {
    var html = ''

    for (var i = 0; i < list.length; i++) {
      var video = list[i] || {}
      var m = video.metadata || {}
      var time = timeText(video)

      html += '<div class="item" data-i="' + i + '">'
        + '<img class="bg" loading="lazy" alt="" src="' + esc(snapshot(video.uri)) + '">'
        + '<div class="stage"></div>'
        + '<div class="ov">'
        + (m.author ? '<div class="author">@' + esc(m.author) + '</div>' : '')
        + (time ? '<div class="date">' + time + '</div>' : '')
        + (video.title ? '<div class="desc">' + esc(video.title) + '</div>' : '')
        + '</div>'
        + '<div class="bar"><i></i></div>'
        + '</div>'
    }

    feed.innerHTML = html

    items = $$('.item', feed)
    vids = new Array(items.length)
    winLo = 0
    winHi = -1

    $$('.bg', feed).forEach(function (el) {
      // 截帧取不到（不是 OSS，或者那条视频还没转码）就把图撤了，别留个碎图标
      el.addEventListener('error', function () { el.removeAttribute('src') })
      // 命中缓存时错误可能发生在挂监听之前，补一刀
      if (el.complete && el.naturalWidth === 0) el.removeAttribute('src')
    })

    items.forEach(function (el) { io.observe(el) })

    boot.hidden = true
    rail.hidden = false
  }

  // ---------- 翻到第几条 ----------
  function onIntersect(entries) {
    var best = null

    for (var i = 0; i < entries.length; i++) {
      var e = entries[i]
      if (!e.isIntersecting) continue
      if (!best || e.intersectionRatio > best.intersectionRatio) best = e
    }

    if (!best) return

    var i = +best.target.dataset.i
    if (i === index) return
    activate(i)
  }

  function activate(i) {
    // 先把 current 指到新的一条，再暂停上一条：上一条弹出的 pause 事件
    // 就不会被当成"当前这条停了"，大播放键不会闪
    var v = mount(i)
    var prev = current
    current = v
    index = i
    if (prev && prev !== v) prev.pause()

    // 窗口外的把 src 摘掉
    var lo = Math.max(0, i - BEFORE)
    var hi = Math.min(list.length - 1, i + AFTER)
    for (var k = winLo; k <= winHi; k++) {
      if (k < lo || k > hi) unmount(k)
    }
    for (var k = lo; k <= hi; k++) {
      if (k < winLo || k > winHi) mount(k)
    }
    winLo = lo
    winHi = hi

    // 刚切过来时先别亮大播放键：那会儿它只是还没开始播，不是"暂停了"，
    // 后面播起来/被暂停都会自己走 play/pause 事件
    bigPlay.hidden = true

    var bar = $('.bar i', items[i])
    if (bar) bar.style.width = '0%'

    play(current)
  }

  function go(i) {
    if (i < 0 || i >= items.length) return
    // 每条正好一屏高，直接算位置比 scrollIntoView 稳
    feed.scrollTo({ top: i * feed.clientHeight, behavior: 'smooth' })
  }

  // ---------- 视频的挂载 / 卸载 ----------
  function mount(i) {
    var v = vids[i]

    if (!v) {
      v = document.createElement('video')
      v.className = 'v'
      v.loop = true
      v.muted = muted
      v.setAttribute('playsinline', '')
      v.setAttribute('webkit-playsinline', '')
      v.setAttribute('preload', 'auto')
      v.addEventListener('timeupdate', onTimeUpdate)
      v.addEventListener('play', onPlayState)
      v.addEventListener('pause', onPlayState)
      vids[i] = v
      $('.stage', items[i]).appendChild(v)
    }

    if (v.dataset.on === '1') return v
    v.dataset.on = '1'
    v.classList.remove('is-off')
    v.src = list[i].uri

    return v
  }

  function unmount(i) {
    var v = vids[i]
    if (!v || v.dataset.on !== '1') return

    v.dataset.on = '0'
    v.pause()
    v.classList.add('is-off')
    // 光 pause 不清缓冲，刷上百条内存就下不来了，得把 src 摘掉再 load 一次
    v.removeAttribute('src')
    v.load()
  }

  function onTimeUpdate(e) {
    var v = e.currentTarget
    if (v !== current || !v.duration) return

    var bar = $('.bar i', items[index])
    if (bar) bar.style.width = (v.currentTime / v.duration * 100) + '%'
  }

  function onPlayState(e) {
    if (e.currentTarget !== current) return
    bigPlay.hidden = !current.paused
  }

  // ---------- 播放 ----------
  function play(v) {
    if (!v) return

    v.muted = muted

    var p = v.play()
    if (!p || !p.catch) return

    p.catch(function () {
      // 静音都播不动就没办法了，亮个大播放键让用户自己点
      if (v.muted) {
        if (v === current) bigPlay.hidden = false
        return
      }

      // 带声音的自动播放会被浏览器拦下：先静音播起来，再提示点一下开声音
      muted = true
      syncSound()
      v.muted = true

      var q = v.play()
      if (v === current) hint.hidden = false
      if (q && q.catch) q.catch(function () {
        if (v === current) bigPlay.hidden = false
      })
    })
  }

  function syncSound() {
    for (var i = 0; i < vids.length; i++) {
      if (vids[i]) vids[i].muted = muted
    }
    soundUse.setAttribute('href', muted ? '#i-sound-off' : '#i-sound-on')
  }

  // ---------- 交互 ----------
  // 点了任意一处，浏览器就允许带声音播了
  function unmute() {
    if (!muted) return
    muted = false
    syncSound()
    hint.hidden = true
    play(current)
  }

  btnSound.addEventListener('click', function () {
    muted = !muted
    syncSound()
    if (!muted) {
      hint.hidden = true
      play(current)
    }
  })

  hint.addEventListener('click', unmute)
  bootRetry.addEventListener('click', load)

  // 点画面暂停 / 继续
  feed.addEventListener('click', function () {
    if (!current) return
    if (current.paused) play(current)
    else current.pause()
  })

  // 桌面上用上下键翻，触屏不用管
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'PageDown') {
      e.preventDefault()
      go(index + 1)
    } else if (e.key === 'ArrowUp' || e.key === 'PageUp') {
      e.preventDefault()
      go(index - 1)
    }
  })

  // 切到后台就停，回来接着播
  document.addEventListener('visibilitychange', function () {
    if (!current) return
    if (document.hidden) current.pause()
    else play(current)
  })

  load()
})()
