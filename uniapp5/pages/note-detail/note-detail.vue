<script setup lang="ts">
import { ref, onUnmounted, onMounted } from 'vue'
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
const scrollTop = ref(0)
const scrollTo = ref(0) // 编程式滚动目标
const screenHeight = uni.getSystemInfoSync().windowHeight
const keyboardHeight = ref(0) // 键盘高度
const taPageTop = ref(0) // textarea 距页面顶部的距离
const xTop = ref(0)      // 光标距顶 + ta距顶 - 滚动
const xBottom = ref(0)    // 屏幕 - xTop
const xToMove = ref(0)   // 键盘高度 - xBottom

function updateTaPageTop() {
  // rect.top 是相对视口的距离，加 scrollTop 得到相对文档顶部的绝对距离
  uni.createSelectorQuery()
    .select('.editor')
    .boundingClientRect((rect: any) => {
      if (rect) {
        taPageTop.value = Math.round(rect.top + scrollTop.value)
      }
    })
    .exec()
}

function scrollByPx(px: number) {
  const target = Math.max(0, scrollTop.value - px)
  scrollTo.value = -1
  setTimeout(() => {
    scrollTo.value = target
  }, 30)
}

function scrollUp100() {
  scrollByPx(100)
}

// 记录每次 scrollDownForKeyboard 调用前后的值
interface ScrollLog {
  time: string
  before: {
    scrollTop: number
    taPageTop: number
    cursorTop: number
    xTop: number
    xBottom: number
    keyboardHeight: number
    xToMove: number
  }
  after: {
    scrollTop: number
    taPageTop: number
    cursorTop: number
    xTop: number
    xBottom: number
    keyboardHeight: number
    xToMove: number
  }
}
const scrollLogs = ref<ScrollLog[]>([])

// 将屏幕向下滚动 xToMove 的距离
function scrollDownForKeyboard() {
  const before = {
    scrollTop: parseFloat(scrollTop.value.toFixed(2)),
    taPageTop: parseFloat(taPageTop.value.toFixed(2)),
    cursorTop: parseFloat(cursorTop.value.toFixed(2)),
    xTop: parseFloat(xTop.value.toFixed(2)),
    xBottom: parseFloat(xBottom.value.toFixed(2)),
    keyboardHeight: parseFloat(keyboardHeight.value.toFixed(2)),
    xToMove: parseFloat(xToMove.value.toFixed(2)),
  }

  const target = scrollTop.value + xToMove.value
  scrollTo.value = -1
  setTimeout(() => {
    scrollTo.value = target

    // 等 1s 滚动稳定后记录 after
    setTimeout(() => {
      updateTaPageTop()
      updateXTop()
      const after = {
        scrollTop: parseFloat(scrollTop.value.toFixed(2)),
        taPageTop: parseFloat(taPageTop.value.toFixed(2)),
        cursorTop: parseFloat(cursorTop.value.toFixed(2)),
        xTop: parseFloat(xTop.value.toFixed(2)),
        xBottom: parseFloat(xBottom.value.toFixed(2)),
        keyboardHeight: parseFloat(keyboardHeight.value.toFixed(2)),
        xToMove: parseFloat(xToMove.value.toFixed(2)),
      }
      const now = new Date()
      scrollLogs.value = [{
        time: `${now.getHours().toString().padStart(2, '0')}:${now.getMinutes().toString().padStart(2, '0')}:${now.getSeconds().toString().padStart(2, '0')}`,
        before,
        after,
      }]
    }, 1000)
  }, 30)
}

function onKeyboardChange(e: any) {
  keyboardHeight.value = e.detail.height
  updateXTop()
  // 键盘弹出时，光标被挡住就向下滚（暂时关闭）
  // if (keyboardHeight.value > 0 && xToMove.value > 0) {
  //   scrollDownForKeyboard()
  // }
}

function onPageScroll(e: any) {
  scrollTop.value = e.detail.scrollTop
  updateTaPageTop()
  updateXTop()
}

// ---- 光标位置 ----
const cursorPos = ref(0)     // 光标字符索引
const cursorLine = ref(1)    // 光标所在行号 (1-based)
const cursorTop = ref(0)     // 光标距 textarea 顶部 px

const EDITOR_FONT_SIZE = 32  // rpx
const EDITOR_LINE_MULT = 2   // line-height: 2
const EDITOR_PADDING = 16    // rpx

function rpxToPx(rpx: number): number {
  return rpx * (uni.getSystemInfoSync().windowWidth / 750)
}

function calcCursorFromPos(pos: number) {
  cursorPos.value = pos
  const textBefore = content.value.substring(0, pos)
  const lines = textBefore.split('\n')
  cursorLine.value = lines.length
  const lineHeightPx = rpxToPx(EDITOR_FONT_SIZE * EDITOR_LINE_MULT)
  cursorTop.value = (lines.length - 1) * lineHeightPx + rpxToPx(EDITOR_PADDING)
  updateXTop()
}

function updateXTop() {
  xTop.value = Math.round(cursorTop.value + taPageTop.value - scrollTop.value)
  xBottom.value = screenHeight - xTop.value
  xToMove.value = keyboardHeight.value - xBottom.value
}

function updateCursorPos(e: any) {
  const detail = e.detail || {}

  // 方式1：事件直接带 cursor 字符索引（H5 / 小程序）
  const pos = detail.cursor ?? detail.selectionStart ?? detail.cursorPos
  if (typeof pos === 'number') {
    calcCursorFromPos(pos)
    return
  }

  // 方式2：点击坐标 y ÷ 行高 → 行号（Android 原生 textarea）
  if (typeof detail.y === 'number') {
    const lineHeightPx = rpxToPx(EDITOR_FONT_SIZE * EDITOR_LINE_MULT)
    const paddingPx = rpxToPx(EDITOR_PADDING)
    const yInTextarea = detail.y - paddingPx
    const lineIndex = Math.max(0, Math.floor(yInTextarea / lineHeightPx))

    // 算该行起始字符索引（越过前面所有行）
    const allLines = content.value.split('\n')
    let charIdx = 0
    for (let i = 0; i < Math.min(lineIndex, allLines.length - 1); i++) {
      charIdx += allLines[i].length + 1 // +1 for \n
    }
    charIdx = Math.min(charIdx, content.value.length)

    calcCursorFromPos(charIdx)
  }
}

const AUTO_SAVE_INTERVAL = 30
const timer = setInterval(() => {
  if (hasChanges() && !saving.value) {
    handleSave()
  }
}, AUTO_SAVE_INTERVAL * 1000)

onUnmounted(() => {
  clearInterval(timer)
})

onMounted(() => {
  updateTaPageTop()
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
  <scroll-view class="page" :style="{ top: `calc(${statusBarHeight}px + 88rpx)` }" scroll-y :scroll-top="scrollTo" :scroll-with-animation="true" @scroll="onPageScroll">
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

    <!-- 滚动日志 -->
    <view v-if="scrollLogs.length" class="log-area">
      <view v-for="(log, i) in scrollLogs" :key="i" class="log-card">
        <text class="log-title">#{{ i + 1 }} {{ log.time }}  xToMove={{ log.before.xToMove }}px</text>
        <view class="log-row">
          <view class="log-col">
            <text class="log-col-title">调用前</text>
            <text class="log-item">滚动: {{ log.before.scrollTop }}</text>
            <text class="log-item">xTop: {{ log.before.xTop }}</text>
            <text class="log-item">xBottom: {{ log.before.xBottom }}</text>
            <text class="log-item">键盘: {{ log.before.keyboardHeight }}</text>
            <text class="log-item">xToMove: {{ log.before.xToMove }}</text>
          </view>
          <view class="log-col">
            <text class="log-col-title">调用后</text>
            <text class="log-item">滚动: {{ log.after.scrollTop }}</text>
            <text class="log-item">xTop: {{ log.after.xTop }}</text>
            <text class="log-item">xBottom: {{ log.after.xBottom }}</text>
            <text class="log-item">键盘: {{ log.after.keyboardHeight }}</text>
            <text class="log-item">xToMove: {{ log.after.xToMove }}</text>
          </view>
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

      <view class="editor-wrap">
        <textarea
          v-model="content"
          class="editor"
          placeholder="输入内容..."
          maxlength="10000"
          auto-height
          cursor-spacing="120"
          :adjust-position="false"
          @focus="updateCursorPos"
          @input="updateCursorPos"
          @tap="updateCursorPos"
          @click="updateCursorPos"
          @keyboardheightchange="onKeyboardChange($event)"
        />
      </view>
    </view>

    <!-- 点击遮罩关闭菜单 -->
    <view v-if="menuVisible" class="menu-mask" @tap="menuVisible = false" />

    <!-- 右下角浮动区域 -->
    <view class="float-area">
      <view class="float-btn" @tap="scrollUp100">
        <text class="float-btn-text">↑100</text>
      </view>

      <view class="scroll-indicator">
        <text class="scroll-indicator-text">屏幕: {{ screenHeight.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">键盘: {{ keyboardHeight.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">滚动: {{ scrollTop.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">ta距顶: {{ taPageTop.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">行号: {{ cursorLine }}</text>
        <text class="scroll-indicator-text">光标距顶: {{ cursorTop.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">xTop: {{ xTop.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">xBottom: {{ xBottom.toFixed(2) }}px</text>
        <text class="scroll-indicator-text">xToMove: {{ xToMove.toFixed(2) }}px</text>
      </view>
    </view>

    <!-- 底部留白，确保有足够空间上滚 -->
    <view :style="{ height: `${screenHeight / 2}px` }" />
  </scroll-view>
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
  overflow-x: hidden;
  overflow-y: auto;
  box-sizing: border-box;
  padding: 24rpx;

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

.editor-wrap {
  width: 100%;
  overflow: hidden;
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

.log-area {
  position: fixed;
  left: 24rpx;
  top: 200rpx;
  z-index: 998;
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  max-width: 500rpx;
  pointer-events: none;
}

.log-card {
  background-color: rgba(0, 0, 0, 0.75);
  border-radius: 12rpx;
  padding: 16rpx 20rpx;
}

.log-title {
  color: #4a90d9;
  font-size: 24rpx;
  font-weight: 600;
  margin-bottom: 16rpx;
  display: block;
}

.log-row {
  display: flex;
  flex-direction: row;
  gap: 24rpx;
}

.log-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.log-col-title {
  color: #f0a040;
  font-size: 22rpx;
  font-weight: 600;
  margin-bottom: 6rpx;
}

.log-item {
  color: #ddd;
  font-size: 22rpx;
}

.float-area {
  position: fixed;
  right: 24rpx;
  bottom: 48rpx;
  z-index: 999;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 16rpx;
}

.float-btn {
  width: 80rpx;
  height: 80rpx;
  border-radius: 50%;
  background-color: rgba(0, 0, 0, 0.65);
  display: flex;
  align-items: center;
  justify-content: center;
}

.float-btn:active {
  background-color: rgba(0, 0, 0, 0.85);
}

.float-btn-text {
  color: #fff;
  font-size: 22rpx;
  font-weight: 600;
}

.scroll-indicator {
  display: flex;
  flex-direction: column;
  gap: 4rpx;
  background-color: rgba(0, 0, 0, 0.65);
  border-radius: 16rpx;
  padding: 12rpx 20rpx;
  pointer-events: none;
}

.scroll-indicator-text {
  color: #fff;
  font-size: 24rpx;
}
</style>
