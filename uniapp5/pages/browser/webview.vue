<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0;

const webviewUrl = ref("");
const currentUrl = ref("");
const webviewError = ref(false);

onLoad((options: any) => {
  if (options?.url) {
    const decoded = decodeURIComponent(options.url);
    webviewUrl.value = decoded;
    currentUrl.value = decoded;
  }
});

function onWebviewLoad(event: any) {
  webviewError.value = false;
  // Try to read the actual URL (may differ from initial due to redirects)
  if (event?.detail?.url) {
    currentUrl.value = event.detail.url;
  }
}

function onWebviewError(_event: any) {
  webviewError.value = true;
}

function onWebviewMessage(event: any) {
  // Forward postMessage data from the embedded page if needed
  if (event?.detail?.data) {
    const data = event.detail.data;
    if (data && typeof data === "object" && data.type === "url-change") {
      currentUrl.value = data.url;
    }
  }
}

function goBack() {
  uni.navigateBack();
}

function showUrlInfo() {
  uni.showToast({ title: currentUrl.value, icon: "none", duration: 3000 });
}
</script>

<template>
  <view class="page">
    <!-- top bar -->
    <view
      class="topbar"
      :style="{ paddingTop: statusBarHeight + 'px' }"
    >
      <view class="topbar-inner">
        <view class="action-btn" @tap="goBack">
          <text class="action-icon">←</text>
        </view>
        <view class="url-display" @tap="showUrlInfo">
          <text class="url-text">{{ currentUrl }}</text>
        </view>
        <view class="action-btn" @tap="goBack">
          <text class="action-icon">✕</text>
        </view>
      </view>
    </view>

    <!-- web-view -->
    <web-view
      v-if="webviewUrl"
      :src="webviewUrl"
      class="webview-body"
      @load="onWebviewLoad"
      @error="onWebviewError"
      @message="onWebviewMessage"
    />

    <!-- fallback when no url -->
    <view v-else class="empty-state">
      <text class="empty-text">未提供 URL</text>
    </view>

    <!-- error hint -->
    <view v-if="webviewError" class="error-hint">
      <text class="error-text">页面加载失败，请检查网址</text>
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

/* ---- top bar ---- */
.topbar {
  background-color: #000;
  flex-shrink: 0;
}

.topbar-inner {
  height: 88rpx;
  display: flex;
  align-items: center;
  gap: 16rpx;
  padding: 0 24rpx;
}

.url-display {
  flex: 1;
  height: 56rpx;
  background-color: #2c2c2e;
  border-radius: 8rpx;
  display: flex;
  align-items: center;
  padding: 0 20rpx;
  overflow: hidden;
}

.url-text {
  color: #aaa;
  font-size: 24rpx;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ---- action button ---- */
.action-btn {
  width: 60rpx;
  height: 60rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.action-icon {
  color: #fff;
  font-size: 28rpx;
  font-weight: bold;
  line-height: 1;
}

/* ---- webview ---- */
.webview-body {
  flex: 1;
  width: 100%;
}

/* ---- empty state ---- */
.empty-state {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

.empty-text {
  color: #888;
  font-size: 32rpx;
}

/* ---- error hint ---- */
.error-hint {
  position: absolute;
  bottom: 60rpx;
  left: 50%;
  transform: translateX(-50%);
  background-color: rgba(255, 55, 95, 0.9);
  border-radius: 16rpx;
  padding: 16rpx 32rpx;
}

.error-text {
  color: #fff;
  font-size: 26rpx;
}
</style>
