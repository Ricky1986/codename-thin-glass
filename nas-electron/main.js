const { app, BrowserWindow, ipcMain } = require('electron')
const path = require('path')

/** @type {BrowserWindow|null} */
let win = null

function createWindow() {
  win = new BrowserWindow({
    width: 1240,
    height: 800,
    minWidth: 940,
    minHeight: 600,
    // 自绘标题栏:界面里的 .titlebar 自己画按钮
    frame: false,
    // 和 CSS 的 --bg 保持一致,避免启动瞬间白屏闪一下
    backgroundColor: '#14151c',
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

  // 最大化状态变化要同步给渲染进程,按钮图标才能在 ▢ / ❐ 之间切换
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

app.whenReady().then(() => {
  createWindow()
  // macOS:点 dock 图标且没有窗口时重建
  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) createWindow()
  })
})

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') app.quit()
})
