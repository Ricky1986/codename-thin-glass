/* ============================================================
   本机文件索引的核心逻辑（运行在 worker 线程里）
   - 后台并发 readdir 遍历所有磁盘
   - 建索引时顺手存一份小写文件名，查询时只做 includes，避免每次切片 + 正则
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
const CACHE_VERSION = 2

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

// 图片库收录常见位图 / 照片和视频；svg、ico 这类不计入
const IMAGE_EXTS = new Set([
  '.jpg', '.jpeg', '.jfif', '.png', '.gif', '.webp', '.bmp',
  '.tif', '.tiff', '.avif', '.heic', '.heif',
])

const VIDEO_EXTS = new Set([
  '.mp4', '.m4v', '.mov', '.mkv', '.avi', '.wmv', '.webm', '.flv',
  '.mpg', '.mpeg', '.m2ts', '.3gp', '.ogv',
])

function mediaKind(lowerName) {
  const dot = lowerName.lastIndexOf('.')
  if (dot <= 0) return null
  const ext = lowerName.slice(dot)
  if (IMAGE_EXTS.has(ext)) return 'image'
  if (VIDEO_EXTS.has(ext)) return 'video'
  return null
}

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

// 把用户输入拆成若干匹配器。普通词和小写后的简单通配符都走字符串操作：
// - foo      -> includes
// - *foo     -> endsWith
// - foo*     -> startsWith
// - *foo*    -> includes
// - 其他含 ? / 多个 * 的模式 -> 正则（匹配的是小写名字，不再需要 i）
function compileNameTerm(part) {
  const lower = part.toLowerCase()
  if (!/[*?]/.test(part)) return { text: lower }

  let m = /^\*([^*?]+)$/.exec(lower)
  if (m) return { suffix: m[1] }

  m = /^([^*?]+)\*$/.exec(lower)
  if (m) return { prefix: m[1] }

  m = /^\*([^*?]+)\*$/.exec(lower)
  if (m) return { contains: m[1] }

  const src = escapeRe(lower).replace(/\\\*/g, '.*').replace(/\\\?/g, '.')
  // 通配符匹配的是整个文件名，必须首尾锚定
  return { re: new RegExp(`^${src}$`) }
}

function buildQuery(raw) {
  const trimmed = String(raw || '').trim()
  if (!trimmed) return null

  const pathMode = /[\\/]/.test(trimmed)
  // Windows 路径用反斜杠，允许用户直接输入 / 分隔
  const normalized = process.platform === 'win32' ? trimmed.replace(/\//g, '\\') : trimmed
  const parts = normalized.split(/\s+/).filter(Boolean)
  const terms = []
  const pathRegs = []

  for (const part of parts) {
    const src = escapeRe(part).replace(/\\\*/g, '.*').replace(/\\\?/g, '.')
    try {
      terms.push(compileNameTerm(part))
      pathRegs.push(new RegExp(src, 'i'))
    } catch {
      // 无效表达式直接忽略
    }
  }
  if (!terms.length) return null

  return { terms, pathRegs, pathMode, first: parts[0].toLowerCase() }
}

// 多词匹配：所有词都要命中
function matchesName(lower, terms) {
  for (let i = 0; i < terms.length; i++) {
    const t = terms[i]
    if (t.text != null) {
      if (!lower.includes(t.text)) return false
    } else if (t.contains != null) {
      if (!lower.includes(t.contains)) return false
    } else if (t.suffix != null) {
      if (!lower.endsWith(t.suffix)) return false
    } else if (t.prefix != null) {
      if (!lower.startsWith(t.prefix)) return false
    } else {
      t.re.lastIndex = 0
      if (!t.re.test(lower)) return false
    }
  }
  return true
}

function matchesPath(p, regs) {
  for (const re of regs) {
    re.lastIndex = 0
    if (!re.test(p)) return false
  }
  return true
}

function createFileIndex({ cacheDir, onProgress, roots } = {}) {
  const state = {
    files: [],
    fileNames: [],
    dirs: [],
    dirNames: [],
    drives: [],
    scanning: false,
    scanned: 0,
    builtAt: 0,
  }

  const cacheFile = cacheDir ? path.join(cacheDir, 'file-index.bin') : null
  const imageCacheFile = cacheDir ? path.join(cacheDir, 'image-index.bin') : null
  let busy = false
  let lastEmit = 0

  // 图片库需要文件的修改时间（按月分组），索引里没存，第一次取时并发 stat 后再缓存
  const IMAGE_STAT_CONCURRENCY = 32
  const IMAGE_CACHE_VERSION = 1
  let imageCache = null
  let imageBuild = null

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

  function scan(files, fileNames, dirs, dirNames) {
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

                const lowerName = ent.name.toLowerCase()

                if (ent.isDirectory()) {
                  if (SKIP_DIRS.has(ent.name)) continue
                  const full = path.join(dir, ent.name)
                  dirs.push(full)
                  dirNames.push(lowerName)
                  stack.push(full)
                } else if (ent.isFile()) {
                  if (SKIP_FILES.has(ent.name)) continue
                  files.push(path.join(dir, ent.name))
                  fileNames.push(lowerName)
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
      if (!data || data.v !== CACHE_VERSION) return
      if (!Array.isArray(data.files) || !Array.isArray(data.fileNames)) return
      if (!Array.isArray(data.dirs) || !Array.isArray(data.dirNames)) return
      if (data.fileNames.length !== data.files.length) return
      if (data.dirNames.length !== data.dirs.length) return

      state.files = data.files
      state.fileNames = data.fileNames
      state.dirs = data.dirs
      state.dirNames = data.dirNames
      state.builtAt = data.builtAt || 0
      state.scanned = data.files.length + data.dirs.length
    } catch {
      // 没有缓存 / 缓存损坏
    }
  }

  async function saveCache(files, fileNames, dirs, dirNames) {
    if (!cacheFile) return
    try {
      const buf = v8.serialize({
        v: CACHE_VERSION,
        files,
        fileNames,
        dirs,
        dirNames,
        builtAt: Date.now(),
      })
      await fsp.writeFile(cacheFile, buf)
    } catch {
      // 写缓存失败不影响搜索
    }
  }

  function rebuild() {
    if (busy) return false
    busy = true
    imageCache = null

    const files = []
    const fileNames = []
    const dirs = []
    const dirNames = []

    state.files = files
    state.fileNames = fileNames
    state.dirs = dirs
    state.dirNames = dirNames
    state.scanned = 0
    state.builtAt = 0
    state.scanning = true
    state.drives = currentDrives()
    emit(true)

    scan(files, fileNames, dirs, dirNames).then((scanned) => {
      state.scanned = scanned
      state.builtAt = Date.now()
      state.scanning = false
      busy = false
      emit(true)
      saveCache(files, fileNames, dirs, dirNames)
    })

    return true
  }

  function searchRows(q) {
    const out = []
    const terms = q.terms
    const first = q.first

    const pushMatch = (p, lower, isDir) => {
      const name = baseName(p)
      const rank = lower === first ? 0 : lower.startsWith(first) ? 1 : 2
      out.push({ path: p, name, isDir, rank, len: name.length })
    }

    // 单个关键词是最常见的情况，按匹配类型内联成字符串操作，避免每条都过一遍匹配函数
    let mode = 0 // 0=多词，1=includes，2=endsWith，3=startsWith，4=正则
    let value = ''
    let singleRe = null

    if (terms.length === 1) {
      const t = terms[0]
      if (t.text != null) {
        mode = 1
        value = t.text
      } else if (t.contains != null) {
        mode = 1
        value = t.contains
      } else if (t.suffix != null) {
        mode = 2
        value = t.suffix
      } else if (t.prefix != null) {
        mode = 3
        value = t.prefix
      } else {
        mode = 4
        singleRe = t.re
      }
    }

    function scanNames(paths, names, isDir) {
      for (let i = 0; i < paths.length; i++) {
        if (out.length >= MAX_MATCHES) break

        const lower = names[i]
        let ok

        if (mode === 1) ok = lower.includes(value)
        else if (mode === 2) ok = lower.endsWith(value)
        else if (mode === 3) ok = lower.startsWith(value)
        else if (mode === 4) {
          singleRe.lastIndex = 0
          ok = singleRe.test(lower)
        } else ok = matchesName(lower, terms)

        if (!ok) continue

        pushMatch(paths[i], lower, isDir)
      }
    }

    if (q.pathMode) {
      for (const p of state.files) {
        if (out.length >= MAX_MATCHES) break
        if (!matchesPath(p, q.pathRegs)) continue
        pushMatch(p, baseName(p).toLowerCase(), false)
      }
      for (const p of state.dirs) {
        if (out.length >= MAX_MATCHES) break
        if (!matchesPath(p, q.pathRegs)) continue
        pushMatch(p, baseName(p).toLowerCase(), true)
      }
    } else {
      scanNames(state.files, state.fileNames, false)
      scanNames(state.dirs, state.dirNames, true)
    }

    out.sort((a, b) => a.rank - b.rank || a.len - b.len || a.path.localeCompare(b.path))
    return out.slice(0, RESULT_LIMIT)
  }

  function search(raw) {
    if (!String(raw || '').trim()) return { results: [], status: status() }

    const q = buildQuery(raw)
    if (!q) return { results: [], status: status() }

    const rows = searchRows(q)
    return {
      results: rows.map((r) => ({ name: r.name, path: r.path, isDir: r.isDir })),
      status: status(),
    }
  }

  // 图片库：从文件索引按扩展名筛出图片 / 视频，再补上修改时间（按月分组用）
  async function media() {
    const items = []
    for (let i = 0; i < state.files.length; i++) {
      const kind = mediaKind(state.fileNames[i])
      if (kind) items.push({ path: state.files[i], kind })
    }

    // 索引重建中（builtAt 还是 0）列表是残缺的，不读也不写磁盘缓存
    const stable = !state.scanning && !!state.builtAt
    const key = `${state.builtAt}:${state.files.length}:${items.length}`
    if (imageCache && imageCache.key === key) {
      return { images: imageCache.rows, status: status() }
    }

    if (!imageBuild) {
      imageBuild = buildMedia(stable, key, items)
      const build = imageBuild
      const done = () => { if (imageBuild === build) imageBuild = null }
      build.then(done, done)
    }
    const rows = await imageBuild

    // 索引扫描时两次调用的 key 可能不同，只缓存与之匹配的结果
    if (!imageCache || imageCache.key === key) imageCache = { key, rows }
    return { images: rows, status: status() }
  }

  async function buildMedia(stable, key, items) {
    if (stable) {
      const cached = await loadImageCache(key)
      if (cached) return cached
    }

    const rows = await buildMediaRows(items)
    if (stable) saveImageCache(key, rows)
    return rows
  }

  async function loadImageCache(key) {
    if (!imageCacheFile) return null
    try {
      const buf = await fsp.readFile(imageCacheFile)
      const data = v8.deserialize(buf)
      if (!data || data.v !== IMAGE_CACHE_VERSION || data.key !== key) return null
      if (!Array.isArray(data.rows)) return null
      return data.rows
    } catch {
      // 没有缓存 / 缓存损坏
      return null
    }
  }

  async function saveImageCache(key, rows) {
    if (!imageCacheFile) return
    try {
      const buf = v8.serialize({ v: IMAGE_CACHE_VERSION, key, rows })
      await fsp.writeFile(imageCacheFile, buf)
    } catch {
      // 写缓存失败不影响展示
    }
  }

  async function buildMediaRows(items) {
    const out = new Array(items.length)
    let next = 0

    async function run() {
      while (next < items.length) {
        const i = next++
        const item = items[i]
        let mtime = 0
        try {
          mtime = (await fsp.stat(item.path)).mtimeMs
        } catch {
          // 文件刚被删掉 / 没权限：归到「未知时间」
        }
        out[i] = { path: item.path, name: baseName(item.path), mtime, kind: item.kind }
      }
    }

    const workers = Math.min(IMAGE_STAT_CONCURRENCY, items.length)
    await Promise.all(Array.from({ length: workers }, run))
    return out
  }

  async function init() {
    await loadCache()
    state.drives = currentDrives()
    emit(true)

    const stale = !state.files.length || Date.now() - state.builtAt > CACHE_TTL
    if (stale) rebuild()
  }

  return { init, rebuild, search, media, status }
}

module.exports = { createFileIndex, listDrives }
