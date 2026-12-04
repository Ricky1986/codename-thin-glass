/* ============================================================
   文件索引的 Electron 侧包装：
   worker 线程里持有索引并执行搜索，这里只负责消息收发
   ============================================================ */

const path = require('path')
const { Worker } = require('worker_threads')

const WORKER_FILE = path.join(__dirname, 'file-index-worker.js')

function createFileIndex({ cacheDir, onProgress, roots } = {}) {
  const worker = new Worker(WORKER_FILE, {
    workerData: { cacheDir, roots },
  })

  let seq = 0
  const pending = new Map()
  let latestStatus = {
    scanning: false,
    scanned: 0,
    files: 0,
    dirs: 0,
    drives: [],
    builtAt: 0,
  }

  let readyResolve
  let readyReject
  let dead = false
  const ready = new Promise((resolve, reject) => {
    readyResolve = resolve
    readyReject = reject
  })

  function failAll(err) {
    dead = true
    for (const { reject } of pending.values()) reject(err)
    pending.clear()
    readyReject(err)
  }

  worker.on('message', (msg) => {
    if (!msg || typeof msg !== 'object') return

    if (msg.type === 'progress') {
      latestStatus = msg.status
      if (onProgress) onProgress(msg.status)
      return
    }

    if (msg.type === 'ready') {
      latestStatus = msg.status || latestStatus
      readyResolve(latestStatus)
      return
    }

    if (msg.id != null && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id)
      pending.delete(msg.id)
      if (msg.ok) resolve(msg.result)
      else reject(new Error(msg.error || 'files worker error'))
    }
  })

  worker.on('error', failAll)
  worker.on('exit', (code) => {
    if (code !== 0) failAll(new Error(`files worker exited with code ${code}`))
  })

  function call(type, payload) {
    if (dead) return Promise.reject(new Error('files worker unavailable'))
    return new Promise((resolve, reject) => {
      const id = ++seq
      pending.set(id, { resolve, reject })
      worker.postMessage({ id, type, ...payload })
    })
  }

  return {
    init: () => ready,
    rebuild: () => call('rebuild'),
    search: (query) => call('search', { query }),
    images: () => call('images'),
    status: () => latestStatus,
  }
}

module.exports = { createFileIndex }
