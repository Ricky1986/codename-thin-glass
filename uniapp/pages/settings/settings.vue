<script setup lang="ts">
import { siteStore } from '@/stores/siteStore'

function selectAutoPlay(id: number) {
  if (id === -1 || siteStore.autoPlaySiteId === id) {
    siteStore.setAutoPlay(null)
  } else {
    siteStore.setAutoPlay(id)
  }
}
</script>

<template>
  <view class="page">
    <view class="section">
      <text class="section-title">自动播放</text>
      <text class="section-hint">选择一个站点，在 App 启动时自动加载</text>
    </view>

    <view class="list">
      <view class="list-item" @tap="selectAutoPlay(-1)">
        <text class="site-name">关闭</text>
        <view :class="['radio', { checked: siteStore.autoPlaySiteId === null }]" />
      </view>
      <view
        v-for="site in siteStore.sites"
        :key="site.id"
        class="list-item"
        @tap="selectAutoPlay(site.id)"
      >
        <view class="item-left">
          <view class="site-icon" :style="{ backgroundColor: site.color }">
            <text class="site-icon-text">{{ site.name.charAt(0) }}</text>
          </view>
          <text class="site-name">{{ site.name }}</text>
        </view>
        <view :class="['radio', { checked: siteStore.autoPlaySiteId === site.id }]" />
      </view>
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

.item-left {
  display: flex;
  align-items: center;
  gap: 20rpx;
}

.site-icon {
  width: 64rpx;
  height: 64rpx;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.site-icon-text {
  font-size: 28rpx;
  color: #fff;
  font-weight: bold;
}

.site-name {
  font-size: 28rpx;
  color: $uni-text-color;
}

.radio {
  width: 40rpx;
  height: 40rpx;
  border-radius: 50%;
  border: 2px solid #444;
  transition: all 0.2s;

  &.checked {
    border-color: $uni-color-primary;
    background-color: $uni-color-primary;
    box-shadow: inset 0 0 0 6rpx #1c1c1e;
  }
}
</style>
