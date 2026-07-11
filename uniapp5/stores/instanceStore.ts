import { reactive } from 'vue'

export interface Instance {
  id: number
  name: string
  url: string
  logo: string
}

const DB_NAME = 'claycms'
const TABLE = 'instances'
const STORAGE_KEY = 'instanceStore_instances'

// ---- SQLite backend (app-plus) ----
let db: any = null

function openDB(): Promise<any> {
  return new Promise((resolve, reject) => {
    if (db) return resolve(db)
    plus.sqlite.openDatabase({
      name: DB_NAME,
      path: '_doc/claycms.db',
      success: (d: any) => { db = d; resolve(db) },
      fail: reject,
    })
  })
}

function exec(sql: string, args: any[] = []): Promise<void> {
  return new Promise((resolve, reject) => {
    db.executeSql(sql, args, () => resolve(), reject)
  })
}

function select(sql: string, args: any[] = []): Promise<Record<string, any>[]> {
  return new Promise((resolve, reject) => {
    db.selectSql(sql, args, (rows: any[]) => resolve(rows), reject)
  })
}

const SETTINGS_TABLE = 'settings'

async function initDB() {
  await openDB()
  await exec(
    `CREATE TABLE IF NOT EXISTS ${TABLE} (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      url TEXT NOT NULL DEFAULT '',
      logo TEXT NOT NULL DEFAULT ''
    )`,
  )
  // 迁移：旧表可能没有 logo 列
  try {
    await exec(`ALTER TABLE ${TABLE} ADD COLUMN logo TEXT NOT NULL DEFAULT ''`)
  } catch {}
  await exec(
    `CREATE TABLE IF NOT EXISTS ${SETTINGS_TABLE} (
      key TEXT PRIMARY KEY,
      value TEXT NOT NULL
    )`,
  )
  const rows = await select(`SELECT COUNT(*) as cnt FROM ${TABLE}`)
  if (rows[0].cnt === 0) {
    await exec(`INSERT INTO ${TABLE} (name, url, logo) VALUES ('本机', 'localhost', '')`)
    await exec(`INSERT INTO ${TABLE} (name, url, logo) VALUES ('可类云', 'http://192.168.31.157:8000', '')`)
  }
}

async function getSetting(key: string): Promise<string | null> {
  const rows = await select(`SELECT value FROM ${SETTINGS_TABLE} WHERE key=?`, [key])
  return rows.length ? rows[0].value : null
}

async function setSetting(key: string, value: string) {
  await exec(`INSERT OR REPLACE INTO ${SETTINGS_TABLE} (key, value) VALUES (?, ?)`, [key, value])
}

const sqliteBackend = {
  async load(): Promise<Instance[]> {
    await initDB()
    return (await select(`SELECT * FROM ${TABLE} ORDER BY id`)) as Instance[]
  },
  async add(name: string, url: string, logo: string) {
    await exec(`INSERT INTO ${TABLE} (name, url, logo) VALUES (?, ?, ?)`, [name, url, logo])
  },
  async remove(id: number) {
    await exec(`DELETE FROM ${TABLE} WHERE id=?`, [id])
  },
  async getCurrentId(): Promise<number> {
    await initDB()
    const v = await getSetting('currentInstanceId')
    return v ? Number(v) : 1
  },
  async setCurrentId(id: number) {
    await initDB()
    await setSetting('currentInstanceId', String(id))
  },
}

// ---- storage fallback (H5 / no plus) ----
function storageLoad(): Instance[] {
  try {
    const raw = uni.getStorageSync(STORAGE_KEY)
    if (raw) return JSON.parse(raw)
  } catch {}
  return [
    { id: 1, name: '本机', url: 'localhost', logo: '' },
    { id: 2, name: '可类云', url: 'http://192.168.31.157:8000', logo: '' },
  ]
}

function storageSave(instances: Instance[]) {
  uni.setStorageSync(STORAGE_KEY, JSON.stringify(instances))
}

let storageId = 0

const CURRENT_KEY = 'instanceStore_currentId'

function loadCurrentId(): number {
  try {
    const v = uni.getStorageSync(CURRENT_KEY)
    if (v != null) return Number(v)
  } catch {}
  return 1
}

function saveCurrentId(id: number) {
  uni.setStorageSync(CURRENT_KEY, id)
}

const storageBackend = {
  async load(): Promise<Instance[]> {
    const list = storageLoad()
    storageId = list.reduce((max, i) => Math.max(max, i.id), 0)
    return list
  },
  async add(name: string, url: string, logo: string) {
    const list = storageLoad()
    list.push({ id: ++storageId, name, url, logo })
    storageSave(list)
  },
  async remove(id: number) {
    storageSave(storageLoad().filter(i => i.id !== id))
  },
  async getCurrentId(): Promise<number> {
    return loadCurrentId()
  },
  async setCurrentId(id: number) {
    saveCurrentId(id)
  },
}

// ---- pick backend with fallback ----
const hasPlus = typeof plus !== 'undefined' && plus.sqlite
let backend = hasPlus ? sqliteBackend : storageBackend
let initFailed = false

function trySqliteFirst(): typeof backend {
  return {
    async load() {
      if (initFailed) return storageBackend.load()
      try {
        return await sqliteBackend.load()
      } catch (e: any) {
        console.error('sqlite load failed, using storage fallback:', e.message)
        initFailed = true
        return storageBackend.load()
      }
    },
    async add(name: string, url: string, logo: string) {
      if (initFailed) return storageBackend.add(name, url, logo)
      try {
        return await sqliteBackend.add(name, url, logo)
      } catch (e: any) {
        console.error('sqlite add failed:', e.message)
        initFailed = true
        return storageBackend.add(name, url, logo)
      }
    },
    async remove(id: number) {
      if (initFailed) return storageBackend.remove(id)
      try {
        return await sqliteBackend.remove(id)
      } catch (e: any) {
        console.error('sqlite remove failed:', e.message)
        initFailed = true
        return storageBackend.remove(id)
      }
    },
    async getCurrentId() {
      if (initFailed) return storageBackend.getCurrentId()
      try {
        return await sqliteBackend.getCurrentId()
      } catch {
        initFailed = true
        return storageBackend.getCurrentId()
      }
    },
    async setCurrentId(id: number) {
      if (initFailed) return storageBackend.setCurrentId(id)
      try {
        return await sqliteBackend.setCurrentId(id)
      } catch {
        initFailed = true
        return storageBackend.setCurrentId(id)
      }
    },
  }
}
if (hasPlus) backend = trySqliteFirst()

export const instanceStore = reactive({
  instances: [] as Instance[],
  ready: false,
  currentId: 1,
  switchMessage: '',

  async setCurrent(id: number) {
    this.currentId = id
    await backend.setCurrentId(id)
  },

  async load() {
    this.instances = await backend.load()
    this.currentId = await backend.getCurrentId()
    this.ready = true
  },

  async add(name: string, url: string, logo: string = '') {
    await backend.add(name, url, logo)
    await this.load()
  },

  async remove(id: number) {
    await backend.remove(id)
    await this.load()
  },
})
