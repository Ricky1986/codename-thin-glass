<script setup lang="ts">
import { ref } from 'vue'

const user = ref({
  avatar: '',
  nickname: '用户',
  bio: '这个人很懒，什么都没写',
})

const statItems = [
  { label: '笔记', value: 12 },
  { label: '收藏', value: 5 },
  { label: '关注', value: 8 },
  { label: '粉丝', value: 3 },
]

const menuItems = [
  { icon: '📝', title: '我的笔记', arrow: true },
  { icon: '⭐', title: '我的收藏', arrow: true },
  { icon: '⚙️', title: '设置', arrow: true },
  { icon: '💬', title: '关于', arrow: true },
]
</script>

<template>
  <view class="page">
    <!-- 头像区域 -->
    <view class="profile-header">
      <view class="avatar-wrapper">
        <view class="avatar">
          <text class="avatar-text">{{ user.nickname.charAt(0) }}</text>
        </view>
      </view>
      <text class="nickname">{{ user.nickname }}</text>
      <text class="bio">{{ user.bio }}</text>
    </view>

    <!-- 数据统计 -->
    <view class="stats">
      <view v-for="item in statItems" :key="item.label" class="stat-item">
        <text class="stat-value">{{ item.value }}</text>
        <text class="stat-label">{{ item.label }}</text>
      </view>
    </view>

    <!-- 菜单列表 -->
    <view class="menu-list">
      <view v-for="item in menuItems" :key="item.title" class="menu-item">
        <text class="menu-icon">{{ item.icon }}</text>
        <text class="menu-title">{{ item.title }}</text>
        <text class="menu-arrow">›</text>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background-color: $uni-bg-color-grey;
}

.profile-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 64rpx 32rpx 48rpx;
  background-color: $uni-color-primary;
}

.avatar-wrapper {
  margin-bottom: 24rpx;
}

.avatar {
  width: 140rpx;
  height: 140rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  border: 4rpx solid rgba(255, 255, 255, 0.5);
}

.avatar-text {
  font-size: 56rpx;
  color: #fff;
  font-weight: bold;
}

.nickname {
  font-size: $uni-font-size-xl;
  font-weight: 600;
  color: #fff;
  margin-bottom: 12rpx;
}

.bio {
  font-size: $uni-font-size-sm;
  color: rgba(255, 255, 255, 0.8);
}

.stats {
  display: flex;
  justify-content: space-around;
  padding: 32rpx 0;
  margin: 24rpx;
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.stat-value {
  font-size: $uni-font-size-xl;
  font-weight: 700;
  color: $uni-text-color;
  margin-bottom: 8rpx;
}

.stat-label {
  font-size: $uni-font-size-sm;
  color: $uni-text-color-grey;
}

.menu-list {
  margin: 0 24rpx;
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  overflow: hidden;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
}

.menu-item {
  display: flex;
  align-items: center;
  padding: 32rpx 28rpx;
  border-bottom: 1px solid #333;

  &:last-child {
    border-bottom: none;
  }
}

.menu-icon {
  font-size: 36rpx;
  margin-right: 20rpx;
}

.menu-title {
  flex: 1;
  font-size: $uni-font-size-base;
  color: $uni-text-color;
}

.menu-arrow {
  font-size: 40rpx;
  color: #ccc;
}
</style>
