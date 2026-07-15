<script setup lang="ts">
import { ref } from 'vue'

const alias = ref('')

const handleSave = () => {
  uni.showToast({
    title: '修改成功',
    icon: 'success',
  })
}
</script>

<template>
  <view class="page">
    <!-- 手机号 -->
    <view class="info-card">
      <text class="info-label">手机号</text>
      <text class="info-value">13240480413</text>
    </view>

    <!-- 别名设置区域 -->
    <view class="form-card">
      <text class="form-label">设置别名</text>
      <text class="form-tip">设置别名以代替手机号的显示</text>
      <input
        v-model="alias"
        class="alias-input"
        placeholder="请输入别名"
        maxlength="20"
      />
      <view class="save-btn" @tap="handleSave">
        <text class="save-btn-text">保存</text>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background-color: $uni-bg-color-grey;
  padding: 32rpx;
}

.info-card {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  padding: 32rpx 28rpx;
  margin-bottom: 24rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.info-label {
  font-size: $uni-font-size-base;
  color: $uni-text-color;
}

.info-value {
  font-size: $uni-font-size-base;
  color: $uni-text-color-grey;
}

.form-card {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  padding: 40rpx 28rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
}

.form-label {
  font-size: $uni-font-size-base;
  color: $uni-text-color;
  font-weight: 600;
  margin-bottom: 24rpx;
  display: block;
}

.form-tip {
  font-size: $uni-font-size-sm;
  color: $uni-text-color-grey;
  margin-bottom: 24rpx;
  display: block;
}

.alias-input {
  height: 88rpx;
  background-color: $uni-bg-color-grey;
  border-radius: 12rpx;
  padding: 0 24rpx;
  font-size: $uni-font-size-base;
  color: $uni-text-color;
}

.save-btn {
  margin-top: 32rpx;
  height: 88rpx;
  background-color: $uni-color-primary;
  border-radius: 12rpx;
  display: flex;
  align-items: center;
  justify-content: center;
}

.save-btn-text {
  color: #fff;
  font-size: $uni-font-size-base;
  font-weight: 600;
}
</style>
