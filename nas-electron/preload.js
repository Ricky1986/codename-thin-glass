const { contextBridge, ipcRenderer } = require('electron')

// 渲染进程只需要窗口控制这几件事。界面本身是纯静态的,不碰文件系统。
contextBridge.exposeInMainWorld('nasAPI', {
  minimize: () => ipcRenderer.send('window:minimize'),
  toggleMaximize: () => ipcRenderer.send('window:toggle-maximize'),
  close: () => ipcRenderer.send('window:close'),
  togglePin: () => ipcRenderer.invoke('window:toggle-pin'),
  onMaximized: (cb) => ipcRenderer.on('window:maximized', (_e, v) => cb(v)),
})
