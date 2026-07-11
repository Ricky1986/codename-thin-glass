<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { instanceStore, type Instance } from '@/stores/instanceStore'

const showAdd = ref(false)
const newUrl = ref('')
const isManaging = ref(false)

onMounted(() => {
  instanceStore.load()
})

function openAdd() {
  newUrl.value = ''
  showAdd.value = true
}

function handleScan() {
  uni.scanCode({
    success: (res: any) => {
      newUrl.value = res.result
      handleAdd()
    },
  })
}

function handleManage() {
  isManaging.value = !isManaging.value
}

function canDelete(inst: Instance) {
  return inst.url !== 'localhost' && inst.id !== instanceStore.currentId
}

async function handleDelete(inst: Instance) {
  uni.showModal({
    title: '删除实例',
    content: `确定要删除「${inst.name}」吗？`,
    cancelText: '取消',
    confirmText: '删除',
    success: async (res: any) => {
      if (res.confirm) {
        await instanceStore.remove(inst.id)
        uni.showToast({ title: '已删除', icon: 'success' })
      }
    },
  })
}

async function handleLogout(inst: Instance) {
  uni.showModal({
    title: '登出',
    content: `确定要登出「${inst.name}」吗？`,
    cancelText: '取消',
    confirmText: '登出',
    success: async (res: any) => {
      if (res.confirm) {
        await instanceStore.setToken(inst.id, '')
        uni.showToast({ title: '已登出', icon: 'success' })
      }
    },
  })
}

async function handleAdd() {
  let url = newUrl.value.trim().replace(/\/+$/, '')
  if (!url) {
    uni.showToast({ title: '请输入实例地址', icon: 'none' })
    return
  }

  if (!/^https?:\/\//.test(url)) {
    uni.showToast({ title: '格式不正确', icon: 'none' })
    return
  }

  const existing = instanceStore.instances.find((i: Instance) => i.url === url)
  if (existing) {
    showAdd.value = false
    if (existing.id === instanceStore.currentId) {
      uni.showToast({ title: `${existing.name} 是当前实例`, icon: 'none' })
      return
    }
    if (!existing.access_token) {
      uni.showModal({
        title: '实例',
        content: `实例 ${existing.name} 已添加，现在登录该实例吗？`,
        cancelText: '稍后',
        confirmText: '登录',
        success: (modalRes: any) => {
          if (modalRes.confirm) {
            uni.navigateTo({ url: `/pages/login/login?url=${encodeURIComponent(existing.url)}&name=${encodeURIComponent(existing.name)}&id=${existing.id}` })
          }
        },
      })
    } else {
      uni.showModal({
        title: '切换实例',
        content: `您确定要切换到实例「${existing.name}」吗？`,
        cancelText: '取消',
        confirmText: '确定',
        success: (modalRes: any) => {
          if (modalRes.confirm) {
            instanceStore.setCurrent(existing.id)
            instanceStore.switchMessage = `已切换至 ${existing.name}`
            uni.reLaunch({ url: '/pages/browser/browser' })
          }
        },
      })
    }
    return
  }

  uni.showLoading({ title: '验证中...', mask: true })

  try {
    const res = await uni.request({
      url: url + '/instance/add',
      method: 'GET',
      timeout: 5000,
    })

    uni.hideLoading()

    const body = res.data as any
    const info = body?.data?.claycms ? body.data : (body?.claycms ? body : null)

    if (!info) {
      uni.showToast({ title: `${url} 不是一个有效的可类云实例`, icon: 'none' })
      return
    }

    const name = info.name || url
    const logo = info.logo || ''
    await instanceStore.add(name, url, logo)
    showAdd.value = false
    const newInst = instanceStore.instances.find(i => i.url === url)
    uni.showModal({
      title: '添加成功',
      content: `实例 ${name} 已添加，现在登录该实例吗？`,
      cancelText: '稍后',
      confirmText: '登录',
      success: (modalRes: any) => {
        if (modalRes.confirm) {
          uni.navigateTo({ url: `/pages/login/login?url=${encodeURIComponent(url)}&name=${encodeURIComponent(name)}&id=${newInst?.id || ''}` })
        }
      },
    })
  } catch {
    uni.hideLoading()
    uni.showToast({ title: `${url} 不是有效的可类云实例`, icon: 'none' })
  }
}

function handleSelect(inst: Instance) {
  if (isManaging.value) return
  if (inst.id === instanceStore.currentId) return

  // 未登录 → 打开登录页
  if (!inst.access_token) {
    uni.navigateTo({ url: `/pages/login/login?url=${encodeURIComponent(inst.url)}&name=${encodeURIComponent(inst.name)}&id=${inst.id}` })
    return
  }

  // 已登录 → 询问是否切换
  uni.showModal({
    title: '切换实例',
    content: `您确定要切换到实例「${inst.name}」吗？`,
    cancelText: '取消',
    confirmText: '确定',
    success: (res: any) => {
      if (res.confirm) {
        instanceStore.setCurrent(inst.id)
        instanceStore.switchMessage = `已切换至 ${inst.name}`
        uni.reLaunch({ url: '/pages/browser/browser' })
      }
    },
  })
}
</script>

<template>
  <view class="page">
    <view class="top-bar">
      <view class="top-btn" :class="{ 'top-btn-hidden': isManaging }" @tap="handleScan">
        <text class="top-btn-label">扫码添加</text>
      </view>
      <view class="top-btn" :class="{ 'top-btn-hidden': isManaging }" @tap="openAdd">
        <text class="top-btn-label">手动添加</text>
      </view>
      <view class="top-btn" :class="{ 'top-btn-active': isManaging }" @tap="handleManage">
        <text class="top-btn-label">{{ isManaging ? '完成' : '管理' }}</text>
      </view>
    </view>

    <scroll-view class="list" scroll-y>
      <view
        v-for="inst in instanceStore.instances"
        :key="inst.id"
        class="inst-item"
        @tap="handleSelect(inst)"
      >
        <view class="inst-logo">
          <image v-if="inst.logo" class="inst-logo-img" :src="inst.logo" mode="aspectFill" />
          <text v-else class="inst-logo-text">{{ inst.name.charAt(0) }}</text>
        </view>
        <view class="inst-info">
          <view class="inst-name-row">
            <text class="inst-name">{{ inst.name }}</text>
            <text class="login-status" :class="inst.access_token ? 'logged-in' : 'logged-out'">
              {{ inst.access_token ? '已登录' : '未登录' }}
            </text>
          </view>
          <text v-if="inst.url" class="inst-url">{{ inst.url }}</text>
        </view>
        <text v-if="inst.id === instanceStore.currentId" class="current-tag">当前实例</text>
        <view v-if="isManaging && canDelete(inst) && inst.access_token" class="logout-btn" @tap.stop="handleLogout(inst)">
          <text class="logout-btn-text">登出</text>
        </view>
        <view v-if="isManaging && canDelete(inst)" class="delete-btn" @tap.stop="handleDelete(inst)">
          <text class="delete-btn-text">删除</text>
        </view>
      </view>
    </scroll-view>

    <!-- 弹出层 -->
    <view v-if="showAdd" class="overlay" @tap="showAdd = false">
      <view class="popup" @tap.stop>
        <text class="popup-title">添加实例</text>
        <input v-model="newUrl" class="popup-input" placeholder="请输入实例地址（包含 http:// 或 https://）" />
        <view class="popup-actions">
          <view class="btn-cancel" @tap="showAdd = false">
            <text class="btn-text">取消</text>
          </view>
          <view class="btn-confirm" @tap="handleAdd">
            <text class="btn-text">确认</text>
          </view>
        </view>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #111;
}

.list {
  flex: 1;
}

.inst-item {
  display: flex;
  align-items: center;
  padding: 28rpx 32rpx;
  border-bottom: 1rpx solid #222;
}

.inst-logo {
  width: 72rpx;
  height: 72rpx;
  border-radius: 50%;
  background-color: #333;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 20rpx;
  flex-shrink: 0;
}

.inst-logo-text {
  color: #fff;
  font-size: 32rpx;
  font-weight: bold;
}

.inst-logo-img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
}

.inst-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  overflow: hidden;
}

.inst-name-row {
  display: flex;
  align-items: center;
  gap: 16rpx;
}

.inst-name {
  color: #fff;
  font-size: 30rpx;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.login-status {
  font-size: 22rpx;
  flex-shrink: 0;
}

.login-status.logged-in {
  color: #30d158;
}

.login-status.logged-out {
  color: #8e8e93;
}

.inst-url {
  color: #999;
  font-size: 22rpx;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.current-tag {
  color: #0a84ff;
  font-size: 24rpx;
  flex-shrink: 0;
  margin-left: 16rpx;
}

.top-bar {
  display: flex;
  gap: 20rpx;
  padding: 32rpx;
}

.top-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
}

.top-btn-label {
  color: #0a84ff;
  font-size: 28rpx;
}

.top-btn-active {
  background-color: #0a84ff;

  .top-btn-label {
    color: #fff;
  }
}

.top-btn-hidden {
  visibility: hidden;
}

/* ---- logout ---- */
.logout-btn {
  padding: 10rpx 24rpx;
  border-radius: 8rpx;
  background-color: #ff9500;
  flex-shrink: 0;
  margin-left: 16rpx;
}

.logout-btn-text {
  color: #fff;
  font-size: 24rpx;
}

/* ---- delete ---- */
.delete-btn {
  padding: 10rpx 24rpx;
  border-radius: 8rpx;
  background-color: #e53e3e;
  flex-shrink: 0;
  margin-left: 16rpx;
}

.delete-btn-text {
  color: #fff;
  font-size: 24rpx;
}

/* ---- popup ---- */
.overlay {
  position: fixed;
  inset: 0;
  background-color: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}

.popup {
  width: 600rpx;
  background-color: #1c1c1e;
  border-radius: 16rpx;
  padding: 40rpx 32rpx 32rpx;
  display: flex;
  flex-direction: column;
  gap: 24rpx;
}

.popup-title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
  text-align: center;
}

.popup-input {
  height: 80rpx;
  background-color: #111;
  border-radius: 12rpx;
  padding: 0 24rpx;
  color: #fff;
  font-size: 28rpx;
}

.popup-actions {
  display: flex;
  justify-content: flex-end;
  gap: 20rpx;
  margin-top: 8rpx;
}

.btn-cancel {
  padding: 16rpx 32rpx;
  border-radius: 12rpx;
  background-color: #333;
}

.btn-confirm {
  padding: 16rpx 32rpx;
  border-radius: 12rpx;
  background-color: #0a84ff;
}

.btn-text {
  color: #fff;
  font-size: 28rpx;
}
</style>
