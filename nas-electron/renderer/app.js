/* ============================================================
   微信桌面版风格 —— 界面原型
   会话、联系人、图片都是写死的假数据，不连后端。
   例外是「文件」页：通过 preload 暴露的 nasAPI.files 调主进程搜索本机磁盘。
   ============================================================ */

const $ = (s, r = document) => r.querySelector(s)
const $$ = (s, r = document) => [...r.querySelectorAll(s)]
const isElectron = !!window.nasAPI

const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[c]))

const icon = (id, cls = 'ico') => `<svg class="${cls}"><use href="#${id}"/></svg>`

const ME = 'Ricky C.'

/* ===== 头像 ===== */

const AVATAR_ICON = {
  pay: 'i-pay',
  service: 'i-spark',
  official: 'i-official',
  mail: 'i-mail',
  file: 'i-filebox',
  bird: 'i-bird-mascot',
  photo: 'i-portrait',
  ledger: 'i-ledger',
}

function avHTML(key) {
  if (!key) return ''
  if (key === 'me') return `<span class="av av-me">${ME}</span>`
  if (key === 'love') return `<span class="av av-love"><b>爱</b></span>`
  return `<span class="av av-${key}"><svg><use href="#${AVATAR_ICON[key]}"/></svg></span>`
}

/* ===== 假数据 ===== */

const NOTE = {
  id: 'note',
  name: '笔记',
  avatar: null,
  messages: [
    { type: 'images', dir: 'out', noAvatar: true, arts: ['a', 'b', 'c', 'd'] },
    { type: 'shot', dir: 'out', shot: 'spring' },
    { type: 'shot', dir: 'out', shot: 'punks' },
  ],
}

const CHATS = [
  {
    id: 'wxpay', name: '微信支付', time: '18:06', preview: '已支付¥12.80',
    avatar: 'pay', unread: true, muted: true,
    messages: [
      { type: 'time', text: '今天 18:06' },
      { type: 'pay', dir: 'in', amount: '12.80', merchant: '7-ELEVEN 便利店', payTime: '2026-09-18 18:06' },
    ],
  },
  {
    id: 'service', name: '服务号', time: '17:47', preview: '美的官方：美的美享家全屋智能家电...',
    avatar: 'service', unread: true,
    messages: [
      { type: 'time', text: '今天 17:47' },
      { type: 'text', dir: 'in', text: '美的官方：美的美享家全屋智能家电焕新季，以旧换新最高补贴 20%，点击查看活动详情。' },
      { type: 'text', dir: 'in', text: '「美的美享家」小程序已更新，欢迎体验。' },
    ],
  },
  {
    id: 'official', name: '公众号', time: '17:32', preview: '[22条] 启明星辰集团：中国安全服务...',
    avatar: 'official', unread: true,
    messages: [
      { type: 'time', text: '今天 17:32' },
      { type: 'text', dir: 'in', text: '[22条] 启明星辰集团：中国安全服务市场持续增长，云安全与数据安全成为新的增长引擎。' },
    ],
  },
  {
    id: 'qqmail', name: 'QQ邮箱提醒', time: '16:28', preview: "Kohl's: Enjoy an extra 25% off...",
    avatar: 'mail', unread: true, muted: true,
    messages: [
      { type: 'time', text: '今天 16:28' },
      { type: 'text', dir: 'in', text: "Kohl's: Enjoy an extra 25% off your next purchase. Valid through Sunday." },
    ],
  },
  {
    id: 'filehelper', name: '文件传输助手', time: '', preview: '',
    avatar: 'file',
    messages: [
      { type: 'time', text: '今天 14:20' },
      { type: 'file', dir: 'out', name: '素材包_2026Q3.zip', size: '4.7 GB' },
      { type: 'file', dir: 'out', name: '产品路线图.pdf', size: '3.2 MB' },
      { type: 'text', dir: 'out', text: '晚上回家记得同步到 NAS。' },
    ],
  },
  {
    id: 'bird', name: '小啄-维修', time: '09:57', preview: '[图片]',
    avatar: 'bird', tag: '@啄木鸟家庭维修', muted: true,
    messages: [
      { type: 'time', text: '今天 09:57' },
      { type: 'text', dir: 'in', text: '您好，我是啄木鸟家庭维修的客服小啄，请问有什么可以帮您？' },
      { type: 'text', dir: 'in', text: '师傅会在上门前 30 分钟电话联系您，请保持手机畅通。' },
    ],
  },
  {
    id: 'family', name: '张永和 包头', time: '05:07', preview: '亲爱的家人早上好！☀️...',
    avatar: 'love', muted: true,
    messages: [
      { type: 'time', text: '今天 05:07' },
      { type: 'text', dir: 'in', text: '亲爱的家人早上好！☀️ 记得吃早饭～' },
    ],
  },
  {
    id: 'liranran', name: '李冉冉', time: '昨天 16:04', preview: '[图片]',
    avatar: 'photo', tag: '@小米', muted: true,
    messages: [
      { type: 'time', text: '昨天 16:04' },
      { type: 'images', dir: 'in', arts: ['c', 'd'] },
    ],
  },
  {
    id: 'ledger', name: '可类云记账', time: '昨天 14:56', preview: '今日支出 ¥36.00',
    avatar: 'ledger', mini: true,
    messages: [
      { type: 'time', text: '昨天 14:56' },
      { type: 'text', dir: 'in', text: '今日支出 ¥36.00\n餐饮 · 午餐' },
    ],
  },
]

const CONTACTS = [
  { group: 'A', items: [{ name: '阿杰', color: '#5b7fb5' }, { name: '安然', color: '#7b6bb0' }] },
  { group: 'L', items: [{ name: '李冉冉', color: '#c06a7a' }, { name: '林晚', color: '#4f8f80' }] },
  { group: 'X', items: [{ name: '小啄', color: '#d08a3e' }, { name: '徐一', color: '#5f7fb0' }] },
  { group: 'Z', items: [{ name: '张永和', color: '#a0544e' }, { name: '周周', color: '#6d8a4f' }] },
]

const FAVS = [
  { title: 'Spring Flowers 设计参考', meta: '图片 · 2 项', art: 'art-spring' },
  { title: 'Crypto Punks Legacy', meta: '链接 · 今天', art: 'art-d' },
  { title: '产品路线图.pdf', meta: '文件 · 3.2 MB', icon: 'i-file' },
]

const DISCOVER = [
  { name: '朋友圈', icon: 'i-compass', color: '#3e9d5c', badge: '3' },
  { name: '视频号', icon: 'i-play', color: '#e0703f' },
  { name: '直播', icon: 'i-live', color: '#d24b4b' },
  { name: '扫一扫', icon: 'i-scan', color: '#3f7fd0' },
  { name: '搜一搜', icon: 'i-search', color: '#4a7fd0' },
  { name: '小程序', icon: 'i-grid', color: '#7a5fd0' },
  { name: '游戏', icon: 'i-game', color: '#3e9d5c' },
]

const VIEW_TITLE = { contacts: '通讯录', fav: '收藏', discover: '发现' }

/* ===== 状态 ===== */

const state = {
  view: 'chats',
  activeId: 'note',
  search: '',
}

/* ===== 会话列表 ===== */

function convAvatar(c) {
  return `<span class="av-wrap">${avHTML(c.avatar)}${c.unread ? '<i class="badge"></i>' : ''}</span>`
}

function convHTML(c) {
  const active = state.view === 'chats' && c.id === state.activeId
  return `<div class="conv ${active ? 'active' : ''}" data-id="${c.id}">
    ${convAvatar(c)}
    <div class="conv-main">
      <div class="conv-top">
        <span class="conv-name">${esc(c.name)}</span>
        ${c.tag ? `<span class="conv-tag">${esc(c.tag)}</span>` : ''}
        ${c.mini ? `<span class="conv-mini">${icon('i-grid')}</span>` : ''}
        <span class="conv-time">${esc(c.time || '')}</span>
      </div>
      <div class="conv-bottom">
        <span class="conv-preview">${esc(c.preview || '')}</span>
        ${c.muted ? icon('i-mute', 'ico mute-ico') : ''}
      </div>
    </div>
  </div>`
}

function contactHTML(c) {
  return `<div class="contact" data-name="${esc(c.name)}">
    <span class="av av-init" style="--c:${c.color}">${esc(c.name[0])}</span>
    <span class="contact-name">${esc(c.name)}</span>
  </div>`
}

function favHTML(f) {
  const thumb = f.art
    ? `<div class="fav-thumb ${f.art}"></div>`
    : `<div class="fav-thumb">${icon(f.icon)}</div>`
  return `<div class="fav-row" data-name="${esc(f.title)}">
    ${thumb}
    <div class="fav-main"><b>${esc(f.title)}</b><span>${esc(f.meta)}</span></div>
  </div>`
}

function discHTML(d) {
  return `<div class="disc-row" data-name="${esc(d.name)}">
    <span class="disc-ico" style="--c:${d.color}">${icon(d.icon)}</span>
    <span class="disc-name">${esc(d.name)}</span>
    ${d.badge ? `<span class="disc-badge">${d.badge}</span>` : ''}
    <span class="disc-chev">${icon('i-chevron-right')}</span>
  </div>`
}

function renderSide() {
  const body = $('#side-body')
  const q = state.search.trim().toLowerCase()

  if (state.view === 'chats') {
    const list = CHATS.filter((c) => !q || `${c.name} ${c.preview}`.toLowerCase().includes(q))
    body.innerHTML = list.length ? list.map(convHTML).join('') : '<div class="side-empty">无搜索结果</div>'
    return
  }

  if (state.view === 'contacts') {
    const groups = CONTACTS
      .map((g) => ({ ...g, items: g.items.filter((c) => !q || c.name.toLowerCase().includes(q)) }))
      .filter((g) => g.items.length)
    body.innerHTML = groups.length
      ? groups.map((g) => `<div class="sec-label">${g.group}</div>${g.items.map(contactHTML).join('')}`).join('')
      : '<div class="side-empty">无搜索结果</div>'
    return
  }

  if (state.view === 'fav') {
    const list = FAVS.filter((f) => !q || f.title.toLowerCase().includes(q))
    body.innerHTML = list.length ? list.map(favHTML).join('') : '<div class="side-empty">无搜索结果</div>'
    return
  }

  const list = DISCOVER.filter((d) => !q || d.name.toLowerCase().includes(q))
  body.innerHTML = list.length ? list.map(discHTML).join('') : '<div class="side-empty">无搜索结果</div>'
}

/* ===== 消息 ===== */

function springShotHTML() {
  return `<div class="shot spring shot-spring" data-open="shot">
    <div class="s-nav">
      <span class="s-brand">CryptoPunks</span>
      <span class="s-links"><span>HOME</span><span>ABOUT</span><span>EXPLORE</span></span>
      <span class="s-connect">CONNECT</span>
    </div>
    <div class="s-body">
      <div class="s-photo art-spring"></div>
      <div class="s-info">
        <span class="s-kicker">LIMITED EDITION</span>
        <div class="s-title">Spring Flowers</div>
        <div class="s-author"><i></i><span>0x7a3f...9f4c</span></div>
        <div class="s-price">0.01 <small>ETH</small></div>
        <div class="s-sub">ENDS IN 22H 41M</div>
        <div class="s-actions"><span>BUY NOW</span><span>VIEW</span></div>
        <div class="s-desc">Each piece is a unique digital artwork minted on-chain. 1 of 1 edition.</div>
      </div>
    </div>
  </div>`
}

function punksShotHTML() {
  return `<div class="shot punks shot-punks" data-open="shot">
    <div class="s-nav">
      <span class="s-brand">Crypto Punks</span>
      <span class="s-links"><span>HOME</span><span>ITEMS</span><span>ACTIVITY</span></span>
      <span class="s-connect">CONNECT</span>
    </div>
    <div class="p-hero">
      <div class="p-hero-art"></div>
      <div class="p-hero-txt">
        <h4>Crypto Punks Legacy</h4>
        <span>COLLECTION · 10,000 ITEMS</span>
      </div>
    </div>
    <div class="p-stats">
      <div class="p-stat"><span>FLOOR</span><b>24.5 ETH</b></div>
      <div class="p-stat"><span>VOLUME</span><b>1.2M ETH</b></div>
      <div class="p-stat"><span>OWNERS</span><b>3,842</b></div>
    </div>
    <div class="p-grid">
      <figure><div class="p-face portrait p1"></div><figcaption>Portrait of a Lady</figcaption></figure>
      <figure><div class="p-face portrait p2"></div><figcaption>Portrait of a Woman</figcaption></figure>
      <figure><div class="p-face portrait p3"></div><figcaption>Portrait of a Woman</figcaption></figure>
      <figure><div class="p-face portrait p4"></div><figcaption>Portrait of a Young Lady</figcaption></figure>
    </div>
  </div>`
}

function fileHTML(m) {
  return `<div class="file-card">
    <span class="file-ico">${icon('i-file')}</span>
    <div class="file-meta"><b>${esc(m.name)}</b><span>${esc(m.size)}</span></div>
    <button class="file-dl" data-download title="下载">${icon('i-download')}</button>
  </div>`
}

function payHTML(m) {
  return `<div class="pay-card">
    <div class="pay-head">${icon('i-check')}微信支付</div>
    <div class="pay-amt">¥${esc(m.amount)}</div>
    <div class="pay-row"><span>收款方</span><span>${esc(m.merchant)}</span></div>
    <div class="pay-row"><span>支付时间</span><span>${esc(m.payTime)}</span></div>
  </div>`
}

function messageHTML(m, chat) {
  if (m.type === 'time') {
    return `<div class="msg-time">${esc(m.text)}</div>`
  }

  const out = m.dir === 'out'
  let body = ''

  if (m.type === 'text') {
    body = `<div class="bubble ${out ? 'out' : 'in'}">${esc(m.text).replace(/\n/g, '<br>')}</div>`
  } else if (m.type === 'images') {
    body = `<div class="msg-images">${m.arts
      .map((a) => `<span class="thumb ${a} art-${a}" data-open="thumb"></span>`)
      .join('')}</div>`
  } else if (m.type === 'shot') {
    body = m.shot === 'spring' ? springShotHTML() : punksShotHTML()
  } else if (m.type === 'file') {
    body = fileHTML(m)
  } else if (m.type === 'pay') {
    body = payHTML(m)
  }

  const av = m.noAvatar ? '' : avHTML(out ? 'me' : chat.avatar)
  const classes = ['msg', out ? 'out' : 'in', m.noAvatar ? 'no-avatar' : ''].filter(Boolean).join(' ')

  return `<div class="${classes}">${out ? body + av : av + body}</div>`
}

function activeChat() {
  if (state.activeId === 'note') return NOTE
  return CHATS.find((c) => c.id === state.activeId) || NOTE
}

function renderMessages() {
  const box = $('#msgs')
  box.classList.remove('no-chat')
  box.innerHTML = activeChat().messages.map((m) => messageHTML(m, activeChat())).join('')
}

function renderPaneEmpty(view) {
  const data = {
    contacts: { icon: 'i-contacts', title: '通讯录', hint: '选择联系人查看详情' },
    fav: { icon: 'i-box', title: '收藏', hint: '收藏的内容会显示在这里' },
    discover: { icon: 'i-compass', title: '发现', hint: '朋友圈、视频号、小程序都在这里' },
  }[view]

  const box = $('#msgs')
  box.classList.add('no-chat')
  box.innerHTML = `<div class="pane-empty">
    <span class="pe-ico">${icon(data.icon)}</span>
    <b>${data.title}</b>
    <span>${data.hint}</span>
  </div>`
}

/* ===== 视图切换 ===== */

function paintRail() {
  $$('.rail-btn[data-view]').forEach((b) => b.classList.toggle('active', b.dataset.view === state.view))
}

function setView(view) {
  if (state.view === view) return
  state.view = view
  state.search = ''
  $('#search').value = ''

  paintRail()

  const isFiles = view === 'files'
  const isPhotos = view === 'photos'
  $('.side').hidden = isFiles || isPhotos
  $('.chat').hidden = isFiles || isPhotos
  $('#files').hidden = !isFiles
  $('#photos').hidden = !isPhotos

  if (isFiles) {
    renderFilesBody()
    renderFilesStatus()
    $('#files-q').focus()
    return
  }

  if (isPhotos) {
    enterPhotos()
    return
  }

  const chats = view === 'chats'
  $('.chat').classList.toggle('no-chat', !chats)
  $('#chat-title').textContent = chats ? activeChat().name : VIEW_TITLE[view]

  renderSide()

  if (chats) {
    renderMessages()
    $('#side-body').scrollTop = 0
  } else {
    renderPaneEmpty(view)
  }
}

function openChat(id) {
  state.activeId = id

  const chat = CHATS.find((c) => c.id === id)
  if (chat) chat.unread = false

  if (state.view !== 'chats') {
    state.view = 'chats'
    paintRail()
    $('.side').hidden = false
    $('.chat').hidden = false
    $('#files').hidden = true
    $('#photos').hidden = true
    $('.chat').classList.remove('no-chat')
  }

  if (state.search) {
    state.search = ''
    $('#search').value = ''
    renderSide()
  } else {
    $$('.conv').forEach((el) => el.classList.toggle('active', el.dataset.id === id))
    const row = $(`.conv[data-id="${id}"]`)
    const badge = row && row.querySelector('.badge')
    if (badge) badge.remove()
  }

  $('#chat-title').textContent = activeChat().name
  renderMessages()

  const box = $('#msgs')
  box.scrollTop = box.scrollHeight
}

/* ===== 本机文件搜索 ===== */

const fileState = {
  query: '',
  results: [],
  selected: -1,
  searching: false,
  status: null,
  seq: 0,
  // key: null 表示保持搜索排名；点击表头后按 name / path / size / mtime 排序
  sort: { key: null, dir: 'asc' },
}

const filesQ = $('#files-q')
const filesBody = $('#files-body')
const filesStatusEl = $('#files-status')

function fmtSize(n) {
  if (n == null) return ''
  if (n < 1024) return `${n} B`
  const units = ['KB', 'MB', 'GB', 'TB']
  let v = n / 1024
  let i = 0
  while (v >= 1024 && i < units.length - 1) {
    v /= 1024
    i++
  }
  return `${v >= 100 ? v.toFixed(0) : v.toFixed(1)} ${units[i]}`
}

function fmtTime(ms) {
  if (!ms) return ''
  const d = new Date(ms)
  const p = (x) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}`
}

function queryRegs(q) {
  return q.trim().split(/\s+/).filter(Boolean).map((t) => {
    const src = t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
      .replace(/\\\*/g, '.*')
      .replace(/\\\?/g, '.')
    // 与后端一致：含通配符的词匹配整个文件名
    return new RegExp(/[*?]/.test(t) ? `^${src}$` : src, 'gi')
  })
}

// 把命中的片段包成 <mark>，其余部分先转义
function highlight(text, regs) {
  const marks = []
  for (const re of regs) {
    re.lastIndex = 0
    let m
    while ((m = re.exec(text))) {
      if (!m[0]) {
        re.lastIndex++
        continue
      }
      marks.push([m.index, m.index + m[0].length])
    }
  }

  if (!marks.length) return esc(text)
  marks.sort((a, b) => a[0] - b[0])

  let html = ''
  let pos = 0
  for (const [start, end] of marks) {
    if (start < pos) continue
    html += esc(text.slice(pos, start)) + `<mark>${esc(text.slice(start, end))}</mark>`
    pos = end
  }
  return html + esc(text.slice(pos))
}

function filesEmpty(title, hint) {
  return `<div class="files-empty"><div class="pane-empty">
    <span class="pe-ico">${icon('i-folder')}</span>
    <b>${esc(title)}</b>
    <span>${esc(hint)}</span>
  </div></div>`
}

function parentPath(p) {
  const i = Math.max(p.lastIndexOf('\\'), p.lastIndexOf('/'))
  return i > 0 ? p.slice(0, i) : p
}

function fileRowHTML(r, i, regs) {
  const dir = r.dir || parentPath(r.path)
  return `<div class="frow ${i === fileState.selected ? 'sel' : ''}" data-i="${i}" title="${esc(r.path)}">
    <span class="frow-ico ${r.isDir ? 'is-dir' : ''}">${icon(r.isDir ? 'i-folder' : 'i-file')}</span>
    <div class="frow-name" title="${esc(r.name)}">${highlight(r.name, regs)}</div>
    <div class="frow-path" title="${esc(r.path)}">${esc(dir)}</div>
    <span class="frow-size">${r.isDir ? '文件夹' : fmtSize(r.size)}</span>
    <span class="frow-date">${fmtTime(r.mtime)}</span>
    <button class="frow-reveal" data-reveal="${esc(r.path)}" title="在资源管理器中显示">${icon('i-locate')}</button>
  </div>`
}

const filesCollator = new Intl.Collator('zh-CN', { numeric: true, sensitivity: 'base' })

function fileSortValue(r, key) {
  if (key === 'name') return r.name
  if (key === 'path') return r.dir || parentPath(r.path)
  if (key === 'size') return r.isDir ? null : (r.size == null ? null : r.size)
  return r.mtime == null ? null : r.mtime
}

// 原地排序 fileState.results（选中项按新顺序失效，调用前重置）
function applyFileSort() {
  const { key, dir } = fileState.sort
  if (!key) return

  const sign = dir === 'desc' ? -1 : 1
  const byName = (a, b) => filesCollator.compare(a.name, b.name) || filesCollator.compare(a.path, b.path)

  fileState.results.sort((a, b) => {
    if (key === 'size' || key === 'mtime') {
      const va = fileSortValue(a, key)
      const vb = fileSortValue(b, key)
      // 大小 / 时间未知的条目始终排在最后
      if (va == null && vb == null) return byName(a, b)
      if (va == null) return 1
      if (vb == null) return -1
      const c = va - vb
      return c !== 0 ? c * sign : byName(a, b)
    }

    const va = fileSortValue(a, key)
    const vb = fileSortValue(b, key)
    const c = filesCollator.compare(va, vb)
    return c !== 0 ? c * sign : byName(a, b)
  })
}

function toggleFileSort(key) {
  const sort = fileState.sort
  if (sort.key === key) {
    sort.dir = sort.dir === 'asc' ? 'desc' : 'asc'
  } else {
    sort.key = key
    // 名称 / 路径默认升序，大小 / 时间默认降序（大的、新的在前）
    sort.dir = key === 'size' || key === 'mtime' ? 'desc' : 'asc'
  }

  fileState.selected = -1
  applyFileSort()
  renderFilesBody()
  filesBody.scrollTop = 0
}

function filesColHeadHTML() {
  const { key, dir } = fileState.sort
  const mark = (k) => `<i class="sort-mark">${key === k ? (dir === 'asc' ? '↑' : '↓') : ''}</i>`
  return `<div class="files-col-head">
    <span></span>
    <button class="col-sort" data-sort="name">名称${mark('name')}</button>
    <button class="col-sort" data-sort="path">路径${mark('path')}</button>
    <button class="col-sort col-num" data-sort="size">大小${mark('size')}</button>
    <button class="col-sort col-num" data-sort="mtime">修改时间${mark('mtime')}</button>
    <span></span>
  </div>`
}

function renderFilesBody() {
  if (!isElectron) {
    filesBody.innerHTML = filesEmpty('仅桌面端可用', '文件搜索需要在 nas-electron 中运行')
    return
  }

  const q = fileState.query.trim()
  if (!q) {
    filesBody.innerHTML = filesEmpty('搜索这台电脑上的所有文件', '支持通配符，例如 *.pdf；↑↓ 选择，回车打开')
    return
  }

  if (!fileState.results.length) {
    filesBody.innerHTML = `<div class="files-tip">${fileState.searching ? '搜索中…' : '没有找到匹配的文件'}</div>`
    return
  }

  const regs = queryRegs(q)
  filesBody.innerHTML = filesColHeadHTML()
    + fileState.results.map((r, i) => fileRowHTML(r, i, regs)).join('')
}

function renderFilesStatus() {
  if (!isElectron) {
    filesStatusEl.textContent = ''
    return
  }

  const s = fileState.status
  if (!s) {
    filesStatusEl.textContent = '正在读取索引…'
    return
  }

  const fmt = (n) => (n || 0).toLocaleString('zh-CN')

  if (s.scanning) {
    const drives = (s.drives || []).map((d) => d.slice(0, 1)).join(' ')
    filesStatusEl.innerHTML = `<span class="fs-dot"></span>正在索引 ${esc(drives)} · 已发现 <b>${fmt(s.scanned)}</b> 项`
    return
  }

  const time = s.builtAt
    ? new Date(s.builtAt).toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })
    : '—'
  filesStatusEl.innerHTML = `已索引 <b>${fmt(s.files)}</b> 个文件、<b>${fmt(s.dirs)}</b> 个文件夹 · ${esc(time)}`
}

let searchBusy = false
let searchPending = null

// 不设防抖：立刻搜；如果上一次还没回来，只记住最新的一次，回来后再补发
function scheduleFileSearch() {
  requestFileSearch(fileState.query)
}

async function requestFileSearch(q) {
  if (!isElectron) return

  if (searchBusy) {
    searchPending = q
    return
  }

  searchBusy = true
  fileState.searching = true
  const seq = ++fileState.seq

  try {
    const res = await window.nasAPI.files.search(q)
    if (seq === fileState.seq && q === fileState.query) {
      fileState.results = q.trim() ? (res.results || []) : []
      if (fileState.selected >= fileState.results.length) fileState.selected = -1
      applyFileSort()
      if (res.status) fileState.status = res.status
      fileState.searching = false
      renderFilesBody()
      renderFilesStatus()
      loadFileStats(seq, q)
    }
  } catch {
    if (seq === fileState.seq && q === fileState.query) {
      fileState.results = []
      fileState.searching = false
      renderFilesBody()
    }
  }

  searchBusy = false

  if (searchPending !== null) {
    const next = searchPending
    searchPending = null
    if (next !== q) requestFileSearch(next)
  }
}

// 结果先显示，大小 / 修改时间异步补上（只改单元格，不重建列表，保住滚动位置）
async function loadFileStats(seq, q) {
  const paths = fileState.results.map((r) => r.path)
  if (!paths.length) return

  try {
    const stats = await window.nasAPI.files.stat(paths)
    if (seq !== fileState.seq || q !== fileState.query) return
    if (!Array.isArray(stats)) return

    const rows = $$('.frow', filesBody)
    for (let i = 0; i < stats.length; i++) {
      const r = fileState.results[i]
      const row = rows[i]
      if (!r || !row) continue

      r.size = stats[i].size
      r.mtime = stats[i].mtime

      const sizeEl = $('.frow-size', row)
      const dateEl = $('.frow-date', row)
      if (sizeEl && !r.isDir) sizeEl.textContent = fmtSize(r.size)
      if (dateEl) dateEl.textContent = fmtTime(r.mtime)
    }

    // 按大小 / 时间排序时，拿到 stat 后需要重新排一次
    const key = fileState.sort.key
    if (key === 'size' || key === 'mtime') {
      const selectedPath = fileState.selected >= 0
        ? (fileState.results[fileState.selected] || {}).path
        : null
      applyFileSort()
      fileState.selected = selectedPath
        ? fileState.results.findIndex((r) => r.path === selectedPath)
        : -1
      renderFilesBody()
    }
  } catch {
    // 拿不到大小 / 时间就不显示
  }
}

function selectFileRow(i) {
  if (!fileState.results.length) return

  fileState.selected = Math.max(0, Math.min(i, fileState.results.length - 1))
  $$('.frow', filesBody).forEach((el, idx) => el.classList.toggle('sel', idx === fileState.selected))

  const row = $(`.frow[data-i="${fileState.selected}"]`, filesBody)
  if (row) row.scrollIntoView({ block: 'nearest' })
}

function moveFileSelection(delta) {
  if (!fileState.results.length) return
  if (fileState.selected < 0) {
    selectFileRow(delta > 0 ? 0 : fileState.results.length - 1)
    return
  }
  selectFileRow(fileState.selected + delta)
}

function openFilePath(p) {
  if (!isElectron) return
  window.nasAPI.files.open(p).then((err) => {
    if (err) toast(`无法打开：${err}`)
  })
}

function clearFileSearch() {
  filesQ.value = ''
  fileState.query = ''
  fileState.results = []
  fileState.selected = -1
  fileState.searching = false
  fileState.seq++
  searchPending = null
  $('#files-clear').hidden = true
  renderFilesBody()
  filesQ.focus()
}

filesQ.addEventListener('input', () => {
  fileState.query = filesQ.value
  fileState.selected = -1
  $('#files-clear').hidden = !filesQ.value

  if (!filesQ.value.trim()) {
    fileState.results = []
    fileState.searching = false
    fileState.seq++
    searchPending = null
    renderFilesBody()
    return
  } else if (!fileState.results.length) {
    fileState.searching = true
    renderFilesBody()
  }

  scheduleFileSearch()
})

filesQ.addEventListener('keydown', (e) => {
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    moveFileSelection(1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    moveFileSelection(-1)
  } else if (e.key === 'Enter') {
    e.preventDefault()
    if (fileState.selected >= 0) {
      openFilePath(fileState.results[fileState.selected].path)
    } else {
      scheduleFileSearch()
    }
  }
})

$('#files-clear').addEventListener('click', clearFileSearch)

$('#files-reindex').addEventListener('click', async () => {
  if (!isElectron) {
    toast('文件搜索仅在桌面端可用')
    return
  }
  const started = await window.nasAPI.files.reindex()
  toast(started ? '正在重建索引…' : '索引正在重建中')
})

filesBody.addEventListener('click', (e) => {
  const sortBtn = e.target.closest('[data-sort]')
  if (sortBtn) {
    toggleFileSort(sortBtn.dataset.sort)
    return
  }

  const reveal = e.target.closest('[data-reveal]')
  if (reveal) {
    if (isElectron) window.nasAPI.files.reveal(reveal.dataset.reveal)
    return
  }

  const row = e.target.closest('.frow')
  if (row) selectFileRow(Number(row.dataset.i))
})

filesBody.addEventListener('dblclick', (e) => {
  if (e.target.closest('[data-reveal]')) return
  const row = e.target.closest('.frow')
  if (!row) return

  const r = fileState.results[Number(row.dataset.i)]
  if (r) openFilePath(r.path)
})

if (isElectron) {
  window.nasAPI.files.onProgress((s) => {
    const wasIndexing = !!(fileState.status && fileState.status.scanning)
    fileState.status = s
    if (state.view === 'files') renderFilesStatus()
    if (state.view === 'photos') renderPhotosStatus()

    // 索引重建完成，图片列表可能变了
    if (wasIndexing && !s.scanning) {
      photosState.loaded = false
      if (state.view === 'photos') ensurePhotos()
    }
  })

  window.nasAPI.files.status().then((s) => {
    fileState.status = s
    if (state.view === 'files') renderFilesStatus()
    if (state.view === 'photos') renderPhotosStatus()
  }).catch(() => {})
}

/* ===== 图片库 ===== */

const photosBody = $('#photos-body')
const photosStatusEl = $('#photos-status')
const photosFilterEl = $('#photos-filter-system')
const photosPersonalEl = $('#photos-filter-personal')
const photosVideosEl = $('#photos-filter-videos')

const photosState = {
  loaded: false,
  loading: false,
  // 索引里的全部图片；images 是过滤后的展示列表
  allImages: [],
  images: [],
  groups: [],
  // 是否过滤 AppData / Program Files / Windows 等系统目录（默认开启）
  systemFilter: true,
  // 是否只显示系统已知的个人文件夹（桌面、文档、下载、图片、视频、音乐）
  personalOnly: false,
  // 是否只显示视频
  videosOnly: false,
  // 由主进程提供，小写、带结尾反斜杠
  personalRoots: [],
  // 虚拟列表：当前所有块（按顺序）
  chunks: [],
  // 按月份记住用户折叠过的月份，重新读取索引后仍然保持折叠
  collapsedKeys: new Set(),
  version: '',
}

try {
  const saved = localStorage.getItem('photos.systemFilter')
  photosState.systemFilter = saved == null ? true : saved === '1'
  // 「仅显示个人文件夹」不记住选择，每次启动默认不选中
  localStorage.removeItem('photos.personalOnly')
} catch {
  // 读不到偏好就用默认值（系统过滤开启）
}
photosFilterEl.checked = photosState.personalOnly ? true : photosState.systemFilter
photosFilterEl.disabled = photosState.personalOnly
photosPersonalEl.checked = photosState.personalOnly
photosVideosEl.checked = photosState.videosOnly

const PHOTO_CHUNK = 100
const THUMB_H = 150
const ITEM_GAP = 6
const ROW_GAP = 36
const PHOTO_DEFAULT_AR = 4 / 3
const THUMB_CONCURRENCY = 6
const THUMB_CACHE_MAX = 1200
const photosCollator = new Intl.Collator('zh-CN', { numeric: true, sensitivity: 'base' })

const thumbCache = new Map()
// 缩略图比例缓存：虚拟列表重渲染时保持格子宽度稳定
const arCache = new Map()
const thumbQueue = []
let thumbActive = 0
let photosObserver = null
let chunkObserver = null
let chunkResizeObserver = null

function photosEmpty(title, hint) {
  return `<div class="photos-empty"><div class="pane-empty">
    <span class="pe-ico">${icon('i-image')}</span>
    <b>${esc(title)}</b>
    <span>${esc(hint)}</span>
  </div></div>`
}

function renderPhotosStatus() {
  if (!isElectron) {
    photosStatusEl.textContent = ''
    return
  }

  const s = fileState.status
  if (!s) {
    photosStatusEl.textContent = '正在读取索引…'
    return
  }

  const fmt = (n) => (n || 0).toLocaleString('zh-CN')

  if (s.scanning) {
    const drives = (s.drives || []).map((d) => d.slice(0, 1)).join(' ')
    if (photosState.loaded) {
      photosStatusEl.innerHTML = `<span class="fs-dot"></span>正在索引 ${esc(drives)} · 已发现 <b>${fmt(s.scanned)}</b> 项 · 当前显示 <b>${fmt(photosState.images.length)}</b> 个`
    } else {
      photosStatusEl.innerHTML = `<span class="fs-dot"></span>正在索引 ${esc(drives)} · 已发现 <b>${fmt(s.scanned)}</b> 项`
    }
    return
  }

  if (!photosState.loaded) {
    photosStatusEl.textContent = ''
    return
  }

  const time = s.builtAt
    ? new Date(s.builtAt).toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })
    : '—'
  const notes = []
  if (photosState.personalOnly) notes.push('仅个人文件夹')
  if (photosState.systemFilter || photosState.personalOnly) notes.push('已过滤系统文件夹')
  if (photosState.videosOnly) notes.push('仅视频')
  const filterNote = notes.length ? ` · ${notes.join(' · ')}` : ''
  photosStatusEl.innerHTML = `共 <b>${fmt(photosState.images.length)}</b> 个图片/视频${filterNote} · 索引更新于 ${esc(time)}`
}

function photoCellHTML(r) {
  const video = r.kind === 'video'
  const day = r.dayFirst ? `<div class="photo-day">${esc(r.dayLabel)}</div>` : ''
  return `<div class="photo-item">
    <button class="photo-cell${video ? ' is-video' : ''}" data-path="${esc(r.path)}" data-kind="${video ? 'video' : 'image'}" title="${esc(r.name)}">
      <span class="photo-ph"></span>${video ? '<span class="photo-play"></span>' : ''}
    </button>${day}
  </div>`
}

function monthKey(ms) {
  if (!ms) return 'unknown'
  const d = new Date(ms)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

function monthLabel(key, ms) {
  if (key === 'unknown') return '未知时间'
  const d = new Date(ms)
  return `${d.getFullYear()}年${d.getMonth() + 1}月`
}

// 按修改时间倒序，再按月切成组；每天的第一项标记出来，在缩略图下方写日期
function buildPhotoGroups(images) {
  const sorted = images.slice().sort((a, b) => {
    const diff = (b.mtime || 0) - (a.mtime || 0)
    return diff || photosCollator.compare(a.path, b.path)
  })

  const groups = []
  let cur = null
  let lastDay = ''

  for (const r of sorted) {
    const key = monthKey(r.mtime)
    if (!cur || cur.key !== key) {
      cur = {
        key,
        label: monthLabel(key, r.mtime),
        items: [],
        collapsed: photosState.collapsedKeys.has(key),
      }
      groups.push(cur)
    }

    if (r.mtime) {
      const d = new Date(r.mtime)
      const dayKey = `${d.getFullYear()}-${d.getMonth()}-${d.getDate()}`
      r.dayFirst = dayKey !== lastDay
      r.dayLabel = r.dayFirst
        ? `${d.getFullYear()}年${d.getMonth() + 1}月${d.getDate()}日`
        : ''
      lastDay = dayKey
    } else {
      r.dayFirst = false
      r.dayLabel = ''
    }

    cur.items.push(r)
  }
  return groups
}

// 勾选「过滤系统文件夹」后排除的目录（整段匹配，任意盘符 / 用户名都适用）
const SYSTEM_DIR_SEGMENTS = [
  '\\appdata\\',
  '\\program files\\',
  '\\program files (x86)\\',
  '\\windows\\',
  '\\windows.old\\',
  '\\programdata\\',
  '\\$recycle.bin\\',
  '\\system volume information\\',
  '\\recovery\\',
]

function isSystemImagePath(path) {
  const p = path.toLowerCase()
  const wrapped = `\\${p}\\`
  if (SYSTEM_DIR_SEGMENTS.some((seg) => wrapped.includes(seg))) return true

  // C:\Users\<用户> 下以 . 开头的文件夹（.claude、.vscode、.cache 等）
  const home = /^[a-z]:\\users\\[^\\]+\\/.exec(p)
  if (home) {
    const dirs = p.slice(home[0].length).split('\\')
    dirs.pop() // 最后一段是文件名
    if (dirs.some((seg) => seg.startsWith('.'))) return true
  }

  return false
}

// 主进程给的个人目录：桌面 / 文档 / 下载只看目录本身，图片 / 视频递归包含子文件夹
function isPersonalMediaPath(path) {
  const p = path.toLowerCase()
  return photosState.personalRoots.some((root) => {
    if (!p.startsWith(root.path)) return false
    if (root.recursive) return true
    const rest = p.slice(root.path.length)
    return rest.length > 0 && !rest.includes('\\')
  })
}

function applyPhotoFilter() {
  let list = photosState.allImages
  if (photosState.personalOnly) list = list.filter((r) => isPersonalMediaPath(r.path))
  // 仅个人文件夹时强制过滤系统目录
  if (photosState.systemFilter || photosState.personalOnly) {
    list = list.filter((r) => !isSystemImagePath(r.path))
  }
  if (photosState.videosOnly) list = list.filter((r) => r.kind === 'video')
  photosState.images = list
  photosState.groups = buildPhotoGroups(photosState.images)
  renderPhotosGrid()
  renderPhotosStatus()
}

/* 虚拟列表：每个月按 PHOTO_CHUNK 个媒体切成块，只渲染视口附近的块 */

function photoContentWidth() {
  return Math.max(240, photosBody.clientWidth - 28)
}

function estimateChunkHeight(items, width) {
  let sum = 0
  for (const r of items) sum += (arCache.get(r.path) || PHOTO_DEFAULT_AR) * THUMB_H
  const rows = Math.max(1, Math.ceil((sum + items.length * ITEM_GAP) / (width + ITEM_GAP)))
  return rows * THUMB_H + (rows - 1) * ROW_GAP
}

function onChunkIntersections(entries) {
  for (const entry of entries) {
    const chunk = entry.target._chunk
    if (!chunk) continue
    if (entry.isIntersecting) {
      if (!chunk.group.collapsed) renderChunk(chunk)
    } else if (chunk.rendered) {
      pruneChunk(chunk)
    }
  }
}

function onChunkResize(entries) {
  for (const entry of entries) {
    const chunk = entry.target._chunk
    if (!chunk || !chunk.rendered) continue

    const newH = entry.target.offsetHeight
    const oldH = chunk.height
    if (Math.abs(newH - oldH) < 1) continue

    chunk.height = newH
    // 块在视口上方时，高度变化会让下面内容跳动，补偿滚动位置
    const top = entry.target.getBoundingClientRect().top - photosBody.getBoundingClientRect().top
    if (top + oldH <= 0) photosBody.scrollTop += newH - oldH
  }
}

function renderChunk(chunk) {
  if (chunk.rendered || chunk.group.collapsed) return

  const el = chunk.el
  const oldH = el.getBoundingClientRect().height
  const top = el.getBoundingClientRect().top - photosBody.getBoundingClientRect().top

  let html = ''
  for (const r of chunk.items) html += photoCellHTML(r)
  el.style.height = ''
  el.innerHTML = html

  for (const itemEl of el.children) {
    const cell = itemEl.querySelector('.photo-cell')
    if (!cell) continue
    const ar = arCache.get(cell.dataset.path)
    if (ar) itemEl.style.setProperty('--ar', ar)
    if (photosObserver) photosObserver.observe(cell)
  }
  chunk.rendered = true

  const newH = el.offsetHeight
  chunk.height = newH
  if (newH !== oldH && top + oldH <= 0) photosBody.scrollTop += newH - oldH
}

function pruneChunk(chunk) {
  if (!chunk.rendered) return

  const el = chunk.el
  const h = el.offsetHeight
  for (const itemEl of el.children) {
    const cell = itemEl.querySelector('.photo-cell')
    if (cell && photosObserver) photosObserver.unobserve(cell)
  }

  chunk.rendered = false
  chunk.height = h
  el.innerHTML = ''
  el.style.height = `${h}px`
}

function togglePhotoGroup(section) {
  const key = section.dataset.group
  const g = photosState.groups.find((x) => x.key === key)
  if (!g) return

  if (g.collapsed) {
    section.classList.remove('collapsed')
    g.collapsed = false
    photosState.collapsedKeys.delete(key)
  } else {
    // 先量高度再隐藏，保留折叠后的滚动高度
    for (const chunk of g.chunks) pruneChunk(chunk)
    section.classList.add('collapsed')
    g.collapsed = true
    photosState.collapsedKeys.add(key)
  }
}

async function ensurePhotos() {
  if (!isElectron) {
    photosBody.innerHTML = photosEmpty('仅桌面端可用', '图片库需要在 nas-electron 中运行')
    return
  }
  if (photosState.loading) return

  const version = fileState.status ? `${fileState.status.builtAt}:${fileState.status.files}` : ''
  if (photosState.loaded && photosState.version === version) return

  photosState.loading = true
  if (!photosState.loaded) photosBody.innerHTML = `<div class="files-tip">正在读取图片信息…</div>`

  try {
    const res = await window.nasAPI.photos.list()
    const images = (res && Array.isArray(res.images)) ? res.images : []

    photosState.allImages = images
    photosState.personalRoots = (res && Array.isArray(res.personalRoots)) ? res.personalRoots : []
    photosState.loaded = true
    if (res && res.status) {
      fileState.status = res.status
      photosState.version = `${res.status.builtAt}:${res.status.files}`
    }
    thumbCache.clear()
    applyPhotoFilter()
  } catch {
    photosState.loaded = false
    photosBody.innerHTML = photosEmpty('读取失败', '无法从本机文件索引读取图片')
  } finally {
    photosState.loading = false
    renderPhotosStatus()
  }
}

function renderPhotosGrid() {
  if (!photosState.groups.length) {
    const filtered = photosState.systemFilter || photosState.personalOnly || photosState.videosOnly
    photosBody.innerHTML = photosState.allImages.length && filtered
      ? photosEmpty('没有可显示的图片或视频', '当前过滤条件下没有内容，调整顶部选项试试')
      : photosEmpty('这台电脑上还没有图片或视频', '图片库的数据来自本机文件索引')
    return
  }

  photosBody.innerHTML = ''
  photosBody.scrollTop = 0
  photosState.chunks = []

  if (photosObserver) photosObserver.disconnect()
  photosObserver = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue
      photosObserver.unobserve(entry.target)
      queueThumb(entry.target)
    }
  }, { root: photosBody, rootMargin: '300px 0px' })

  if (chunkObserver) chunkObserver.disconnect()
  if (chunkResizeObserver) chunkResizeObserver.disconnect()
  chunkObserver = new IntersectionObserver(onChunkIntersections, { root: photosBody, rootMargin: '200% 0px' })
  chunkResizeObserver = new ResizeObserver(onChunkResize)

  const width = photoContentWidth()

  let html = ''
  for (const g of photosState.groups) {
    g.chunks = []
    html += `<section class="photo-group${g.collapsed ? ' collapsed' : ''}" data-group="${esc(g.key)}">
      <button type="button" class="photo-month">
        ${icon('i-chevron-down', 'ico photo-month-chev')}
        ${esc(g.label)}<span>${g.items.length} 个</span>
      </button>`

    for (let i = 0; i < g.items.length; i += PHOTO_CHUNK) {
      const chunk = {
        group: g,
        items: g.items.slice(i, i + PHOTO_CHUNK),
        el: null,
        rendered: false,
        height: 0,
      }
      g.chunks.push(chunk)
      photosState.chunks.push(chunk)
      html += '<div class="photo-grid"></div>'
    }

    html += '</section>'
  }
  photosBody.innerHTML = html

  const grids = $$('.photo-grid', photosBody)
  let gi = 0
  for (const chunk of photosState.chunks) {
    const el = grids[gi++]
    el._chunk = chunk
    chunk.el = el

    const h = estimateChunkHeight(chunk.items, width)
    chunk.height = h
    el.style.height = `${h}px`

    chunkObserver.observe(el)
    chunkResizeObserver.observe(el)
  }

  // 首屏先同步渲染几个块，避免白等一帧
  let initial = 0
  for (const chunk of photosState.chunks) {
    if (chunk.group.collapsed) continue
    renderChunk(chunk)
    if (++initial >= 3) break
  }
}

function queueThumb(cell) {
  const path = cell.dataset.path
  const cached = thumbCache.get(path)
  if (cached !== undefined) {
    applyThumb(cell, cached)
    return
  }
  thumbQueue.push(cell)
  pumpThumbs()
}

function pumpThumbs() {
  while (thumbActive < THUMB_CONCURRENCY && thumbQueue.length) {
    const cell = thumbQueue.shift()
    if (!cell || !cell.isConnected) continue
    thumbActive++
    window.nasAPI.photos.thumb(cell.dataset.path)
      .then((data) => {
        if (!cell.isConnected) return
        if (data) {
          if (thumbCache.size >= THUMB_CACHE_MAX) thumbCache.delete(thumbCache.keys().next().value)
          thumbCache.set(cell.dataset.path, data)
        }
        applyThumb(cell, data)
      })
      .catch(() => {
        if (cell.isConnected) applyThumb(cell, null)
      })
      .finally(() => {
        thumbActive--
        pumpThumbs()
      })
  }
}

function applyThumb(cell, data) {
  const play = cell.dataset.kind === 'video' ? '<span class="photo-play"></span>' : ''
  if (data) {
    cell.classList.add('has-img')
    cell.innerHTML = `<img alt="" draggable="false">${play}`
    const img = cell.firstElementChild
    const item = cell.parentElement
    // 缩略图与原图同比例，加载后按真实比例调整这一格的宽度
    img.onload = () => {
      const w = img.naturalWidth
      const h = img.naturalHeight
      if (!w || !h) return
      const ar = w / h
      arCache.set(cell.dataset.path, ar)
      if (item) item.style.setProperty('--ar', ar.toFixed(4))
    }
    img.src = data
  } else {
    cell.classList.add('broken')
    // 保留占位块撑起高度，失败图标叠在上面
    cell.innerHTML = `<span class="photo-ph"></span><span class="photo-broken">${icon('i-image')}</span>`
  }
}

function enterPhotos() {
  if (!isElectron) {
    photosBody.innerHTML = photosEmpty('仅桌面端可用', '图片库需要在 nas-electron 中运行')
    return
  }
  renderPhotosStatus()
  ensurePhotos()
}

// 点击图片在应用内预览；双击用系统默认程序打开
let photoClickTimer = null

photosBody.addEventListener('click', (e) => {
  // 点月份标题：折叠 / 展开这个月
  const month = e.target.closest('.photo-month')
  if (month) {
    const section = month.closest('.photo-group')
    if (section) togglePhotoGroup(section)
    return
  }

  const cell = e.target.closest('.photo-cell')
  if (!cell) return
  clearTimeout(photoClickTimer)
  const path = cell.dataset.path
  const video = cell.dataset.kind === 'video'
  // 视频用系统播放器打开，图片在应用内预览
  photoClickTimer = setTimeout(() => (video ? openPhotoPath(path) : openPhotoViewer(path)), 180)
})

photosBody.addEventListener('dblclick', (e) => {
  const cell = e.target.closest('.photo-cell')
  if (!cell) return
  clearTimeout(photoClickTimer)
  openPhotoPath(cell.dataset.path)
})

// 右键：属性（显示图片的实际路径）
photosBody.addEventListener('contextmenu', (e) => {
  const cell = e.target.closest('.photo-cell')
  if (!cell) return
  e.preventDefault()

  const path = cell.dataset.path
  showPopmenu(cell, [
    { label: '属性', action: () => showPhotoProps(path) },
  ], { left: e.clientX, top: e.clientY })
})

if (isElectron) {
  $('#photos-reindex').addEventListener('click', async () => {
    const started = await window.nasAPI.files.reindex()
    toast(started ? '正在重建索引…' : '索引正在重建中')
  })
}

// 过滤系统文件夹开关（记住选择）
photosFilterEl.addEventListener('change', () => {
  photosState.systemFilter = photosFilterEl.checked
  try {
    localStorage.setItem('photos.systemFilter', photosState.systemFilter ? '1' : '0')
  } catch {
    // 写不了偏好也不影响本次使用
  }
  if (photosState.loaded) applyPhotoFilter()
})

// 仅显示个人文件夹开关；开启时强制勾选并置灰系统过滤（不记住选择）
photosPersonalEl.addEventListener('change', () => {
  photosState.personalOnly = photosPersonalEl.checked

  if (photosState.personalOnly) {
    photosFilterEl.checked = true
    photosFilterEl.disabled = true
  } else {
    photosFilterEl.checked = photosState.systemFilter
    photosFilterEl.disabled = false
  }

  if (photosState.loaded) applyPhotoFilter()
})

// 仅视频开关
photosVideosEl.addEventListener('change', () => {
  photosState.videosOnly = photosVideosEl.checked
  if (photosState.loaded) applyPhotoFilter()
})

let photoViewSeq = 0

async function openPhotoViewer(path) {
  if (!isElectron) return
  const stage = $('#viewer-stage')
  const seq = ++photoViewSeq
  stage.innerHTML = `<div class="files-tip">正在加载…</div>`
  $('#viewer').classList.add('show')

  try {
    const data = await window.nasAPI.photos.view(path)
    if (seq !== photoViewSeq || !$('#viewer').classList.contains('show')) return
    stage.innerHTML = data
      ? `<img class="viewer-img" src="${data}" alt="">`
      : `<div class="files-tip">无法预览这张图片，双击可用默认程序打开</div>`
  } catch {
    if (seq === photoViewSeq) stage.innerHTML = `<div class="files-tip">无法预览这张图片</div>`
  }
}

function openPhotoPath(path) {
  window.nasAPI.photos.open(path).then((err) => {
    if (err) toast(`无法打开：${err}`)
  })
}

/* ===== 图片属性 ===== */

function showPhotoProps(path) {
  const i = Math.max(path.lastIndexOf('\\'), path.lastIndexOf('/'))
  $('#prop-name').textContent = i >= 0 ? path.slice(i + 1) : path
  $('#prop-path').textContent = path
  $('#prop-dialog').classList.add('show')
}

function closePhotoProps() {
  $('#prop-dialog').classList.remove('show')
}

$('#prop-close').addEventListener('click', closePhotoProps)
$('#prop-ok').addEventListener('click', closePhotoProps)
$('#prop-dialog').addEventListener('click', (e) => {
  if (e.target === $('#prop-dialog')) closePhotoProps()
})

/* ===== 设置 ===== */

function paintSettings(pane) {
  $$('.settings-nav-item').forEach((b) => b.classList.toggle('active', b.dataset.pane === pane))
  $$('.settings-page').forEach((p) => { p.hidden = p.dataset.pane !== pane })
}

function openSettings() {
  paintSettings('about')
  $('#settings-dialog').classList.add('show')
}

function closeSettings() {
  $('#settings-dialog').classList.remove('show')
}

// 浏览器里直接打开时没有 nasAPI，版本号退回占位符
const appVersions = (window.nasAPI && window.nasAPI.versions) || {}
$('#settings-electron').textContent = appVersions.electron || '—'
$('#settings-chromium').textContent = appVersions.chromium || '—'

$('#settings-close').addEventListener('click', closeSettings)
$('#settings-dialog').addEventListener('click', (e) => {
  if (e.target === $('#settings-dialog')) closeSettings()
  else if (e.target.closest('[data-demo]')) toast('界面演示，暂无功能')
})
$$('.settings-nav-item').forEach((b) => {
  b.addEventListener('click', () => paintSettings(b.dataset.pane))
})

/* ===== 浮层 ===== */

function showPopmenu(anchor, items, opts = {}) {
  const menu = $('#popmenu')
  menu.innerHTML = items
    .map((it) => (it.sep
      ? '<div class="pop-sep"></div>'
      : `<div class="pop-item ${it.danger ? 'danger' : ''}">${esc(it.label)}</div>`))
    .join('')
  menu._actions = items.filter((it) => !it.sep).map((it) => it.action || null)

  menu.classList.add('show')
  menu.style.visibility = 'hidden'

  const r = anchor.getBoundingClientRect()
  const w = menu.offsetWidth
  const h = menu.offsetHeight
  let left = opts.left != null
    ? opts.left
    : opts.align === 'right' ? r.right - w : r.left
  let top = opts.top != null
    ? opts.top
    : opts.up ? r.top - h - 6 : r.bottom + 6

  left = Math.max(8, Math.min(left, innerWidth - w - 8))
  top = Math.max(8, Math.min(top, innerHeight - h - 8))

  menu.style.left = `${left}px`
  menu.style.top = `${top}px`
  menu.style.visibility = ''
}

function closePopmenu() {
  $('#popmenu').classList.remove('show')
}

let toastTimer = null
function toast(msg) {
  const el = $('#toast')
  el.textContent = msg
  el.classList.add('show')
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => el.classList.remove('show'), 1600)
}

/* ===== 图片查看 ===== */

function openViewer(el) {
  const stage = $('#viewer-stage')
  stage.innerHTML = ''

  const clone = el.cloneNode(true)
  clone.removeAttribute('data-open')
  clone.style.zoom = el.classList.contains('thumb') ? 8 : 2.4
  clone.style.cursor = 'default'

  stage.appendChild(clone)
  $('#viewer').classList.add('show')
}

function closeViewer() {
  $('#viewer').classList.remove('show')
  $('#viewer-stage').innerHTML = ''
}

/* ===== 表情 ===== */

const EMOJIS = [
  '😀', '😄', '😂', '🤣', '😊', '😍', '🥰', '😘',
  '😎', '🤔', '😅', '😭', '😡', '👍', '👏', '🙏',
  '💪', '🎉', '🌹', '🍀', '☀️', '🌙', '❤️', '💔',
  '🔥', '✨', '🎁', '🍚', '☕', '🐶', '🐱', '🫶',
]

function toggleEmoji(anchor) {
  const pop = $('#emoji-pop')
  if (pop.classList.contains('show')) {
    pop.classList.remove('show')
    return
  }

  if (!pop.dataset.ready) {
    pop.innerHTML = EMOJIS.map((e) => `<button type="button">${e}</button>`).join('')
    pop.dataset.ready = '1'
  }

  pop.classList.add('show')
  pop.style.visibility = 'hidden'

  const r = anchor.getBoundingClientRect()
  const w = pop.offsetWidth
  const h = pop.offsetHeight
  const left = Math.max(8, Math.min(r.left, innerWidth - w - 8))
  const top = Math.max(8, r.top - h - 8)

  pop.style.left = `${left}px`
  pop.style.top = `${top}px`
  pop.style.visibility = ''
}

function insertAtCaret(text) {
  const input = $('#input')
  const start = input.selectionStart ?? input.value.length
  const end = input.selectionEnd ?? start

  input.value = input.value.slice(0, start) + text + input.value.slice(end)
  const pos = start + text.length
  input.selectionStart = input.selectionEnd = pos
}

/* ===== 发送 ===== */

const input = $('#input')
const sendBtn = $('#btn-send')

function updateSend() {
  sendBtn.disabled = !input.value.trim()
}

function sendText() {
  const text = input.value.trim()
  if (!text) return

  const chat = activeChat()
  chat.messages.push({ type: 'text', dir: 'out', text })

  input.value = ''
  updateSend()
  renderMessages()

  const box = $('#msgs')
  box.scrollTop = box.scrollHeight
}

input.addEventListener('input', updateSend)

input.addEventListener('keydown', (e) => {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault()
    sendText()
  }
})

sendBtn.addEventListener('click', sendText)

/* ===== 事件 ===== */

// 左侧导航
$$('.rail-btn[data-view]').forEach((btn) => {
  btn.addEventListener('click', () => setView(btn.dataset.view))
})

// 自己的头像 / 笔记入口
$('#me-btn').addEventListener('click', () => {
  if (state.view !== 'chats') {
    state.view = 'chats'
    state.search = ''
    $('#search').value = ''
    paintRail()
    $('.side').hidden = false
    $('.chat').hidden = false
    $('#files').hidden = true
    $('#photos').hidden = true
    $('.chat').classList.remove('no-chat')
    renderSide()
  }
  openChat('note')
})

// 中间列表
$('#side-body').addEventListener('click', (e) => {
  const conv = e.target.closest('.conv')
  if (conv) {
    openChat(conv.dataset.id)
    return
  }

  const row = e.target.closest('.contact, .fav-row, .disc-row')
  if (row) toast(`「${row.dataset.name}」——界面演示，暂无功能`)
})

// 搜索
$('#search').addEventListener('input', (e) => {
  state.search = e.target.value
  renderSide()
  $('#side-body').scrollTop = 0
})

// 聊天头部
$('#btn-chat-info').addEventListener('click', () => toast('聊天信息 —— 界面演示'))
$('#btn-call').addEventListener('click', () => toast('语音通话 —— 界面演示'))
$('#btn-chat-more').addEventListener('click', (e) => {
  e.stopPropagation()
  showPopmenu(e.currentTarget, [
    { label: '查找聊天记录' },
    { label: '消息免打扰' },
    { label: '清空聊天记录' },
    { sep: true },
    { label: '删除聊天' },
  ], { align: 'right' })
})

// 输入区工具栏
$('.comp-tools').addEventListener('click', (e) => {
  const btn = e.target.closest('.tbtn')
  if (!btn) return

  if (btn.dataset.tool === 'emoji') {
    toggleEmoji(btn)
    return
  }

  const label = {
    file: '发送文件 —— 界面演示',
    folder: '聊天文件 —— 界面演示',
    shot: '截图 —— 界面演示',
    voice: '语音消息 —— 界面演示',
  }[btn.dataset.tool]

  if (label) toast(label)
})

$('.comp-right [data-tool="call"]').addEventListener('click', () => toast('语音通话 —— 界面演示'))

$('#emoji-pop').addEventListener('click', (e) => {
  const btn = e.target.closest('button')
  if (!btn) return

  insertAtCaret(btn.textContent)
  $('#emoji-pop').classList.remove('show')
  updateSend()
  input.focus()
})

// 菜单 / 加号
$('#btn-menu').addEventListener('click', (e) => {
  e.stopPropagation()
  showPopmenu(e.currentTarget, [
    { label: '设置', action: openSettings },
    { label: '切换账号' },
    { sep: true },
    { label: '退出登录', danger: true },
  ], { up: true, left: 65 })
})

$('#btn-add').addEventListener('click', (e) => {
  e.stopPropagation()
  showPopmenu(e.currentTarget, [
    { label: '发起群聊' },
    { label: '添加朋友' },
    { label: '扫一扫' },
    { label: '收付款' },
  ], { align: 'right' })
})

$('#btn-phone').addEventListener('click', () => toast('手机助手 —— 界面演示'))

$('#popmenu').addEventListener('click', (e) => {
  const item = e.target.closest('.pop-item')
  if (!item) return

  const menu = $('#popmenu')
  const idx = $$('.pop-item', menu).indexOf(item)
  const action = menu._actions && menu._actions[idx]
  closePopmenu()

  if (action) action()
  else toast('界面演示，暂无功能')
})

// 图片查看（只在消息区里触发）
document.addEventListener('click', (e) => {
  const el = e.target.closest('.thumb, .shot')
  if (el && el.closest('#msgs')) openViewer(el)
})

$('#viewer').addEventListener('click', (e) => {
  if (e.target === $('#viewer')) closeViewer()
})

$('#viewer-close').addEventListener('click', closeViewer)

// 点空白处收起浮层
document.addEventListener('click', (e) => {
  if (!e.target.closest('#popmenu') && !e.target.closest('#btn-menu')
    && !e.target.closest('#btn-add') && !e.target.closest('#btn-chat-more')) {
    closePopmenu()
  }
  if (!e.target.closest('#emoji-pop') && !e.target.closest('[data-tool="emoji"]')) {
    $('#emoji-pop').classList.remove('show')
  }
})

// 下载按钮
document.addEventListener('click', (e) => {
  if (e.target.closest('[data-download]')) toast('开始下载 —— 界面演示')
})

// ESC
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return
  closePopmenu()
  $('#emoji-pop').classList.remove('show')
  closeViewer()
  closePhotoProps()
  closeSettings()
})

/* ===== 窗口控制 ===== */

$('#btn-min').addEventListener('click', () => {
  isElectron ? window.nasAPI.minimize() : toast('窗口控制仅在 Electron 中生效')
})

$('#btn-max').addEventListener('click', () => {
  isElectron ? window.nasAPI.toggleMaximize() : toast('窗口控制仅在 Electron 中生效')
})

$('#btn-close').addEventListener('click', () => {
  isElectron ? window.nasAPI.close() : toast('窗口控制仅在 Electron 中生效')
})

$('#btn-pin').addEventListener('click', async () => {
  if (!isElectron) {
    toast('置顶仅在 Electron 中生效')
    return
  }
  const pinned = await window.nasAPI.togglePin()
  const btn = $('#btn-pin')
  btn.classList.toggle('pinned', !!pinned)
  btn.title = pinned ? '取消置顶' : '置顶'
})

if (isElectron) {
  window.nasAPI.onMaximized((max) => {
    const btn = $('#btn-max')
    btn.innerHTML = `<svg class="ico"><use href="#${max ? 'i-win-restore' : 'i-win-max'}"/></svg>`
    btn.title = max ? '向下还原' : '最大化'
  })
}

/* ===== 启动 ===== */

renderSide()
renderMessages()

// 截图里列表刚好向下滚了 6px，第一行顶部被裁掉一点
$('#side-body').scrollTop = 6
