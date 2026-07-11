<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { instanceStore, type Instance } from '@/stores/instanceStore'

const showAdd = ref(false)
const newName = ref('')
const newUrl = ref('')

onMounted(() => {
  instanceStore.load()
})

function handleAdd() {
  if (!newName.value.trim()) return
  instanceStore.add(newName.value.trim(), newUrl.value.trim())
  newName.value = ''
  newUrl.value = ''
  showAdd.value = false
}

function handleSelect(inst: Instance) {
  if (inst.id === instanceStore.currentId) return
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
      <view v-if="showAdd" class="add-form">
        <input v-model="newName" class="add-input" placeholder="实例名称" />
        <input v-model="newUrl" class="add-input" placeholder="实例地址 (可选)" />
        <view class="add-actions">
          <view class="btn-cancel" @tap="showAdd = false">
            <text class="btn-text">取消</text>
          </view>
          <view class="btn-confirm" @tap="handleAdd">
            <text class="btn-text">确认</text>
          </view>
        </view>
      </view>
      <view v-else class="add-btn" @tap="showAdd = true">
        <text class="add-icon">+</text>
        <text class="add-label">添加实例</text>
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
          <text class="inst-logo-text">{{ inst.name.charAt(0) }}</text>
        </view>
        <view class="inst-info">
          <text class="inst-name">{{ inst.name }}</text>
          <text v-if="inst.url" class="inst-url">{{ inst.url }}</text>
        </view>
        <text v-if="inst.id === instanceStore.currentId" class="current-tag">当前实例</text>
      </view>
    </scroll-view>

  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #111;
}

.header {
  padding: 32rpx;
}

.title {
  color: #fff;
  font-size: 40rpx;
  font-weight: bold;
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

.inst-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  overflow: hidden;
}

.inst-name {
  color: #fff;
  font-size: 30rpx;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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
  padding: 32rpx;
}

.add-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12rpx;
  padding: 24rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  border: 2rpx dashed #444;
}

.add-icon {
  color: #0a84ff;
  font-size: 36rpx;
  font-weight: bold;
}

.add-label {
  color: #0a84ff;
  font-size: 28rpx;
}

.add-form {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.add-input {
  height: 80rpx;
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 0 24rpx;
  color: #fff;
  font-size: 28rpx;
}

.add-actions {
  display: flex;
  justify-content: flex-end;
  gap: 20rpx;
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
