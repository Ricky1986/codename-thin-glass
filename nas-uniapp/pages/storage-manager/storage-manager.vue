<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { siteStore } from '@/stores/siteStore'

interface StorageEntry {
  key: string
}

const entries = ref<StorageEntry[]>([])
const storageInfo = ref({ currentSize: 0, limitSize: 0 })
const selectedKey = ref<string | null>(null)
const selectedValue = ref<string>('')
const showSystemKeys = ref(false)
const editing = ref(false)
const editValue = ref('')

const SYSTEM_PREFIXES = ['__DC', 'UNI_']

const filteredEntries = computed(() => {
  if (showSystemKeys.value) return entries.value
  return entries.value.filter(e => !SYSTEM_PREFIXES.some(p => e.key.startsWith(p)))
})

onMounted(() => {
  loadKeys()
})

function loadKeys() {
  try {
    const info = uni.getStorageInfoSync()
    storageInfo.value = { currentSize: info.currentSize, limitSize: info.limitSize }
    const list: StorageEntry[] = info.keys.map(key => ({ key }))
    list.sort((a, b) => a.key.localeCompare(b.key))
    entries.value = list
  } catch (e: any) {
    console.error('load storage failed:', e.message)
  }
}

function loadValue(key: string): string {
  try {
    const raw = uni.getStorageSync(key)
    return typeof raw === 'string' ? tryFormatJson(raw) : JSON.stringify(raw, null, 2)
  } catch {
    return String(uni.getStorageSync(key))
  }
}

function tryFormatJson(raw: string): string {
  try {
    const parsed = JSON.parse(raw)
    return JSON.stringify(parsed, null, 2)
  } catch {
    return raw
  }
}

function showEntry(entry: StorageEntry) {
  selectedKey.value = entry.key
  selectedValue.value = loadValue(entry.key)
}

function goBack() {
  selectedKey.value = null
  editing.value = false
}

function onEditInput(e: any) {
  editValue.value = e.detail.value
}

function startEdit() {
  editValue.value = selectedValue.value
  editing.value = true
}

function cancelEdit() {
  editing.value = false
}

function saveEdit() {
  uni.setStorageSync(selectedKey.value!, editValue.value)
  selectedValue.value = loadValue(selectedKey.value!)
  editing.value = false
  uni.showToast({ title: '已保存', icon: 'success' })
}

function kb(size: number): string {
  return (size / 1024).toFixed(1) + ' KB'
}

async function handleDelete(entry: StorageEntry) {
  const res = await uni.showModal({
    title: '删除',
    content: `确定要删除「${entry.key}」吗？`,
    cancelText: '取消',
    confirmText: '删除',
  })
  if (!res.confirm) return
  try {
    uni.removeStorageSync(entry.key)
    uni.showToast({ title: '已删除', icon: 'success' })
    loadKeys()
  } catch {
    uni.showToast({ title: '删除失败', icon: 'none' })
  }
}

async function handleClearAll() {
  const res = await uni.showModal({
    title: '确认',
    content: '将清空所有 uni.storage 存储数据，确定继续？',
    cancelText: '取消',
    confirmText: '清空',
  })
  if (!res.confirm) return
  try {
    uni.clearStorageSync()
    uni.showToast({ title: '已清空', icon: 'success' })
    loadKeys()
  } catch {
    uni.showToast({ title: '清空失败', icon: 'none' })
  }
}

async function handleInit() {
  const res = await uni.showModal({
    title: '初始化',
    content: '将覆盖写入默认初始化数据，确定继续？',
    cancelText: '取消',
    confirmText: '初始化',
  })
  if (!res.confirm) return
  try {
    uni.setStorageSync('instance_current_id', 1)
    uni.setStorageSync('instance_list', JSON.stringify([
      {
        id: 1,
        name: '本机',
        url: 'localhost',
        logo: '',
        access_token: '1',
        alias_name: '',
        mobile: '',
      },
    ]))

	// 演示站点
	const demo_siteStore_sites=[
      { id: 1, name: '百度日历', url: 'https://www.baidu.com/s?wd=%E6%97%A5%E5%8E%86', color: '#4e6ef2' },
      { id: 2, name: 'QQ', url: 'https://www.qq.com', color: '#12b7f5' },
      { id: 3, name: '清泉音乐', url: 'http://josephbee.cn', color: '#34c759' },
      { id: 4, name: 'hao123', url: 'https://www.hao123.com', color: '#ff9500' },
    ]

	// 演示桌面顺序
	const demo_desktop_grid=[2, -2, 4, -6, -1, 0, 0, 0, -3, -4, 1, 3, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]

    uni.setStorageSync('siteStore_sites_local', JSON.stringify(demo_siteStore_sites))

    uni.setStorageSync('desktop_grid_local', JSON.stringify(demo_desktop_grid))

    // siteStore 是模块级单例，存储改了它不会自己更新，必须手动重载
    siteStore.reload()
    uni.showToast({ title: '初始化完成', icon: 'success' })
    loadKeys()
    // 首页的 initGrid 只在 setup 时跑一次，要重建页面才会重新装载；延时让 toast 先显示完
    setTimeout(() => uni.reLaunch({ url: '/pages/home/home' }), 800)
  } catch {
    uni.showToast({ title: '初始化失败', icon: 'none' })
  }
}
</script>

<template>
  <view class="page">
    <!-- 列表视图 -->
    <template v-if="!selectedKey">
      <view class="info-bar">
        <text class="info-text">共 {{ filteredEntries.length }} / {{ entries.length }} 个 key，已用 {{ kb(storageInfo.currentSize) }} / {{ kb(storageInfo.limitSize) }}</text>
        <view class="toggle-btn" @tap="showSystemKeys = !showSystemKeys">
          <text class="toggle-text">{{ showSystemKeys ? '隐藏系统键' : '显示系统键' }}</text>
        </view>
      </view>

      <view v-if="filteredEntries.length === 0" class="empty">
        <text class="empty-text">暂无数据</text>
      </view>

      <scroll-view v-else class="list" scroll-y>
        <view
          v-for="entry in filteredEntries"
          :key="entry.key"
          class="entry-card"
          @tap="showEntry(entry)"
        >
          <text class="entry-key">{{ entry.key }}</text>
          <view class="entry-delete" @tap.stop="handleDelete(entry)">
            <text class="delete-text">删除</text>
          </view>
        </view>
      </scroll-view>

      <view class="action-btns">
        <view class="init-btn" @tap="handleInit">
          <text class="action-btn-text">初始化</text>
        </view>
        <view class="clear-btn" @tap="handleClearAll">
          <text class="action-btn-text">清空全部存储</text>
        </view>
      </view>
    </template>

    <!-- 详情视图 -->
    <template v-else>
      <view class="header">
        <view class="back-btn" @tap="goBack">
          <text class="back-text">← 返回</text>
        </view>
        <text class="title">{{ selectedKey }}</text>
        <view v-if="!editing" class="edit-btn" @tap="startEdit">
          <text class="edit-btn-text">编辑</text>
        </view>
        <view v-else class="edit-actions">
          <view class="edit-btn save" @tap="saveEdit">
            <text class="edit-btn-text">保存</text>
          </view>
          <view class="edit-btn cancel" @tap="cancelEdit">
            <text class="edit-btn-text">取消</text>
          </view>
        </view>
      </view>
      <view v-show="editing" class="editor-wrap">
        <textarea
          class="detail-editor"
          :value="editValue"
          @input="onEditInput"
          :maxlength="-1"
          :auto-height="true"
        />
      </view>
      <scroll-view v-show="!editing" class="detail-wrap" scroll-x scroll-y>
        <text class="detail-text">{{ selectedValue }}</text>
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

.info-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20rpx 24rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  margin-bottom: 24rpx;
}

.toggle-btn {
  flex-shrink: 0;
  padding: 8rpx 20rpx;
  border-radius: 8rpx;
  background-color: #333;
}

.toggle-text {
  color: #0a84ff;
  font-size: 24rpx;
}

.info-text {
  color: #999;
  font-size: 26rpx;
}

.empty {
  padding: 120rpx 0;
  text-align: center;
}

.empty-text {
  color: #666;
  font-size: 28rpx;
}

.list {
  flex: 1;
}

.entry-card {
  display: flex;
  align-items: center;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 24rpx 28rpx;
  margin-bottom: 12rpx;
}

.entry-key {
  color: #0a84ff;
  font-size: 28rpx;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.entry-delete {
  flex-shrink: 0;
  padding: 10rpx 20rpx;
  border-radius: 8rpx;
  background-color: #e53e3e;
  margin-left: 16rpx;
}

.delete-text {
  color: #fff;
  font-size: 22rpx;
}

.action-btns {
  margin-top: 40rpx;
  display: flex;
  gap: 24rpx;
}

.init-btn {
  flex: 1;
  padding: 24rpx 0;
  background-color: #0a84ff;
  border-radius: 12rpx;
  text-align: center;
}

.clear-btn {
  flex: 1;
  padding: 24rpx 0;
  background-color: #e53e3e;
  border-radius: 12rpx;
  text-align: center;
}

.action-btn-text {
  color: #fff;
  font-size: 30rpx;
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

.title {
  color: #fff;
  font-size: 30rpx;
  font-weight: bold;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.detail-wrap {
  flex: 1;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 24rpx;
  width: 100%;
  box-sizing: border-box;
}

.editor-wrap {
  width: 100%;
  box-sizing: border-box;
}

.detail-text {
  color: #fff;
  font-size: 24rpx;
  font-family: monospace;
  white-space: pre-wrap;
  word-break: break-all;
}

.detail-editor {
  flex: 1;
  color: #fff;
  font-size: 24rpx;
  font-family: monospace;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 24rpx;
  width: 100%;
  box-sizing: border-box;
  min-height: 400rpx;
}

.edit-btn {
  flex-shrink: 0;
  margin-left: 16rpx;
  padding: 8rpx 24rpx;
  border-radius: 8rpx;
  background-color: #0a84ff;
}

.edit-btn.save {
  background-color: #30d158;
}

.edit-btn.cancel {
  background-color: #333;
}

.edit-btn-text {
  color: #fff;
  font-size: 26rpx;
}

.edit-actions {
  flex-shrink: 0;
  margin-left: 16rpx;
  display: flex;
  gap: 12rpx;
}
</style>
