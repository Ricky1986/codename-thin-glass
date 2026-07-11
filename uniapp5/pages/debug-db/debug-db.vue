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
  const hasPlus = typeof plus !== 'undefined' && plus.sqlite

  if (hasPlus) {
    await loadFromSqlite()
  } else {
    loadFromStorage()
  }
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

// ---- H5 localStorage ----
function loadFromStorage() {
  const list: TableInfo[] = []
  for (let i = 0; i < localStorage.length; i++) {
    const key = localStorage.key(i)!
    // 只展示 claycms 相关的
    if (!key.startsWith('instanceStore_') && !key.startsWith('claycms_')) continue
    try {
      const raw = localStorage.getItem(key)!
      const parsed = JSON.parse(raw)
      const rows = Array.isArray(parsed) ? parsed : [parsed]
      const columnSet = new Set<string>()
      rows.forEach(r => Object.keys(r).forEach(k => columnSet.add(k)))
      const columns = [...columnSet]
      list.push({ name: key, rows, columns })
    } catch {
      list.push({ name: key, rows: [{ value: localStorage.getItem(key) }], columns: ['value'] })
    }
  }
  tables.value = list
}

function showTable(table: TableInfo) {
  currentTable.value = table
}

function goBack() {
  currentTable.value = null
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
        <table class="table">
          <tr>
            <th>#</th>
            <th v-for="col in currentTable.columns" :key="col">{{ col }}</th>
          </tr>
          <tr v-for="(row, i) in currentTable.rows" :key="i">
            <td class="td-num">{{ i + 1 }}</td>
            <td v-for="col in currentTable.columns" :key="col">{{ row[col] }}</td>
          </tr>
        </table>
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
  border-collapse: collapse;
  white-space: nowrap;

  th, td {
    padding: 16rpx 20rpx;
    font-size: 24rpx;
    border: 1rpx solid #222;
    text-align: left;
  }

  th {
    color: #999;
    font-weight: bold;
    background-color: #1a1a1a;
  }

  td {
    color: #fff;
  }

  .td-num {
    color: #666;
    text-align: center;
  }
}
</style>
