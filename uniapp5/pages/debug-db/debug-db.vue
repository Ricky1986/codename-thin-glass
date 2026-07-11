<script setup lang="ts">
import { ref, onMounted } from 'vue'

interface TableInfo {
  name: string
  rows: Record<string, any>[]
  columns: string[]
}

const tables = ref<TableInfo[]>([])
const currentTable = ref<TableInfo | null>(null)

onMounted(async () => {
  await loadAll()
})

async function loadAll() {
  // 先确保 instanceStore 已初始化（会执行 CREATE TABLE + ALTER TABLE migration）
  // 否则 db-debug 自己打开数据库时 instanceStore 可能还持有连接，导致 ALTER TABLE 被锁
  try {
    const { instanceStore } = await import('@/stores/instanceStore')
    await instanceStore.load()
  } catch {}

  const hasPlus = typeof plus !== 'undefined' && plus.sqlite

  if (hasPlus) {
    try {
      await loadFromSqlite()
      if (tables.value.length > 0) return
    } catch {}
  }
  loadFromStorage()
}

// ---- Android SQLite ----
function openDB(): Promise<any> {
  return new Promise((resolve, reject) => {
    plus.sqlite.openDatabase({
      name: 'claycms',
      path: '_doc/claycms.db',
      success: (d: any) => resolve(d),
      fail: reject,
    })
  })
}

function dbExec(db: any, sql: string): Promise<void> {
  return new Promise((resolve, reject) => {
    db.executeSql(sql, [], () => resolve(), reject)
  })
}

function dbSelect(db: any, sql: string, args: any[] = []): Promise<Record<string, any>[]> {
  return new Promise((resolve, reject) => {
    db.selectSql(sql, args, (rows: any[]) => resolve(rows), reject)
  })
}

async function loadFromSqlite() {
  try {
    const db = await openDB()
    const tableRows = await dbSelect(
      db,
      "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name",
    )
    const list: TableInfo[] = []
    for (const t of tableRows) {
      const rows = await dbSelect(db, `SELECT * FROM "${t.name}"`)
      const columnSet = new Set<string>()
      rows.forEach((r: any) => Object.keys(r).forEach(k => columnSet.add(k)))
      const columns = [...columnSet]
      list.push({ name: t.name, rows, columns })
    }
    tables.value = list
  } catch (e: any) {
    console.error('sqlite load failed:', e.message)
  }
}

// ---- uni 本地存储回退（Android / H5 / 小程序） ----
function loadFromStorage() {
  const list: TableInfo[] = []
  try {
    const { keys } = uni.getStorageInfoSync()
    for (const key of keys) {
      // 只展示 claycms 相关的
      if (!key.startsWith('instanceStore_') && !key.startsWith('claycms_') && !key.startsWith('siteStore_')) continue
      try {
        const raw = uni.getStorageSync(key)
        const parsed = JSON.parse(raw)
        const rows = Array.isArray(parsed) ? parsed : [parsed]
        const columnSet = new Set<string>()
        rows.forEach((r: any) => Object.keys(r).forEach(k => columnSet.add(k)))
        const columns = [...columnSet]
        list.push({ name: key, rows, columns })
      } catch {
        list.push({ name: key, rows: [{ value: String(raw) }], columns: ['value'] })
      }
    }
  } catch (e: any) {
    console.error('storage load failed:', e.message)
  }
  tables.value = list
}

function showTable(table: TableInfo) {
  currentTable.value = table
}

function goBack() {
  currentTable.value = null
}

async function resetDatabase() {
  const res = await uni.showModal({
    title: '确认',
    content: '将删除所有实例数据并恢复为初始状态，确定继续？',
  })
  if (!res.confirm) return

  try {
    const { instanceStore } = await import('@/stores/instanceStore')
    await instanceStore.reset()
    uni.showToast({ title: '数据库已初始化', icon: 'success' })
  } catch (e: any) {
    uni.showToast({ title: '初始化失败: ' + e.message, icon: 'none' })
    return
  }

  await loadAll()
}
</script>

<template>
  <view class="page">
    <!-- 表列表 -->
    <template v-if="!currentTable">
      <text class="title">数据库表</text>
      <view v-if="tables.length === 0" class="empty">
        <text class="empty-text">暂无数据</text>
      </view>
      <view
        v-for="t in tables"
        :key="t.name"
        class="table-card"
        @tap="showTable(t)"
      >
        <text class="table-name">{{ t.name }}</text>
        <text class="table-count">{{ t.rows.length }} 行</text>
      </view>

      <view class="reset-btn" @tap="resetDatabase">
        <text class="reset-btn-text">初始化数据库</text>
      </view>
    </template>

    <!-- 表数据 -->
    <template v-else>
      <view class="header">
        <view class="back-btn" @tap="goBack">
          <text class="back-text">← 返回</text>
        </view>
        <text class="title">{{ currentTable.name }}</text>
      </view>

      <view v-if="currentTable.rows.length === 0" class="empty">
        <text class="empty-text">空表</text>
      </view>

      <scroll-view v-else class="table-wrap" scroll-x scroll-y>
        <view class="table">
          <!-- 表头 -->
          <view class="table-row table-header">
            <view class="table-cell td-num"><text>#</text></view>
            <view v-for="col in currentTable.columns" :key="col" class="table-cell th-cell">
              <text>{{ col }}</text>
            </view>
          </view>
          <!-- 数据行 -->
          <view v-for="(row, i) in currentTable.rows" :key="i" class="table-row">
            <view class="table-cell td-num"><text>{{ i + 1 }}</text></view>
            <view v-for="col in currentTable.columns" :key="col" class="table-cell td-cell">
              <text>{{ row[col] }}</text>
            </view>
          </view>
        </view>
      </scroll-view>
    </template>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background-color: #111;
  padding: 32rpx;
}

.title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
  display: block;
  margin-bottom: 24rpx;
}

.header {
  display: flex;
  align-items: center;
  margin-bottom: 24rpx;
}

.back-btn {
  margin-right: 24rpx;
  padding: 8rpx 16rpx;
}

.back-text {
  color: #0a84ff;
  font-size: 28rpx;
}

.empty {
  padding: 80rpx 0;
  text-align: center;
}

.empty-text {
  color: #666;
  font-size: 28rpx;
}

.table-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 28rpx 32rpx;
  margin-bottom: 16rpx;
}

.table-name {
  color: #0a84ff;
  font-size: 30rpx;
}

.table-count {
  color: #666;
  font-size: 26rpx;
}

.table-wrap {
  flex: 1;
}

.table {
  display: table;
  width: max-content;
  min-width: 100%;
  border-collapse: collapse;
}

.table-row {
  display: table-row;
  white-space: nowrap;
}

.table-header {
  position: sticky;
  top: 0;
  z-index: 1;
}

.table-cell {
  display: table-cell;
  padding: 16rpx 20rpx;
  font-size: 24rpx;
  border: 1rpx solid #222;
  text-align: left;
  white-space: nowrap;
}

.th-cell {
  color: #999;
  font-weight: bold;
  background-color: #1a1a1a;
}

.td-cell {
  color: #fff;
}

.td-num {
  color: #666;
  text-align: center;
}

.reset-btn {
  margin-top: 40rpx;
  padding: 24rpx 0;
  background-color: #0a84ff;
  border-radius: 12rpx;
  text-align: center;
}

.reset-btn-text {
  color: #fff;
  font-size: 30rpx;
}
</style>
