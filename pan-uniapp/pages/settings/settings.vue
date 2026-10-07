<script setup lang="ts">
import { ref, watch } from 'vue'

// 调试模式
const DEBUG_KEY = 'desktop_debug'

function readDebug(): Record<string, boolean> {
  try { const raw = uni.getStorageSync(DEBUG_KEY); if (raw) return JSON.parse(raw) } catch {}
  return {}
}
function writeDebug(obj: Record<string, boolean>) {
  uni.setStorageSync(DEBUG_KEY, JSON.stringify(obj))
}

const debugMode = ref(false)
debugMode.value = readDebug()['grid_visible'] === true
watch(debugMode, (v) => {
  const obj = readDebug()
  obj['grid_visible'] = v
  writeDebug(obj)
})
</script>

<template>
  <view class="page">
    <view class="section">
      <text class="section-title">调试</text>
      <text class="section-hint">开启后，首页图标和笔记将显示辅助信息，并显示存储管理入口</text>
    </view>

    <view class="list">
      <view class="list-item">
        <text class="site-name">调试模式</text>
        <switch :checked="debugMode" @change="debugMode = $event.detail.value" color="#0a84ff" />
      </view>
    </view>

    <view class="slogan">
      <text class="slogan-text">行车走路, 注意安全</text>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background-color: $uni-bg-color-grey;
  padding: 24rpx;
}

.section {
  padding: 24rpx 8rpx;
  margin-bottom: 16rpx;
}

.section-title {
  font-size: 32rpx;
  font-weight: 600;
  color: $uni-text-color;
  display: block;
  margin-bottom: 8rpx;
}

.section-hint {
  font-size: 24rpx;
  color: $uni-text-color-grey;
}

.list {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  overflow: hidden;
}

.list-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 28rpx 32rpx;
  border-bottom: 1px solid #333;

  &:last-child {
    border-bottom: none;
  }
}

.site-name {
  font-size: 28rpx;
  color: $uni-text-color;
}

.slogan {
  display: flex;
  justify-content: center;
  padding: 48rpx 24rpx;
  margin-top: 32rpx;
}

.slogan-text {
  font-size: 24rpx;
  color: $uni-text-color-grey;
}
</style>
