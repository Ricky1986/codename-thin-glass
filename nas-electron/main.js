const { app, BrowserWindow, ipcMain, shell } = require('electron')
const path = require('path')
const fsp = require('fs/promises')
const { createFileIndex } = require('./file-index')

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

  win.loadFile(path.join(__dirname, 'renderer', 'index.html'))

  // 等首帧渲染好再显示,不闪白
  win.once('ready-to-show', () => win.show())

  // 最大化状态变化要同步给渲染进程,按钮图标才能在 □ / ❐ 之间切换
  const pushState = () => win && win.webContents.send('window:maximized', win.isMaximized())
  win.on('maximize', pushState)
  win.on('unmaximize', pushState)

  win.on('closed', () => { win = null })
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
