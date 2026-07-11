<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { instanceStore } from '@/stores/instanceStore'

const step = ref(0)
const instanceUrl = ref('')
const instanceName = ref('')
const phone = ref('')
const code = ref('')

onMounted(() => {
  const pages = getCurrentPages()
  const page = pages[pages.length - 1] as any
  const url = page?.$page?.options?.url
  const name = page?.$page?.options?.name
  if (url) {
    instanceUrl.value = decodeURIComponent(url)
    if (name) instanceName.value = decodeURIComponent(name)
    step.value = 2 // 跳过实例地址输入，直接到手机号
  }
})

function handleAddInstance() {
  step.value = 1
}

function genToken(): string {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'
  let token = ''
  for (let i = 0; i < 32; i++) {
    token += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  return token
}

async function handleNext() {
  if (step.value === 3) {
    // 验证码步骤 → 完成登录
    const token = genToken()
    const url = instanceUrl.value.trim().replace(/\/+$/, '')
    const existing = instanceStore.instances.find(i => i.url === url)

    if (existing) {
      await instanceStore.setToken(existing.id, token)
      instanceStore.setCurrent(existing.id)
    } else {
      const name = instanceName.value || url.replace(/^https?:\/\//, '')
      await instanceStore.add(name, url, '', token)
      // find the newly added instance
      await instanceStore.load()
      const inst = instanceStore.instances.find(i => i.url === url)
      if (inst) instanceStore.setCurrent(inst.id)
    }

    instanceStore.switchMessage = `已登录并切换至 ${instanceName.value || url}`
    uni.reLaunch({ url: '/pages/browser/browser' })
    return
  }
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
