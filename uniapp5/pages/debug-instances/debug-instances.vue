<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { instanceStore } from '@/stores/instanceStore'

const raw = ref('')

onMounted(async () => {
  await instanceStore.load()
  raw.value = JSON.stringify(instanceStore.instances, null, 2)
})
</script>

<template>
  <view class="page">
    <text class="title">实例表数据</text>
    <view class="card">
      <text class="json">{{ raw }}</text>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background-color: #111;
  padding: 32rpx;
}

.title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
  display: block;
  margin-bottom: 24rpx;
}

.card {
  background-color: #1c1c1e;
  border-radius: 12rpx;
  padding: 24rpx;
}

.json {
  color: #0a84ff;
  font-size: 24rpx;
  white-space: pre-wrap;
  word-break: break-all;
}
</style>
