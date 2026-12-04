/* ============================================================
   文件索引 worker：索引和搜索都跑在这里，不占用 Electron 主进程
   ============================================================ */

const { parentPort, workerData } = require('worker_threads')
const { createFileIndex } = require('./file-index-core')

const core = createFileIndex({
  cacheDir: workerData && workerData.cacheDir,
  roots: workerData && workerData.roots,
  onProgress: (status) => parentPort.postMessage({ type: 'progress', status }),
})

core.init().then(() => {
  parentPort.postMessage({ type: 'ready', status: core.status() })
}).catch((err) => {
  parentPort.postMessage({ type: 'ready', status: core.status(), error: String(err && err.message || err) })
})

parentPort.on('message', (msg) => {
  if (!msg || typeof msg !== 'object' || msg.id == null) return

  const { id, type } = msg
  try {
    if (type === 'search') {
      parentPort.postMessage({ id, ok: true, result: core.search(msg.query) })
    } else if (type === 'images') {
      core.images()
        .then((result) => parentPort.postMessage({ id, ok: true, result }))
        .catch((err) => parentPort.postMessage({ id, ok: false, error: String(err && err.message || err) }))
    } else if (type === 'status') {
      parentPort.postMessage({ id, ok: true, result: core.status() })
    } else if (type === 'rebuild') {
      parentPort.postMessage({ id, ok: true, result: core.rebuild() })
    }
  } catch (err) {
    parentPort.postMessage({ id, ok: false, error: String(err && err.message || err) })
  }
})
