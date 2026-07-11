<script setup lang="ts">
import { ref } from 'vue'
import { siteStore } from '@/stores/siteStore'

const colors = ['#4e6ef2', '#12b7f5', '#34c759', '#ff9500', '#dd524d', '#5856d6', '#ff2d55', '#5ac8fa']
const name = ref('')
const url = ref('')
const selectedColor = ref(colors[3])

function handleSave() {
  if (!name.value.trim()) {
    uni.showToast({ title: '请输入名称', icon: 'none' })
    return
  }
  if (!url.value.trim()) {
    uni.showToast({ title: '请输入网址', icon: 'none' })
    return
  }
  const normalized = url.value.trim().startsWith('http') ? url.value.trim() : 'https://' + url.value.trim()
  siteStore.add(name.value.trim(), normalized, selectedColor.value)
  uni.showToast({ title: '添加成功', icon: 'success' })
  uni.navigateBack()
}
</script>

<template>
  <view class="page">
    <view class="form">
      <view class="field">
        <text class="label">名称</text>
        <input
          v-model="name"
          class="input"
          placeholder="输入站点名称"
          maxlength="20"
        />
      </view>

      <view class="field">
        <text class="label">网址</text>
        <input
          v-model="url"
          class="input"
          placeholder="输入网址"
        />
      </view>

      <view class="field">
        <text class="label">颜色</text>
        <view class="color-row">
          <view
            v-for="c in colors"
            :key="c"
            :class="['color-dot', { selected: selectedColor === c }]"
            :style="{ backgroundColor: c }"
            @tap="selectedColor = c"
          />
        </view>
      </view>

      <button class="save-btn" @tap="handleSave">保存</button>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  padding: 32rpx;
  background-color: $uni-bg-color-grey;
}

.form {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  padding: 32rpx;
}

.field {
  margin-bottom: 32rpx;
}

.label {
  font-size: 28rpx;
  font-weight: 600;
  color: $uni-text-color;
  display: block;
  margin-bottom: 16rpx;
}

.input {
  height: 80rpx;
  padding: 0 24rpx;
  background-color: #2c2c2e;
  border-radius: 12rpx;
  font-size: 28rpx;
  color: $uni-text-color;
}

.color-row {
  display: flex;
  gap: 20rpx;
  flex-wrap: wrap;
}

.color-dot {
  width: 52rpx;
  height: 52rpx;
  border-radius: 50%;

  &.selected {
    outline: 6rpx solid #1c1c1e;
    border: 4rpx solid currentColor;
    box-shadow: 0 0 0 4rpx currentColor;
  }
}

.save-btn {
  margin-top: 48rpx;
  background-color: $uni-color-primary;
  color: #fff;
  font-size: 28rpx;
  border-radius: 12rpx;
}
</style>
