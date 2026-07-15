<script setup lang="ts">
import { ref, onUnmounted } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { noteStore } from '@/stores/noteStore'
import { request } from '@/utils/api'

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0

interface NoteItem {
  id: number
  content: string
  date: string
  pinned: boolean
}

const note = ref<NoteItem | null>(null)
const content = ref('')
const savedContent = ref('')
const saving = ref(false)

const AUTO_SAVE_INTERVAL = 30
const timer = setInterval(() => {
  if (hasChanges() && !saving.value) {
    handleSave()
  }
}, AUTO_SAVE_INTERVAL * 1000)

onUnmounted(() => {
  clearInterval(timer)
})

onLoad((options) => {
  const id = Number(options?.id)
  if (id === -1) {
    note.value = { id: -1, content: '', date: '', pinned: false }
    content.value = ''
    savedContent.value = ''
  } else {
    const found = noteStore.notes.find(n => n.id === id)
    note.value = found ?? null
    if (found) {
      content.value = found.content
      savedContent.value = found.content
    }
  }
})

const hasChanges = () => content.value !== savedContent.value

async function handleSave() {
  if (!hasChanges() || saving.value) return

  saving.value = true
  try {
    const res = await request({
      url: '/note/save',
      method: 'POST',
      data: { note_id: note.value!.id, content: content.value },
    })
    if ((res.data as any).code === 200) {
      note.value!.id = (res.data as any).data.note_id
      savedContent.value = content.value
    }
  } catch {
    uni.showToast({ title: '保存失败', icon: 'error' })
  } finally {
    saving.value = false
  }
}

const menuVisible = ref(false)

function handleMore() {
  menuVisible.value = !menuVisible.value
}

function handleMenuClick(action: 'pin' | 'unpin') {
  menuVisible.value = false
  if (action === 'pin') {
    pin()
  } else if (action === 'unpin') {
    unpin()
  }
}

async function pin() {
  if (!note.value) return
  try {
    const res = await request({
      url: '/note/op',
      method: 'POST',
      data: { note_id: note.value.id, action: 'pin' },
    })
    if ((res.data as any).code === 200) {
      note.value.pinned = true
      uni.showToast({ title: '已置顶', icon: 'none' })
    }
  } catch {
    uni.showToast({ title: '操作失败', icon: 'error' })
  }
}

async function unpin() {
  if (!note.value) return
  try {
    const res = await request({
      url: '/note/op',
      method: 'POST',
      data: { note_id: note.value.id, action: 'unpin' },
    })
    if ((res.data as any).code === 200) {
      note.value.pinned = false
      uni.showToast({ title: '已取消置顶', icon: 'none' })
    }
  } catch {
    uni.showToast({ title: '操作失败', icon: 'error' })
  }
}

function goBack() {
  uni.navigateBack()
}

function goHome() {
  uni.navigateBack({ delta: 2 })
}

</script>

<template>
  <view class="page" :style="{ top: `calc(${statusBarHeight}px + 88rpx)` }">
    <!-- 自定义导航栏 -->
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-inner">
        <view class="back-btn" @tap="goBack">
          <text class="back-arrow">‹</text>
        </view>
        <text class="nav-title">笔记详情</text>
        <view class="close-btn" @tap="goHome">
          <view class="close-dot" />
        </view>
      </view>
    </view>
    <!-- 未找到 -->
    <view v-if="!note" class="status">
      <text class="status-text">笔记不存在</text>
    </view>

    <!-- 编辑模式 -->
    <view v-else class="detail">
      <view class="meta">
        <text class="date">{{ note.date }}</text>
        <view class="meta-actions">
          <button
            class="save-btn"
            :disabled="!hasChanges() || saving"
            :loading="saving"
            @tap="handleSave"
          >
            {{ hasChanges() ? '保存' : '已保存' }}
          </button>
          <view class="more-wrapper">
            <text class="more-btn" @tap="handleMore">···</text>
            <view v-if="menuVisible" class="popup-menu">
              <view
                v-if="!note.pinned"
                class="popup-item"
                @tap="handleMenuClick('pin')"
              >
                <text>置顶</text>
              </view>
              <view
                v-if="note.pinned"
                class="popup-item"
                @tap="handleMenuClick('unpin')"
              >
                <text>取消置顶</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <textarea
        v-model="content"
        class="editor"
        placeholder="输入内容..."
        maxlength="10000"
        auto-height
        cursor-spacing="120"
        :adjust-position="false"
      />
    </view>

    <!-- 点击遮罩关闭菜单 -->
    <view v-if="menuVisible" class="menu-mask" @tap="menuVisible = false" />
  </view>
</template>

<style lang="scss" scoped>
.page {
	  display: flex;
  flex-direction: column;
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: $uni-bg-color;
  overflow-y: auto;
  padding: 32rpx;

  // 强制滚动条始终显示（Android 默认会自动隐藏）
  &::-webkit-scrollbar {
    width: 8rpx;
  }

  &::-webkit-scrollbar-track {
    background: transparent;
  }

  &::-webkit-scrollbar-thumb {
    background-color: rgba(255, 255, 255, 0.25);
    border-radius: 4rpx;
  }
}

.status {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 60vh;
}

.status-text {
  font-size: 36rpx;
  color: $uni-text-color-grey;
}

.detail {
  margin: 0;
}

.meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 32rpx;
  margin-bottom: 32rpx;
  border-bottom: 1px solid #333;
}

.date {
  font-size: 28rpx;
  color: $uni-text-color-grey;
}

.pinned-badge {
  font-size: 22rpx;
  color: $uni-color-primary;
  background-color: rgba(0, 122, 255, 0.1);
  padding: 4rpx 16rpx;
  border-radius: 8rpx;
}

.editor {
  width: 100%;
  min-height: 500rpx;
  font-size: 32rpx;
  color: $uni-text-color;
  line-height: 2;
  padding: 16rpx 0;
}

.meta-actions {
  display: flex;
  align-items: center;
  gap: 4rpx;
}

.save-btn {
  font-size: 22rpx;
  background-color: $uni-color-primary;
  color: #fff;
  border-radius: 8rpx;
  padding: 4rpx 24rpx;
  margin: 0;
}

.more-wrapper {
  position: relative;
}

.more-btn {
  font-size: 40rpx;
  color: $uni-text-color-grey;
  padding: 0 8rpx;
  letter-spacing: 4rpx;
}

.popup-menu {
  position: absolute;
  top: 56rpx;
  right: 0;
  background-color: #fff;
  border-radius: 12rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.15);
  z-index: 100;
  min-width: 180rpx;
  overflow: hidden;
}

.popup-item {
  padding: 24rpx 32rpx;
  font-size: 30rpx;
  color: #333;
  white-space: nowrap;
  text-align: center;

  &:active {
    background-color: #f5f5f5;
  }
}

.menu-mask {
  position: fixed;
  inset: 0;
  z-index: 99;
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
  color: #fff;
  font-size: 34rpx;
  font-weight: 600;
}

.back-btn {
  position: absolute;
  left: 24rpx;
  width: 60rpx;
  height: 60rpx;
  display: flex;
  align-items: center;
  justify-content: center;
}

.back-arrow {
  color: #fff;
  font-size: 48rpx;
  line-height: 1;
}

.close-btn {
  position: absolute;
  right: 24rpx;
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
</style>
