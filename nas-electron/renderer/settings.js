/* ============================================================
   设置 —— 独立窗口
   ============================================================ */

const $ = (s, r = document) => r.querySelector(s)
const $$ = (s, r = document) => [...r.querySelectorAll(s)]

/* ===== 版本号 ===== */

// 浏览器里直接打开时没有 nasAPI，版本号退回占位符
const versions = (window.nasAPI && window.nasAPI.versions) || {}
$('#settings-electron').textContent = versions.electron || '—'
$('#settings-chromium').textContent = versions.chromium || '—'

/* ===== 导航 ===== */

$$('.settings-nav-item').forEach((btn) => {
  btn.addEventListener('click', () => {
    $$('.settings-nav-item').forEach((b) => b.classList.toggle('active', b === btn))
    $$('.settings-page').forEach((p) => { p.hidden = p.dataset.pane !== btn.dataset.pane })
  })
})

/* ===== 关闭 ===== */

function closeSettings() {
  if (window.nasAPI) window.nasAPI.closeSettings()
  else window.close()
}

$('#settings-close').addEventListener('click', closeSettings)
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeSettings()
})

/* ===== 演示按钮 ===== */

let toastTimer = null

function toast(text) {
  const el = $('#toast')
  el.textContent = text
  el.classList.add('show')
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => el.classList.remove('show'), 1600)
}

document.addEventListener('click', (e) => {
  if (e.target.closest('[data-demo]')) toast('界面演示，暂无功能')
})
