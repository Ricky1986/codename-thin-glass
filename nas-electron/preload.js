const { contextBridge, ipcRenderer } = require('electron')

// 渲染进程只需要窗口控制，以及本机文件搜索这几件事。
contextBridge.exposeInMainWorld('nasAPI', {
  versions: {
    electron: process.versions.electron || '',
    chromium: process.versions.chrome || '',
  },
  minimize: () => ipcRenderer.send('window:minimize'),
  toggleMaximize: () => ipcRenderer.send('window:toggle-maximize'),
  close: () => ipcRenderer.send('window:close'),
  togglePin: () => ipcRenderer.invoke('window:toggle-pin'),
  onMaximized: (cb) => ipcRenderer.on('window:maximized', (_e, v) => cb(v)),
  openSettings: () => ipcRenderer.invoke('settings:open'),
  closeSettings: () => ipcRenderer.send('settings:close'),
  files: {
    search: (query) => ipcRenderer.invoke('files:search', query),
    stat: (targets) => ipcRenderer.invoke('files:stat', targets),
    status: () => ipcRenderer.invoke('files:status'),
    reindex: () => ipcRenderer.invoke('files:reindex'),
    open: (target) => ipcRenderer.invoke('files:open', target),
    reveal: (target) => ipcRenderer.invoke('files:reveal', target),
    onProgress: (cb) => ipcRenderer.on('files:progress', (_e, v) => cb(v)),
  },
  photos: {
    list: () => ipcRenderer.invoke('photos:list'),
    thumb: (target) => ipcRenderer.invoke('photos:thumb', target),
    view: (target) => ipcRenderer.invoke('photos:view', target),
    open: (target) => ipcRenderer.invoke('photos:open', target),
  },
})
