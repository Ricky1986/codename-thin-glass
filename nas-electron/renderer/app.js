/* ============================================================
   云盘客户端 —— 界面原型
   全部数据都是写死的假数据,只负责把交互跑通,不连任何后端。
   ============================================================ */

const $ = (s) => document.querySelector(s)
const isElectron = !!window.nasAPI

/* ===== 假数据 ===== */

// 我的文件:按路径存的虚拟目录树,'' 是根
const VFS = {
  '': [
    { name: '电影', type: 'folder', size: '12 项', time: '2026-09-12 21:40' },
    { name: '剧集', type: 'folder', size: '48 项', time: '2026-09-08 19:02' },
    { name: '家庭照片', type: 'folder', size: '1,284 项', time: '2026-08-30 10:15' },
    { name: '工作文档', type: 'folder', size: '233 项', time: '2026-09-16 09:24' },
    { name: '备份', type: 'folder', size: '96 项', time: '2026-07-21 03:00' },
    { name: '流浪地球3.4K.mkv', type: 'video', size: '18.6 GB', time: '2026-09-14 22:08', state: 'cloud' },
    { name: '年会视频_final.mp4', type: 'video', size: '2.4 GB', time: '2026-09-02 15:33', state: 'local' },
    { name: '素材包_2026Q3.zip', type: 'zip', size: '4.7 GB', time: '2026-09-17 11:50', state: 'down' },
    { name: '产品路线图.pdf', type: 'pdf', size: '3.2 MB', time: '2026-09-16 17:41', state: 'local' },
    { name: '合同扫描件.jpg', type: 'image', size: '8.1 MB', time: '2026-06-11 14:20', state: 'cloud' },
    { name: '会议录音_0912.m4a', type: 'audio', size: '46.3 MB', time: '2026-09-12 10:05', state: 'local' },
    { name: 'deploy.sh', type: 'code', size: '2.1 KB', time: '2026-09-15 20:12', state: 'local' },
  ],
  '电影': [
    { name: '4K 原盘', type: 'folder', size: '6 项', time: '2026-09-12 21:40' },
    { name: '星际穿越.mkv', type: 'video', size: '22.4 GB', time: '2026-09-12 21:40', state: 'cloud' },
    { name: '沙丘2.mkv', type: 'video', size: '19.8 GB', time: '2026-09-10 20:31', state: 'cloud' },
    { name: '奥本海默.mp4', type: 'video', size: '8.2 GB', time: '2026-09-05 22:17', state: 'local' },
    { name: '海报.jpg', type: 'image', size: '2.4 MB', time: '2026-09-05 22:18', state: 'local' },
  ],
  '剧集': [
    { name: '三体 第一季', type: 'folder', size: '15 项', time: '2026-09-08 19:02' },
    { name: '繁花', type: 'folder', size: '30 项', time: '2026-09-01 21:00' },
  ],
  '家庭照片': [
    { name: '2026 春节', type: 'folder', size: '312 项', time: '2026-02-18 12:00' },
    { name: '2026 暑假', type: 'folder', size: '540 项', time: '2026-08-30 10:15' },
    { name: '全家福.jpg', type: 'image', size: '12.6 MB', time: '2026-08-30 10:15', state: 'cloud' },
  ],
  '工作文档': [
    { name: '合同.pdf', type: 'pdf', size: '1.8 MB', time: '2026-09-16 09:24', state: 'local' },
    { name: '需求文档.docx', type: 'doc', size: '486 KB', time: '2026-09-14 16:02', state: 'local' },
    { name: '排期.xlsx', type: 'doc', size: '92 KB', time: '2026-09-11 11:30', state: 'cloud' },
  ],
  '备份': [
    { name: 'nas-config.tar.gz', type: 'zip', size: '18.4 MB', time: '2026-07-21 03:00', state: 'cloud' },
  ],
  '电影/4K 原盘': [
    { name: '星际穿越.REMUX.mkv', type: 'video', size: '64.2 GB', time: '2026-09-12 21:40', state: 'cloud' },
    { name: '沙丘2.REMUX.mkv', type: 'video', size: '58.7 GB', time: '2026-09-10 20:31', state: 'cloud' },
  ],
  '剧集/三体 第一季': [
    { name: 'S01E01.mkv', type: 'video', size: '1.4 GB', time: '2026-09-08 19:02', state: 'local' },
  ],
  '剧集/繁花': [],
  '家庭照片/2026 春节': [],
  '家庭照片/2026 暑假': [],
}

// 侧边栏其它视图:都是平铺列表,不支持进目录
const VIEWS = {
  recent: {
    label: '最近',
    items: [
      { name: '素材包_2026Q3.zip', type: 'zip', size: '4.7 GB', time: '今天 11:50', state: 'down' },
      { name: '流浪地球3.4K.mkv', type: 'video', size: '18.6 GB', time: '今天 09:12', state: 'cloud' },
      { name: '产品路线图.pdf', type: 'pdf', size: '3.2 MB', time: '昨天 17:41', state: 'local' },
      { name: '合同.pdf', type: 'pdf', size: '1.8 MB', time: '昨天 09:24', state: 'local' },
    ],
  },
  fav: {
    label: '收藏',
    items: [
      { name: '家庭照片', type: 'folder', size: '1,284 项', time: '2026-08-30 10:15' },
      { name: '产品路线图.pdf', type: 'pdf', size: '3.2 MB', time: '2026-09-16 17:41', state: 'local' },
    ],
  },
  share: {
    label: '我的分享',
    items: [
      { name: '年会视频_final.mp4', type: 'video', size: '2.4 GB', time: '2026-09-02 15:33', state: 'local' },
      { name: '全家福.jpg', type: 'image', size: '12.6 MB', time: '2026-08-30 10:15', state: 'cloud' },
    ],
  },
  trash: {
    label: '回收站',
    items: [
      { name: '旧版方案_v2.docx', type: 'doc', size: '318 KB', time: '2026-09-09 14:22', state: 'local' },
      { name: 'test-render.mov', type: 'video', size: '820 MB', time: '2026-09-03 08:41', state: 'cloud' },
    ],
  },
}

const ICON = {
  folder: 'i-folder',
  video: 'i-video',
  image: 'i-image',
  zip: 'i-zip',
  pdf: 'i-pdf',
  doc: 'i-doc',
  audio: 'i-audio',
  code: 'i-code',
}

// 传输任务
const transfers = [
  { dir: 'up', name: '素材包_2026Q3.zip', pct: 68, speed: '12.4 MB/s' },
  { dir: 'down', name: '流浪地球3.4K.mkv', pct: 22, speed: '4.1 MB/s' },
  { dir: 'done', name: '产品路线图.pdf', pct: 100, speed: '已完成' },
]

/* ===== 状态 ===== */

const state = {
  view: 'files',
  path: '',            // 当前目录路径,'' 表示根
  items: [],           // 当前列表数据
  sel: -1,             // 单选行下标
  checked: new Set(),  // 复选框选中的下标
}

/* ===== 渲染 ===== */

function pill(state_) {
  if (state_ === 'cloud') {
    return `<span class="pill cloud"><svg><use href="#i-cloud"/></svg>云端</span>`
  }
  if (state_ === 'local') {
    return `<span class="pill local"><svg><use href="#i-check"/></svg>本地</span>`
  }
  if (state_ === 'down') {
    return `<span class="pill down"><svg><use href="#i-download"/></svg>下载中</span>`
  }
  return ''
}

function rowHTML(it, i) {
  const isFolder = it.type === 'folder'
  const cls = [
    'row',
    state.sel === i ? 'sel' : '',
    state.checked.has(i) ? 'sel' : '',
    state.view === 'trash' ? 'dim' : '',
  ].filter(Boolean).join(' ')

  return `<div class="${cls}" data-i="${i}">
    <div class="c-chk">
      <span class="chk ${state.checked.has(i) ? 'checked' : ''}">
        <svg><use href="#i-check"/></svg>
      </span>
    </div>
    <div class="c-name">
      <span class="ft ${it.type}"><svg><use href="#${ICON[it.type] || 'i-doc'}"/></svg></span>
      <span class="nm" title="${it.name}">${it.name}</span>
    </div>
    <div class="c-size">${it.size || '—'}</div>
    <div class="c-time">${it.time || '—'}</div>
    <div class="c-state">${isFolder ? '' : pill(it.state)}</div>
    <div class="c-act">
      <button class="row-more" data-more="${i}"><svg><use href="#i-more"/></svg></button>
    </div>
  </div>`
}

function renderList() {
  const list = $('#list')
  const items = state.items

  $('#count').textContent = items.length ? `共 ${items.length} 项` : ''
  // 表头复选框跟着全选状态走
  $('#chk-all').classList.toggle('checked', items.length > 0 && state.checked.size === items.length)

  if (!items.length) {
    list.innerHTML = `<div class="empty">
      <svg><use href="#i-folder"/></svg>
      <span>这个文件夹是空的</span>
    </div>`
    updateStatus()
    return
  }

  list.innerHTML = items.map(rowHTML).join('')
  updateStatus()
}

function renderCrumbs() {
  const box = $('#crumbs')

  if (state.view !== 'files') {
    box.innerHTML = `<span class="crumb last">${VIEWS[state.view].label}</span>`
    return
  }

  const parts = state.path ? state.path.split('/') : []
  const nodes = ['全部文件', ...parts]

  box.innerHTML = nodes.map((n, i) => {
    const isLast = i === nodes.length - 1
    const sep = i > 0
      ? `<span class="crumb-sep"><svg><use href="#i-chevron"/></svg></span>`
      : ''
    return `${sep}<button class="crumb ${isLast ? 'last' : ''}" data-depth="${i}">${n}</button>`
  }).join('')
}

// 面包屑点击:截断到第 depth 层
function gotoDepth(depth) {
  if (depth === 0) {
    state.path = ''
  } else {
    state.path = state.path.split('/').slice(0, depth).join('/')
  }
  loadCurrent()
}

function loadCurrent() {
  if (state.view === 'files') {
    state.items = VFS[state.path] || []
  } else {
    state.items = VIEWS[state.view].items
  }
  state.sel = -1
  state.checked.clear()
  renderCrumbs()
  renderList()
}

/* ===== 传输面板 ===== */

function renderTransfers() {
  const running = transfers.filter(t => t.dir !== 'done').length
  $('#tr-badge').textContent = running
  $('#tr-badge').style.display = running ? 'grid' : 'none'

  $('#tr-body').innerHTML = transfers.map((t, i) => {
    const done = t.dir === 'done'
    const icon = done ? 'i-check' : t.dir === 'up' ? 'i-upload' : 'i-download'
    const btn = done ? '' : `<button class="tr-btn" data-tr="${i}">
        <svg><use href="#i-pause"/></svg></button>`

    return `<div class="tr ${done ? 'done' : ''}">
      <span class="tr-dir ${done ? 'done' : t.dir}"><svg><use href="#${icon}"/></svg></span>
      <div class="tr-main">
        <div class="tr-name" title="${t.name}">${t.name}</div>
        <div class="tr-bar"><i style="width:${t.pct}%"></i></div>
      </div>
      <span class="tr-pct">${t.pct}%</span>
      <span class="tr-speed">${t.speed}</span>
      ${btn || '<span></span>'}
    </div>`
  }).join('')
}

// 让进度条动起来,纯视觉效果
setInterval(() => {
  let changed = false
  transfers.forEach(t => {
    if (t.dir === 'done') return
    t.pct = Math.min(99, t.pct + Math.random() * 1.6)
    changed = true
  })
  if (changed) renderTransfers()
}, 900)

/* ===== 状态栏 / 提示 ===== */

function updateStatus() {
  const n = state.checked.size
  const total = state.items.length
  $('#st-left').textContent = n > 0 ? `共 ${total} 项 · 已选 ${n} 项` : `共 ${total} 项`
}

let toastTimer = null
function toast(msg) {
  const el = $('#toast')
  el.textContent = msg
  el.classList.add('show')
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => el.classList.remove('show'), 1600)
}

/* ===== 右键菜单 ===== */

const MENU = [
  { label: '下载到本地' },
  { label: '分享' },
  { label: '重命名' },
  { sep: true },
  { label: '复制到…' },
  { label: '删除', danger: true },
]

function openMenu(x, y) {
  const el = $('#ctxmenu')
  el.innerHTML = MENU.map(m => m.sep
    ? `<div class="ctx-sep"></div>`
    : `<div class="ctx-item ${m.danger ? 'danger' : ''}">${m.label}</div>`
  ).join('')
  el.classList.add('show')

  // 贴边时往回收,别溢出窗口
  const r = el.getBoundingClientRect()
  el.style.left = Math.min(x, innerWidth - r.width - 8) + 'px'
  el.style.top = Math.min(y, innerHeight - r.height - 8) + 'px'
}

function closeMenu() {
  $('#ctxmenu').classList.remove('show')
}

/* ===== 事件 ===== */

// 侧边栏
$('#nav').addEventListener('click', (e) => {
  const btn = e.target.closest('.nav-item')
  if (!btn) return
  document.querySelectorAll('.nav-item').forEach(b => b.classList.remove('active'))
  btn.classList.add('active')

  state.view = btn.dataset.view
  state.path = ''
  loadCurrent()
})

// 面包屑
$('#crumbs').addEventListener('click', (e) => {
  const c = e.target.closest('.crumb')
  if (c) gotoDepth(Number(c.dataset.depth))
})

// 列表:单击选中 / 双击进目录 / 复选框 / 行内更多
$('#list').addEventListener('click', (e) => {
  const chk = e.target.closest('.chk')
  const more = e.target.closest('.row-more')
  const row = e.target.closest('.row')
  if (!row) return
  const i = Number(row.dataset.i)

  if (chk) {
    state.checked.has(i) ? state.checked.delete(i) : state.checked.add(i)
    renderList()
    return
  }

  if (more) {
    const r = more.getBoundingClientRect()
    openMenu(r.left - 130, r.bottom + 4)
    return
  }

  state.sel = i
  state.checked.clear()
  renderList()
})

$('#list').addEventListener('dblclick', (e) => {
  const row = e.target.closest('.row')
  if (!row) return
  const it = state.items[Number(row.dataset.i)]
  if (it && it.type === 'folder' && state.view === 'files') {
    state.path = state.path ? `${state.path}/${it.name}` : it.name
    loadCurrent()
  } else if (it) {
    toast(`打开「${it.name}」——界面演示,暂无功能`)
  }
})

$('#list').addEventListener('contextmenu', (e) => {
  const row = e.target.closest('.row')
  if (!row) return
  e.preventDefault()
  state.sel = Number(row.dataset.i)
  state.checked.clear()
  renderList()
  openMenu(e.clientX, e.clientY)
})

document.addEventListener('click', (e) => {
  if (!e.target.closest('#ctxmenu')) closeMenu()
})

$('#ctxmenu').addEventListener('click', () => {
  toast('界面演示,暂无功能')
  closeMenu()
})

// 全选
$('#chk-all').addEventListener('click', () => {
  if (state.checked.size === state.items.length) {
    state.checked.clear()
  } else {
    state.items.forEach((_, i) => state.checked.add(i))
  }
  renderList()
})

// 工具栏
document.querySelector('.toolbar').addEventListener('click', (e) => {
  const seg = e.target.closest('.seg-btn')
  if (seg) {
    document.querySelectorAll('.seg-btn').forEach(b => b.classList.remove('active'))
    seg.classList.add('active')
    toast(seg.dataset.mode === 'grid' ? '网格视图还没做' : '列表视图')
    return
  }

  const btn = e.target.closest('.btn')
  if (!btn) return
  const map = {
    upload: '上传 —— 界面演示,暂无功能',
    download: '下载 —— 界面演示,暂无功能',
    newfolder: '新建文件夹 —— 界面演示,暂无功能',
    more: '更多操作 —— 界面演示,暂无功能',
    sort: '排序 —— 界面演示,暂无功能',
  }
  toast(map[btn.dataset.act] || '界面演示,暂无功能')
})

// 传输面板
$('#tr-toggle').addEventListener('click', (e) => {
  if (e.target.closest('.btn')) return
  $('#transfers').classList.toggle('collapsed')
})

$('#transfers').addEventListener('click', (e) => {
  const btn = e.target.closest('.btn')
  if (btn) {
    toast(btn.dataset.act === 'pause-all' ? '已全部暂停' : '已清除完成的传输')
    return
  }
  const tr = e.target.closest('.tr-btn')
  if (tr) toast('界面演示,暂无功能')
})

/* ===== 升级容量弹窗 ===== */

const upgradeModal = $('#upgrade-modal')

function openUpgrade() {
  upgradeModal.classList.add('show')
}

function closeUpgrade() {
  upgradeModal.classList.remove('show')
}

$('#btn-upgrade').addEventListener('click', openUpgrade)
$('#up-close').addEventListener('click', closeUpgrade)
$('#up-cancel').addEventListener('click', closeUpgrade)

// 点遮罩关闭;点弹窗内部不关
upgradeModal.addEventListener('click', (e) => {
  if (e.target === upgradeModal) closeUpgrade()
})

// 选套餐
$('#plans').addEventListener('click', (e) => {
  const plan = e.target.closest('.plan')
  if (!plan) return
  document.querySelectorAll('.plan').forEach((p) => {
    const on = p === plan
    p.classList.toggle('sel', on)
    p.setAttribute('aria-checked', String(on))
  })
})

$('#up-confirm').addEventListener('click', () => {
  const sel = document.querySelector('.plan.sel')
  closeUpgrade()
  toast(sel ? `已选择「${sel.dataset.name}」——界面演示,暂无支付` : '请先选择一个套餐')
})

// 搜索
$('#search').addEventListener('keydown', (e) => {
  if (e.key === 'Enter' && e.target.value.trim()) {
    toast(`搜索「${e.target.value.trim()}」——界面演示,暂无功能`)
  }
})

// ESC 关掉弹窗和右键菜单
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return
  if (upgradeModal.classList.contains('show')) closeUpgrade()
  closeMenu()
})

/* ===== 窗口控制 ===== */

$('#btn-min').addEventListener('click', () => {
  isElectron ? window.nasAPI.minimize() : toast('窗口控制仅在 Electron 中生效')
})

$('#btn-max').addEventListener('click', () => {
  if (isElectron) {
    window.nasAPI.toggleMaximize()
  } else {
    toast('窗口控制仅在 Electron 中生效')
  }
})

$('#btn-close').addEventListener('click', () => {
  isElectron ? window.nasAPI.close() : toast('窗口控制仅在 Electron 中生效')
})

if (isElectron) {
  window.nasAPI.onMaximized((max) => {
    $('#btn-max').textContent = max ? '❐' : '▢'
    $('#btn-max').title = max ? '向下还原' : '最大化'
  })
}

/* ===== 启动 ===== */

loadCurrent()
renderTransfers()
