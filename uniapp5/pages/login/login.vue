<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

const step = ref(0)
const instanceId = ref('')
const instanceUrl = ref('')
const instanceName = ref('')
const phone = ref('')
const code = ref('')
const codeFocus = ref(false)
const codeInputRef = ref()

const displayName = computed(() => {
  if (instanceName.value) return instanceName.value
  const url = instanceUrl.value.trim()
  try {
    return new URL(url).hostname
  } catch {
    return url.replace(/^https?:\/\//, '').replace(/\/.*$/, '')
  }
})

const logoUrl = computed(() => {
  const url = instanceUrl.value.trim().replace(/\/+$/, '')
  try {
    const raw = uni.getStorageSync(LIST_KEY)
    if (raw) {
      const list = JSON.parse(raw)
      const inst = list.find((i: any) => i.url === url || i.url === instanceUrl.value.trim())
      if (inst?.logo) return inst.logo
    }
  } catch {}
  return ''
})

onMounted(() => {
  const pages = getCurrentPages()
  const page = pages[pages.length - 1] as any
  const url = page?.$page?.options?.url
  const name = page?.$page?.options?.name
  const id = page?.$page?.options?.id
  if (url) {
    instanceUrl.value = decodeURIComponent(url)
    if (name) instanceName.value = decodeURIComponent(name)
    if (id) instanceId.value = decodeURIComponent(id)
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
  if (step.value === 2) {
    // 手机号步骤 → 调用后端发送验证码
    if (!phone.value || !/^1\d{10}$/.test(phone.value)) {
      uni.showToast({ title: '请输入正确的手机号', icon: 'none' })
      return
    }
    try {
      const url = instanceUrl.value.trim().replace(/\/+$/, '') + '/login/doLogin'
      const res = await uni.request({
        url,
        method: 'POST',
        data: { mobile: phone.value },
      })
      const body = (res as any).data
      if (body.code === 200) {
        uni.showToast({ title: '验证码已发送', icon: 'none' })
        step.value++
        // 自动聚焦验证码输入
        setTimeout(() => { codeFocus.value = true }, 300)
      } else {
        uni.showToast({ title: body.msg || '发送失败', icon: 'none' })
      }
    } catch {
      uni.showToast({ title: '请求失败，请检查网络', icon: 'none' })
    }
    return
  }

  step.value++
}

function focusCodeInput() {
  codeFocus.value = true
}

function onCodeInput(e: any) {
  // 只允许数字
  code.value = (e.detail.value || '').replace(/\D/g, '')
  // 输入满4位自动验证
  if (code.value.length === 4) {
    doVerify()
  }
}

async function doVerify() {
  let body: any
  try {
    const base = instanceUrl.value.trim().replace(/\/+$/, '')
    const res = await uni.request({
      url: base + '/login/verifyCode',
      method: 'POST',
      data: { mobile: phone.value, code: code.value },
    })
    body = (res as any).data
    if (body.code !== 200) {
      uni.showToast({ title: body.msg || '验证失败', icon: 'none' })
      code.value = ''
      codeFocus.value = true
      return
    }
  } catch {
    uni.showToast({ title: '请求失败，请检查网络', icon: 'none' })
    code.value = ''
    codeFocus.value = true
    return
  }

  // 验证通过 → 保存到 instance_list
  const token = body.data.access_token
  const alias_name = body.data.alias_name || ''
  const mobile = body.data.mobile || ''
  const url = instanceUrl.value.trim().replace(/\/+$/, '')
  const name = instanceName.value || url.replace(/^https?:\/\//, '')

  saveToList(url, name, token, alias_name, mobile)
  uni.setStorageSync('switch_message', `已登录并切换至 ${name}`)

  uni.reLaunch({ url: '/pages/browser/browser' })
}

function saveToList(url: string, name: string, token: string, alias_name: string, mobile: string) {
  let list: any[] = []
  try {
    const raw = uni.getStorageSync(LIST_KEY)
    if (raw) list = JSON.parse(raw)
  } catch {}

  const existing = list.find((i: any) => i.url === url)
  if (existing) {
    existing.access_token = token
    existing.alias_name = alias_name
    existing.mobile = mobile
    uni.setStorageSync(CURRENT_KEY, existing.id)
  } else {
    const maxId = list.reduce((max: number, i: any) => Math.max(max, i.id), 0)
    list.push({ id: maxId + 1, name, url, logo: '', access_token: token, alias_name, mobile })
    uni.setStorageSync(CURRENT_KEY, maxId + 1)
  }
  uni.setStorageSync(LIST_KEY, JSON.stringify(list))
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

    <!-- 顶部实例信息 -->
    <view v-if="step >= 2" class="instance-header">
      <view class="instance-logo-wrap">
        <image v-if="logoUrl" class="instance-logo" :src="logoUrl" mode="aspectFill" />
        <text v-else class="instance-logo-text">{{ displayName.charAt(0) }}</text>
      </view>
      <text class="instance-name">{{ displayName }}</text>
      <text class="instance-url">{{ instanceUrl }}</text>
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
        <view class="code-wrap" @tap="focusCodeInput">
          <view
            v-for="i in 4"
            :key="i"
            class="code-box"
          >
            <text class="code-dot">{{ code[i - 1] || '' }}</text>
          </view>
          <input
            ref="codeInputRef"
            :value="code"
            class="code-input"
            type="tel"
            maxlength="4"
            :focus="codeFocus"
            @focus="codeFocus = true"
            @blur="codeFocus = false"
            @input="onCodeInput"
          />
        </view>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  height: 100vh;
  background-color: #111;
  padding: 400rpx 48rpx 48rpx;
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

.code-wrap {
  position: relative;
  display: flex;
  gap: 24rpx;
  justify-content: center;
}

.code-box {
  width: 120rpx;
  height: 120rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  display: flex;
  align-items: center;
  justify-content: center;
}

.code-dot {
  color: #fff;
  font-size: 48rpx;
  font-weight: bold;
}

.code-input {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  z-index: 1;
}

.instance-header {
  position: absolute;
  top: 80rpx;
  left: 48rpx;
  right: 48rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12rpx;
  padding: 32rpx 24rpx;
}

.instance-logo-wrap {
  width: 120rpx;
  height: 120rpx;
  border-radius: 50%;
  background-color: #333;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.instance-logo {
  width: 100%;
  height: 100%;
  border-radius: 50%;
}

.instance-logo-text {
  color: #fff;
  font-size: 48rpx;
  font-weight: bold;
}

.instance-name {
  color: #fff;
  font-size: 30rpx;
  font-weight: 500;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.instance-url {
  color: #999;
  font-size: 24rpx;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
