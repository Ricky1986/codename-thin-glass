const { app, BrowserWindow, ipcMain, shell, nativeImage } = require('electron')
const path = require('path')
const fsp = require('fs/promises')
const { createFileIndex } = require('./file-index')

// ===== Windows 11 系统描边 =====
// 无边框窗口在 Win11 上仍会被 DWM 画一圈 1px 描边，高 DPI 下会放大成 2~3 物理像素。
// Electron 33 没有暴露改描边的 API，这里直接调 dwmapi 把颜色设为「不画」。
// 失败（比如 Win10、拿不到 koffi）时保持系统默认，不影响启动。
let removeWindowBorder = () => {}
try {
  const koffi = require('koffi')
  const dwmapi = koffi.load('dwmapi.dll')
  const DwmSetWindowAttribute = dwmapi.func(
    'int DwmSetWindowAttribute(uintptr_t hwnd, int dwAttribute, void *pvAttribute, int cbAttribute)'
  )
  const DWMWA_BORDER_COLOR = 34
  const DWMWA_COLOR_NONE = 0xFFFFFFFE

  removeWindowBorder = (target) => {
    try {
      const handle = target.getNativeWindowHandle()
      const hwnd = handle.length >= 8 ? Number(handle.readBigUInt64LE(0)) : handle.readUInt32LE(0)
      const color = Buffer.alloc(4)
      color.writeUInt32LE(DWMWA_COLOR_NONE, 0)
      DwmSetWindowAttribute(hwnd, DWMWA_BORDER_COLOR, color, 4)
    } catch {
      // 改不了就用系统默认描边
    }
  }
} catch {
  // 非 Windows 或缺少 koffi
}

/** @type {BrowserWindow|null} */
let win = null

/** @type {ReturnType<typeof createFileIndex>|null} */
let fileIndex = null

function sendFileProgress(status) {
  if (win && !win.isDestroyed()) win.webContents.send('files:progress', status)
}

function createWindow() {
  win = new BrowserWindow({
    width: 977,
    height: 628,
    minWidth: 900,
    minHeight: 560,
    // 自绘标题栏:界面里的标题栏自己画按钮
    frame: false,
    // 和 CSS 的 --tb 保持一致,避免启动瞬间白屏闪一下
    backgroundColor: '#252526',
    show: false,
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
    },
  })

  removeWindowBorder(win)

  win.loadFile(path.join(__dirname, 'renderer', 'index.html'))

  // 等首帧渲染好再显示,不闪白
  win.once('ready-to-show', () => win.show())

  // 最大化状态变化要同步给渲染进程,按钮图标才能在 □ / ❐ 之间切换
  const pushState = () => win && win.webContents.send('window:maximized', win.isMaximized())
  win.on('maximize', pushState)
  win.on('unmaximize', pushState)

  win.on('closed', () => {
    win = null
    // 主窗口关闭就退出应用，独立设置窗口一起收掉
    if (settingsWin && !settingsWin.isDestroyed()) settingsWin.close()
  })
}

ipcMain.on('window:minimize', () => win && win.minimize())

ipcMain.on('window:toggle-maximize', () => {
  if (!win) return
  win.isMaximized() ? win.unmaximize() : win.maximize()
})

ipcMain.on('window:close', () => win && win.close())

// 置顶开关：返回新的状态给渲染进程
ipcMain.handle('window:toggle-pin', () => {
  if (!win) return false
  const next = !win.isAlwaysOnTop()
  win.setAlwaysOnTop(next, 'floating')
  return next
})

// ===== 设置窗口（独立于主窗口） =====

/** @type {BrowserWindow|null} */
let settingsWin = null

function openSettingsWindow() {
  if (settingsWin && !settingsWin.isDestroyed()) {
    settingsWin.focus()
    return
  }

  settingsWin = new BrowserWindow({
    width: 780,
    height: 580,
    useContentSize: true,
    resizable: false,
    maximizable: false,
    minimizable: false,
    fullscreenable: false,
    frame: false,
    backgroundColor: '#2b2b2c',
    show: false,
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
    },
  })

  removeWindowBorder(settingsWin)

  settingsWin.loadFile(path.join(__dirname, 'renderer', 'settings.html'))

  settingsWin.once('ready-to-show', () => settingsWin.show())
  settingsWin.on('closed', () => { settingsWin = null })
}

ipcMain.handle('settings:open', () => openSettingsWindow())

ipcMain.on('settings:close', () => {
  if (settingsWin && !settingsWin.isDestroyed()) settingsWin.close()
})

// ===== 本机文件搜索 =====

ipcMain.handle('files:status', () => fileIndex && fileIndex.status())

ipcMain.handle('files:search', async (_e, query) => {
  if (!fileIndex) return { results: [], status: null }
  return fileIndex.search(query)
})

ipcMain.handle('files:reindex', () => (fileIndex ? fileIndex.rebuild() : false))

// 搜索结果先返回，大小 / 修改时间由渲染进程再单独查询，避免阻塞结果
ipcMain.handle('files:stat', async (_e, targets) => {
  if (!Array.isArray(targets)) return []

  const list = targets.slice(0, 500)
  return Promise.all(list.map(async (target) => {
    if (typeof target !== 'string' || !target) return { size: null, mtime: null }
    try {
      const st = await fsp.stat(target)
      return { size: st.size, mtime: st.mtimeMs }
    } catch {
      return { size: null, mtime: null }
    }
  }))
})

ipcMain.handle('files:open', (_e, target) => {
  if (typeof target !== 'string' || !target) return '无效路径'
  return shell.openPath(target)
})

ipcMain.handle('files:reveal', (_e, target) => {
  if (typeof target !== 'string' || !target) return false
  shell.showItemInFolder(target)
  return true
})

// ===== 本机图片库 =====

// 优先让系统缩略图服务解码（快且带 EXIF 方向），失败再退回完整解码
async function decodeImage(target, maxSide) {
  try {
    const img = await nativeImage.createThumbnailFromPath(target, { width: maxSide, height: maxSide })
    if (img && !img.isEmpty()) return img
  } catch {
    // 没有缩略图提供器 / 格式不支持
  }
  try {
    const img = nativeImage.createFromPath(target)
    return img && !img.isEmpty() ? img : null
  } catch {
    return null
  }
}

function hasAlpha(img) {
  try {
    const bmp = img.toBitmap()
    for (let i = 3; i < bmp.length; i += 4) {
      if (bmp[i] < 255) return true
    }
  } catch {
    // 读不到像素就当不透明
  }
  return false
}

function imageDataURL(img, maxSide, quality) {
  if (!img) return null
  try {
    const { width, height } = img.getSize()
    if (!width || !height) return null
    const scaled = width <= maxSide && height <= maxSide
      ? img
      : (width >= height ? img.resize({ width: maxSide, quality: 'good' }) : img.resize({ height: maxSide, quality: 'good' }))

    // 透明图（PNG 图标之类）保留 PNG，避免背景变黑；照片走 JPEG 省体积
    if (hasAlpha(scaled)) {
      return `data:image/png;base64,${scaled.toPNG().toString('base64')}`
    }
    return `data:image/jpeg;base64,${scaled.toJPEG(quality).toString('base64')}`
  } catch {
    return null
  }
}

// 缩略图缓存：滚动时同一张图不必反复解码
const thumbCache = new Map()
const THUMB_CACHE_MAX = 800

// 个人文件位置：桌面 / 文档 / 下载只看目录本身，图片 / 视频包含子文件夹
function personalMediaRoots() {
  const defs = [
    ['desktop', false],
    ['documents', false],
    ['downloads', false],
    ['pictures', true],
    ['videos', true],
  ]

  const roots = []
  for (const [key, recursive] of defs) {
    try {
      const dir = app.getPath(key)
      if (dir) roots.push({
        path: dir.toLowerCase().replace(/[\\/]+$/, '') + '\\',
        recursive,
      })
    } catch {
      // 某些系统上没有这个位置
    }
  }
  return roots
}

ipcMain.handle('photos:list', async () => {
  if (!fileIndex) return { images: [], status: null, personalRoots: [] }
  // 首次启动时缓存还在 worker 里加载，等索引 ready 再取，避免拿到空列表
  try {
    await fileIndex.init()
  } catch {
    // worker 挂了就用当前状态
  }
  const res = await fileIndex.media()
  return { ...res, personalRoots: personalMediaRoots() }
})

ipcMain.handle('photos:thumb', async (_e, target) => {
  if (typeof target !== 'string' || !target) return null
  if (thumbCache.has(target)) return thumbCache.get(target)

  const data = imageDataURL(await decodeImage(target, 360), 360, 78)

  if (thumbCache.size >= THUMB_CACHE_MAX) thumbCache.delete(thumbCache.keys().next().value)
  thumbCache.set(target, data)
  return data
})

ipcMain.handle('photos:view', async (_e, target) => {
  if (typeof target !== 'string' || !target) return null

  // 超大文件不预览，避免整张解码进内存
  try {
    const st = await fsp.stat(target)
    if (st.size > 80 * 1024 * 1024) return null
  } catch {
    return null
  }

  return imageDataURL(await decodeImage(target, 1280), 1280, 88)
})

ipcMain.handle('photos:open', (_e, target) => {
  if (typeof target !== 'string' || !target) return '无效路径'
  return shell.openPath(target)
})

app.whenReady().then(() => {
  createWindow()

  fileIndex = createFileIndex({
    cacheDir: app.getPath('userData'),
    onProgress: sendFileProgress,
  })
  fileIndex.init().catch(() => {})

  // macOS:点 dock 图标且没有窗口时重建
  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) createWindow()
  })
})

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') app.quit()
})
