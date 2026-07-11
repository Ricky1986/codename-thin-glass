<script setup lang="ts">
import { ref } from 'vue'

const step = ref(0)
const instanceUrl = ref('')
const phone = ref('')
const code = ref('')

function handleAddInstance() {
  step.value = 1
}

function handleNext() {
  step.value++
}
</script>

<template>
  <view class="page">
    <!-- 初始按钮 -->
    <view v-if="step === 0" class="btn" @tap="handleAddInstance">
      <text class="btn-text">点击以添加实例</text>
    </view>

    <!-- 步骤1: 实例地址 -->
    <view v-if="step === 1" class="form">
      <view class="field">
        <text class="label">实例地址</text>
        <input
          v-model="instanceUrl"
          class="input"
          placeholder="https://example.com"
          type="url"
        />
      </view>
      <view class="btn" @tap="handleNext">
        <text class="btn-text">下一步</text>
      </view>
    </view>

    <!-- 步骤2: 手机号 -->
    <view v-if="step === 2" class="form">
      <view class="field">
        <text class="label">手机号</text>
        <input
          v-model="phone"
          class="input"
          placeholder="请输入手机号"
          type="number"
          maxlength="11"
        />
      </view>
      <view class="btn" @tap="handleNext">
        <text class="btn-text">下一步</text>
      </view>
    </view>

    <!-- 步骤3: 验证码 -->
    <view v-if="step === 3" class="form">
      <view class="field">
        <text class="label">验证码</text>
        <input
          v-model="code"
          class="input"
          placeholder="请输入验证码"
          type="number"
        />
      </view>
      <view class="btn" @tap="handleNext">
        <text class="btn-text">下一步</text>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100vh;
  background-color: #111;
  padding: 48rpx;
}

.btn {
  padding: 24rpx 64rpx;
  border-radius: 16rpx;
  background-color: #0a84ff;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-text {
  color: #fff;
  font-size: 32rpx;
}

.form {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 40rpx;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.label {
  color: #999;
  font-size: 28rpx;
}

.input {
  height: 88rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 0 24rpx;
  color: #fff;
  font-size: 28rpx;
}
</style>
