<script setup lang="ts">
import { ref, computed } from 'vue'
import { DEFAULT_INSTANCE_URL } from '@/utils/api'
const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

const step = ref(2)
const instanceUrl = ref(DEFAULT_INSTANCE_URL)
const instanceName = ref('亚萨网盘')
const phone = ref('')
const phoneFocus = ref(false)
const code = ref('')
const codeFocus = ref(false)

const displayName = computed(() => {
  if (instanceName.value) return instanceName.value
  const url = instanceUrl.value.trim()
  try {
    return new URL(url).hostname
  } catch {
    return url.replace(/^https?:\/\//, '').replace(/\/.*$/, '')
  }
})

async function handleNext() {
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
      step.value = 3
      // 自动聚焦验证码输入
      setTimeout(() => { codeFocus.value = true }, 300)
    } else {
      uni.showToast({ title: body.msg || '发送失败', icon: 'none' })
    }
  } catch {
    uni.showToast({ title: '请求失败，请检查网络', icon: 'none' })
  }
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
  const username = body.data.username || ''
  const mobile = body.data.mobile || ''
  const url = instanceUrl.value.trim().replace(/\/+$/, '')
  const name = instanceName.value || url.replace(/^https?:\/\//, '')

  saveToList(url, name, token, username, mobile)

  uni.reLaunch({ url: '/pages/home/home' })
}

function saveToList(url: string, name: string, token: string, username: string, mobile: string) {
  let list: any[] = []
  try {
    const raw = uni.getStorageSync(LIST_KEY)
    if (raw) list = JSON.parse(raw)
  } catch {}

  const existing = list.find((i: any) => i.url === url)
  if (existing) {
    existing.name = name
    existing.access_token = token
    existing.username = username
    existing.mobile = mobile
    uni.setStorageSync(CURRENT_KEY, existing.id)
  } else {
    const maxId = list.reduce((max: number, i: any) => Math.max(max, i.id), 0)
    list.push({ id: maxId + 1, name, url, logo: '', access_token: token, username, mobile })
    uni.setStorageSync(CURRENT_KEY, maxId + 1)
  }
  uni.setStorageSync(LIST_KEY, JSON.stringify(list))
}
</script>

<template>
  <view class="page">
    <view class="glow" />
    <view class="glow glow--bottom" />

    <!-- 顶部实例名 -->
    <view class="instance-header">
      <view class="instance-logo">
        <text class="instance-logo-text">{{ displayName.slice(0, 1) }}</text>
      </view>
      <text class="instance-name">{{ displayName }}</text>
    </view>

    <!-- 步骤2: 手机号 -->
    <view v-if="step === 2" class="panel">
      <view class="panel-head">
        <text class="panel-title">手机号登录</text>
      </view>
      <view class="form">
        <view class="field">
          <text class="label">手机号</text>
          <input
            v-model="phone"
            class="input"
            :class="{ focused: phoneFocus }"
            placeholder="请输入手机号"
            placeholder-class="input-placeholder"
            type="number"
            maxlength="11"
            @focus="phoneFocus = true"
            @blur="phoneFocus = false"
          />
        </view>
        <view class="btn" hover-class="btn--pressed" :hover-stay-time="80" @tap="handleNext">
          <text class="btn-text">获取验证码</text>
        </view>
      </view>
    </view>

    <!-- 步骤3: 验证码 -->
    <view v-if="step === 3" class="panel">
      <view class="panel-head">
        <text class="panel-title">输入验证码</text>
        <text class="panel-sub">验证码已发送至 {{ phone }}</text>
      </view>
      <view class="form">
        <view class="field">
          <view class="code-wrap" @tap="focusCodeInput">
            <view
              v-for="(i, idx) in 4"
              :key="i"
              :class="['code-box', { filled: code[idx], active: codeFocus && code.length === idx }]"
            >
              <text class="code-dot">{{ code[idx] || '' }}</text>
            </view>
            <input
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
          <text class="hint">输入满 4 位后自动登录</text>
        </view>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  position: relative;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  height: 100vh;
  overflow: hidden;
  padding: calc(env(safe-area-inset-top) + 150rpx) 48rpx calc(env(safe-area-inset-bottom) + 48rpx);
  background: radial-gradient(130% 60% at 50% -10%, #16294a 0%, #0b0b0d 56%, #08080a 100%);
}

.glow {
  position: absolute;
  top: -300rpx;
  left: 50%;
  width: 760rpx;
  height: 760rpx;
  margin-left: -380rpx;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(10, 132, 255, 0.30) 0%, rgba(10, 132, 255, 0) 68%);
  pointer-events: none;
}

.glow--bottom {
  top: auto;
  bottom: -420rpx;
  width: 900rpx;
  height: 900rpx;
  margin-left: -450rpx;
  background: radial-gradient(circle, rgba(88, 86, 214, 0.12) 0%, rgba(88, 86, 214, 0) 68%);
}

.panel {
  width: 100%;
  box-sizing: border-box;
  padding: 44rpx 36rpx 40rpx;
  border-radius: 36rpx;
  background: linear-gradient(180deg, rgba(44, 44, 46, 0.92) 0%, rgba(28, 28, 30, 0.96) 100%);
  border: 1rpx solid rgba(255, 255, 255, 0.09);
  box-shadow:
    0 32rpx 90rpx rgba(0, 0, 0, 0.55),
    inset 0 1rpx 0 rgba(255, 255, 255, 0.07);
  animation: panel-in 0.34s cubic-bezier(0.22, 0.8, 0.3, 1) both;
}

.panel-head {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  margin-bottom: 40rpx;
}

.panel-title {
  color: #fff;
  font-size: 42rpx;
  font-weight: 600;
  letter-spacing: 1rpx;
}

.panel-sub {
  color: #8e8e93;
  font-size: 25rpx;
  line-height: 1.5;
}

@keyframes panel-in {
  from {
    opacity: 0;
    transform: translateY(28rpx) scale(0.985);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.btn {
  width: 100%;
  box-sizing: border-box;
  height: 100rpx;
  border-radius: 24rpx;
  background: linear-gradient(180deg, #3d9bff 0%, #0a84ff 100%);
  box-shadow:
    0 16rpx 40rpx rgba(10, 132, 255, 0.30),
    inset 0 1rpx 0 rgba(255, 255, 255, 0.28);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.15s ease, opacity 0.15s ease;
}

.btn--pressed {
  transform: scale(0.98);
  opacity: 0.86;
}

.btn-text {
  color: #fff;
  font-size: 32rpx;
  font-weight: 600;
  letter-spacing: 1rpx;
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
  color: #8e8e93;
  font-size: 25rpx;
  letter-spacing: 1rpx;
}

.input {
  width: 100%;
  box-sizing: border-box;
  height: 100rpx;
  background-color: rgba(0, 0, 0, 0.26);
  border: 2rpx solid rgba(255, 255, 255, 0.06);
  border-radius: 22rpx;
  padding: 0 28rpx;
  color: #fff;
  font-size: 30rpx;
  transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;

  &.focused {
    border-color: rgba(10, 132, 255, 0.9);
    background-color: rgba(10, 132, 255, 0.08);
    box-shadow: 0 0 0 6rpx rgba(10, 132, 255, 0.12);
  }
}

.input-placeholder {
  color: #636366;
}

.code-wrap {
  position: relative;
  display: flex;
  gap: 20rpx;
  justify-content: space-between;
}

.code-box {
  flex: 1;
  height: 132rpx;
  background-color: rgba(0, 0, 0, 0.26);
  border: 2rpx solid rgba(255, 255, 255, 0.06);
  border-radius: 24rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;

  &.filled {
    border-color: rgba(10, 132, 255, 0.45);
    background-color: rgba(10, 132, 255, 0.08);
  }

  &.active {
    border-color: #0a84ff;
    background-color: rgba(10, 132, 255, 0.12);
    box-shadow: 0 0 0 6rpx rgba(10, 132, 255, 0.12);
  }
}

.code-dot {
  color: #fff;
  font-size: 52rpx;
  font-weight: 600;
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

.hint {
  color: #636366;
  font-size: 23rpx;
  text-align: center;
  letter-spacing: 1rpx;
}

.instance-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 22rpx;
  margin-bottom: 48rpx;
}

.instance-logo {
  width: 112rpx;
  height: 112rpx;
  border-radius: 32rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(160deg, #3d9bff 0%, #0a84ff 100%);
  box-shadow:
    0 18rpx 44rpx rgba(10, 132, 255, 0.35),
    inset 0 1rpx 0 rgba(255, 255, 255, 0.30);
}

.instance-logo-text {
  color: #fff;
  font-size: 50rpx;
  font-weight: 600;
  line-height: 1;
}

.instance-name {
  color: #fff;
  font-size: 34rpx;
  font-weight: 600;
  letter-spacing: 2rpx;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
