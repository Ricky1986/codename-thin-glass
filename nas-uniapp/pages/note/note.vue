<script setup lang="ts">
import { ref, computed } from 'vue'
import { onLoad, onShow } from '@dcloudio/uni-app'
import { noteStore } from '@/stores/noteStore'
import { request } from '@/utils/api'

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0

interface NoteItem {
  id: number
  content: string
  date: string
  pinned: boolean
}

const notes = ref<NoteItem[]>([])
const loading = ref(true)
const error = ref(false)
const firstLoad = ref(true)

function formatTime(ts: number): string {
  const d = new Date(ts)
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

async function fetchNotes(showLoading = true) {
  if (showLoading) {
    loading.value = true
  }
  error.value = false
  try {
    const res = await request({
      url: '/note/list',
      method: 'GET',
    })
    const list = (res.data as any).data as any[]
    notes.value = (list || []).map(item => ({
      id: item.note_id,
      content: item.content,
      date: formatTime(item.created_time),
      pinned: item.is_pinned === 1,
    }))
    noteStore.notes = notes.value
  } catch {
    if (showLoading) error.value = true
  } finally {
    loading.value = false
  }
}

onLoad(() => {
  fetchNotes()
})

onShow(() => {
  if (firstLoad.value) {
    firstLoad.value = false
    return
  }
  fetchNotes(false)
})

const pinnedNotes = computed(() => notes.value.filter(n => n.pinned))
const normalNotes = computed(() => notes.value.filter(n => !n.pinned))

const showPinned = ref(false)

function togglePinned() {
  showPinned.value = !showPinned.value
}

function previewLineOne(content: string): string {
  return content.split('\n')[0] || ''
}

function previewLineTwo(content: string): string {
  const lines = content.split('\n')
  for (let i = 1; i < lines.length; i++) {
    if (lines[i].trim()) return lines[i]
  }
  return ''
}

function goDetail(id: number) {
  uni.navigateTo({ url: `/pages/note-detail/note-detail?id=${id}` })
}
function goCompose() {
  uni.navigateTo({ url: '/pages/note-detail/note-detail?id=-1' })
}
function goHome() {
  uni.navigateBack()
}
</script>

<template>
  <view class="page" :style="{ paddingTop: `calc(${statusBarHeight}px + 88rpx)` }">
    <!-- 自定义导航栏 -->
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-inner">
        <text class="nav-title">笔记</text>
        <view class="nav-refresh-btn" @tap="fetchNotes">
          <text class="nav-refresh-text">刷新</text>
        </view>
        <view class="nav-actions">
          <view class="close-btn" @tap="goHome">
            <view class="close-dot" />
          </view>
        </view>
      </view>
    </view>
    <!-- 加载中 -->
    <view v-if="loading" class="status">
      <text class="status-text">加载中...</text>
    </view>

    <!-- 加载失败 -->
    <view v-else-if="error" class="status" @tap="fetchNotes">
      <text class="status-text">加载失败，点击重试</text>
    </view>

    <!-- 列表 -->
    <template v-else>
      <!-- 置顶 -->
      <view v-if="pinnedNotes.length" class="section">
        <view class="section-header" @tap="togglePinned">
          <view class="section-header-left">
            <text class="section-title">置顶</text>
            <text class="section-arrow">{{ showPinned ? '▾' : '▸' }}</text>
          </view>
          <text class="section-count">{{ pinnedNotes.length }}</text>
        </view>
        <view v-if="showPinned" class="note-list">
          <view v-for="note in pinnedNotes" :key="note.id" class="note-card" @tap="goDetail(note.id)">
            <text class="note-line-one">{{ previewLineOne(note.content) }}</text>
            <text class="note-line-two">{{ previewLineTwo(note.content) }}</text>
            <view class="note-footer">
              <text class="note-date">{{ note.date }}</text>
            </view>
          </view>
        </view>
      </view>

      <!-- 笔记 -->
      <view v-if="normalNotes.length" class="section">
        <view class="section-header">
          <text class="section-title">笔记</text>
        </view>
        <view class="note-list">
          <view v-for="note in normalNotes" :key="note.id" class="note-card" @tap="goDetail(note.id)">
            <text class="note-line-one">{{ previewLineOne(note.content) }}</text>
            <text class="note-line-two">{{ previewLineTwo(note.content) }}</text>
            <view class="note-footer">
              <text class="note-date">{{ note.date }}</text>
            </view>
          </view>
        </view>
      </view>

      <!-- 空数据 -->
      <view v-if="!notes.length" class="status">
        <text class="status-text">暂无笔记</text>
      </view>
    </template>

    <!-- 撰写按钮 -->
    <view class="compose-btn" @tap="goCompose">
      <text class="compose-icon">✎</text>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  padding: 24rpx;
  background-color: $uni-bg-color-grey;
}

.status {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 60vh;
}

.status-text {
  font-size: $uni-font-size-base;
  color: $uni-text-color-grey;
}

.section {
  margin-bottom: 32rpx;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16rpx 8rpx;
  margin-bottom: 16rpx;
}

.section-header-left {
  display: flex;
  align-items: center;
  gap: 8rpx;
}

.section-arrow {
  font-size: 28rpx;
  color: $uni-text-color-grey;
  line-height: 1;
}

.section-title {
  font-size: $uni-font-size-sm;
  font-weight: 600;
  color: $uni-text-color-grey;
  text-transform: uppercase;
  letter-spacing: 2rpx;
}

.section-count {
  font-size: 22rpx;
  color: #666;
  background-color: #2c2c2e;
  padding: 2rpx 14rpx;
  border-radius: 20rpx;
}

.note-list {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.note-card {
  padding: 28rpx 32rpx;
  background-color: $uni-bg-color;
  border-radius: 16rpx;
}

.note-line-one {
  font-size: 32rpx;
  font-weight: 600;
  color: $uni-text-color;
  line-height: 1.6;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.note-line-two {
  font-size: 28rpx;
  color: $uni-text-color-grey;
  line-height: 1.6;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.note-content {
  display: none;
}

.note-footer {
  display: flex;
  justify-content: flex-start;
}

.note-date {
  font-size: $uni-font-size-sm;
  color: $uni-text-color-grey;
}

.nav-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 9999;
  background-color: #000;
}

.nav-inner {
  height: 88rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 24rpx;
  position: relative;
}

.nav-title {
  position: absolute;
  left: 40rpx;
  color: #fff;
  font-size: 34rpx;
  font-weight: 600;
}

.nav-actions {
  position: absolute;
  right: 24rpx;
  display: flex;
  align-items: center;
  gap: 16rpx;
}

.nav-refresh-btn {
  position: absolute;
  left: 124rpx;
  height: 44rpx;
  padding: 0 16rpx;
  border-radius: 22rpx;
  background-color: rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
}

.nav-refresh-text {
  color: #fff;
  font-size: 22rpx;
}

.close-btn {
  width: 60rpx;
  height: 60rpx;
  border-radius: 50%;
  background-color: rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot {
  width: 28rpx;
  height: 28rpx;
  border-radius: 50%;
  border: 3rpx solid #fff;
  background-color: transparent;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot::after {
  content: '';
  width: 8rpx;
  height: 8rpx;
  border-radius: 50%;
  background-color: #fff;
}

.compose-btn {
  position: fixed;
  right: 80rpx;
  bottom: 120rpx;
  width: 120rpx;
  height: 120rpx;
  border-radius: 50%;
  background-color: $uni-color-primary;
  box-shadow: 0 4rpx 20rpx rgba(10, 132, 255, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 999;
}

.compose-icon {
  color: #fff;
  font-size: 56rpx;
}
</style>
