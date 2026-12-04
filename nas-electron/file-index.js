/* ============================================================
   本机文件索引：遍历所有磁盘，提供类似 Everything 的即时搜索
   - 后台并发 readdir，不阻塞主进程
   - 索引结果缓存到 userData，24 小时内启动可直接用
   - 支持通配符 * ?、空格分隔多关键词、路径搜索
   ============================================================ */

const fs = require('fs')
const fsp = require('fs/promises')
const path = require('path')
const v8 = require('v8')

const CONCURRENCY = 8
const MAX_MATCHES = 3000
const RESULT_LIMIT = 200
const CACHE_TTL = 24 * 60 * 60 * 1000

// 这些系统目录体积大且基本不会去搜，跳过以免拖慢首次建索引
const SKIP_DIRS = new Set([
  'System Volume Information',
  '$Recycle.Bin',
  '$WinREAgent',
  'Recovery',
  'Config.Msi',
  '$SysReset',
  '$Extend',
  'Windows.old',
])

const SKIP_FILES = new Set([
  'pagefile.sys',
  'hiberfil.sys',
  'swapfile.sys',
  'DumpStack.log.tmp',
])

function listDrives() {
  if (process.platform !== 'win32') return ['/']

  const drives = []
  for (let c = 65; c <= 90; c++) {
    const root = `${String.fromCharCode(c)}:\\`
    try {
      if (fs.statSync(root).isDirectory()) drives.push(root)
    } catch {
      // 盘符不存在 / 光驱无盘
    }
  }
  return drives
}

function baseName(p) {
  const i = Math.max(p.lastIndexOf('\\'), p.lastIndexOf('/'))
  return i >= 0 ? p.slice(i + 1) : p
}

function escapeRe(s) {
  return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

// 把用户输入变成若干个大小写不敏感的正则
function buildQuery(raw) {
  const trimmed = String(raw || '').trim()
  if (!trimmed) return null

  const pathMode = /[\\/]/.test(trimmed)
  // Windows 路径用反斜杠，允许用户直接输入 / 分隔
  const normalized = process.platform === 'win32' ? trimmed.replace(/\//g, '\\') : trimmed
  const parts = normalized.split(/\s+/).filter(Boolean)
  const regs = []

  for (const part of parts) {
    const src = escapeRe(part).replace(/\\\*/g, '.*').replace(/\\\?/g, '.')
    try {
      regs.push(new RegExp(src, 'i'))
    } catch {
      // 无效表达式直接忽略
    }
  }
  if (!regs.length) return null

  return { regs, pathMode, first: parts[0].toLowerCase() }
}

function createFileIndex({ cacheDir, onProgress, roots } = {}) {
  const state = {
    files: [],
    dirs: [],
    drives: [],
    scanning: false,
    scanned: 0,
    builtAt: 0,
  }

  const cacheFile = cacheDir ? path.join(cacheDir, 'file-index.bin') : null
  let busy = false
  let lastEmit = 0

  function currentDrives() {
    return Array.isArray(roots) && roots.length ? roots.slice() : listDrives()
  }

  function status() {
    return {
      scanning: state.scanning,
      scanned: state.scanned,
      files: state.files.length,
      dirs: state.dirs.length,
      drives: state.drives,
      builtAt: state.builtAt,
    }
  }

  function emit(force = false) {
    if (!onProgress) return
    const now = Date.now()
    if (!force && now - lastEmit < 250) return
    lastEmit = now
    onProgress(status())
  }

  function scan(files, dirs) {
    const stack = state.drives.slice()
    let active = 0
    let scanned = 0
    let done = false

    return new Promise((resolve) => {
      const pump = () => {
        if (done) return

        while (active < CONCURRENCY && stack.length) {
          const dir = stack.pop()
          active++

          fsp.readdir(dir, { withFileTypes: true })
            .then((entries) => {
              for (const ent of entries) {
                // 跳过符号链接 / junction，避免目录环
                if (ent.isSymbolicLink()) continue

                if (ent.isDirectory()) {
                  if (SKIP_DIRS.has(ent.name)) continue
                  const full = path.join(dir, ent.name)
                  dirs.push(full)
                  stack.push(full)
                } else if (ent.isFile()) {
                  if (SKIP_FILES.has(ent.name)) continue
                  files.push(path.join(dir, ent.name))
                } else {
                  continue
                }

                scanned++
              }
              state.scanned = scanned
              emit()
            })
            .catch(() => {
              // 权限不足 / 目录已被删除，忽略
            })
            .then(() => {
              active--
              pump()
            })
        }

        if (!active && !stack.length) {
          done = true
          resolve(scanned)
        }
      }

      pump()
    })
  }

  async function loadCache() {
    if (!cacheFile) return
    try {
      const buf = await fsp.readFile(cacheFile)
      const data = v8.deserialize(buf)
      if (!data || !Array.isArray(data.files) || !Array.isArray(data.dirs)) return

      state.files = data.files
      state.dirs = data.dirs
      state.builtAt = data.builtAt || 0
      state.scanned = data.files.length + data.dirs.length
    } catch {
      // 没有缓存 / 缓存损坏
    }
  }

  async function saveCache(files, dirs) {
    if (!cacheFile) return
    try {
      await fsp.writeFile(cacheFile, v8.serialize({ files, dirs, builtAt: Date.now() }))
    } catch {
      // 写缓存失败不影响搜索
    }
  }

  function rebuild() {
    if (busy) return false
    busy = true

    const files = []
    const dirs = []
    state.files = files
    state.dirs = dirs
    state.scanned = 0
    state.builtAt = 0
    state.scanning = true
    state.drives = currentDrives()
    emit(true)

    scan(files, dirs).then((scanned) => {
      state.scanned = scanned
      state.builtAt = Date.now()
      state.scanning = false
      busy = false
      emit(true)
      saveCache(files, dirs)
    })

    return true
  }

  function searchRows(q) {
    const out = []
    const seen = new Set()

    const consider = (p, isDir) => {
      if (out.length >= MAX_MATCHES) return

      const name = baseName(p)
      const hay = q.pathMode ? p : name

      for (const re of q.regs) {
        re.lastIndex = 0
        if (!re.test(hay)) return
      }

      if (seen.has(p)) return
      seen.add(p)

      const lower = name.toLowerCase()
      const rank = lower === q.first ? 0 : lower.startsWith(q.first) ? 1 : 2
      out.push({ path: p, name, isDir, rank, len: name.length })
    }

    for (const p of state.files) consider(p, false)
    for (const p of state.dirs) consider(p, true)

    out.sort((a, b) => a.rank - b.rank || a.len - b.len || a.path.localeCompare(b.path))
    return out.slice(0, RESULT_LIMIT)
  }

  async function describeRows(rows) {
    return Promise.all(rows.map(async (r) => {
      const dir = r.path.slice(0, Math.max(r.path.lastIndexOf('\\'), r.path.lastIndexOf('/')))
      try {
        const st = await fsp.stat(r.path)
        return { name: r.name, path: r.path, dir, isDir: r.isDir, size: st.size, mtime: st.mtimeMs }
      } catch {
        return { name: r.name, path: r.path, dir, isDir: r.isDir, size: null, mtime: null }
      }
    }))
  }

  async function search(raw) {
    if (!String(raw || '').trim()) return { results: [], status: status() }
    const q = buildQuery(raw)
    if (!q) return { results: [], status: status() }

    return {
      results: await describeRows(searchRows(q)),
      status: status(),
    }
  }

  async function init() {
    await loadCache()
    state.drives = currentDrives()
    emit(true)

    const stale = !state.files.length || Date.now() - state.builtAt > CACHE_TTL
    if (stale) rebuild()
  }

  return { init, rebuild, search, status }
}

module.exports = { createFileIndex, listDrives }
