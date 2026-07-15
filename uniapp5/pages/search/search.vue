<script setup lang="ts">
import { ref, computed } from "vue";
import { siteStore } from "@/stores/siteStore";

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0;
const searchInput = ref("");

const hasInput = computed(() => searchInput.value.trim().length > 0);

function isValidHttpUrl(str: string): boolean {
  if (!/^https?:\/\//i.test(str)) return false;
  const hostname = str.replace(/^https?:\/\//i, "").split(/[/?#]/)[0];
  return hostname.includes(".") || hostname === "localhost";
}

function findMatchingSite(url: string) {
  const normalize = (u: string) => u.replace(/\/+$/, '').toLowerCase();
  const target = normalize(url);
  return siteStore.sites.find((s: any) => normalize(s.url) === target);
}

function goSearchUrl() {
  const input = searchInput.value.trim();
  if (!input) return;
  const url = /^https?:\/\//i.test(input) ? input : "https://" + input;
  if (isValidHttpUrl(url)) {
    // 通过全局事件或 store 通知 home 页打开 URL
    uni.setStorageSync('search_open_url', url);
    uni.navigateBack();
  } else {
    uni.showToast({ title: "地址不合法", icon: "none" });
  }
}

</script>

<template>
  <view class="page" :style="{ paddingTop: statusBarHeight + 'px' }">
    <view class="search-area">
      <view class="back-btn" @tap="uni.navigateBack()">
        <text class="back-arrow">←</text>
      </view>
      <view class="search-box">
        <input
          v-model="searchInput"
          class="search-input"
          placeholder="键入网址以打开"
          :focus="true"
          @confirm="goSearchUrl"
        />
      </view>
      <view :class="['go-btn', { disabled: !hasInput }]" @tap="hasInput && goSearchUrl()">
        <text class="go-btn-text">打开</text>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #000;
}

.search-area {
  display: flex;
  align-items: center;
  padding: 32rpx 24rpx;
  gap: 16rpx;
}

.back-btn {
  width: 60rpx;
  height: 60rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.back-arrow {
  color: #8e8e93;
  font-size: 40rpx;
  line-height: 1;
}

.search-box {
  flex: 1;
  height: 60rpx;
  border-radius: 30rpx;
  background-color: #2c2c2e;
  display: flex;
  align-items: center;
  padding: 0 32rpx;
}

.search-input {
  flex: 1;
  color: #fff;
  font-size: 28rpx;
}

.go-btn {
  height: 60rpx;
  padding: 0 28rpx;
  border-radius: 30rpx;
  background-color: #30d158;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4rpx 16rpx rgba(48, 209, 88, 0.3);
  flex-shrink: 0;
}

.go-btn.disabled {
  opacity: 0.4;
}

.go-btn-text {
  color: #fff;
  font-size: 28rpx;
  font-weight: 500;
  line-height: 1;
  white-space: nowrap;
}
</style>
