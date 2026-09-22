<script setup lang="ts">
import { ref } from 'vue'

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0

const alias = ref('')

const handleSave = () => {
  uni.showToast({
    title: '修改成功',
    icon: 'success',
  })
}

function goHome() {
  uni.navigateBack()
}
</script>

<template>
  <view class="page" :style="{ paddingTop: `calc(${statusBarHeight}px + 44px)` }">
    <!-- 自定义导航栏 -->
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-inner">
        <text class="nav-title">我</text>
        <view class="nav-actions">
          <view class="close-btn" @tap="goHome">
            <view class="close-dot" />
          </view>
        </view>
      </view>
    </view>

    <!-- 手机号 -->
    <view class="info-card">
      <text class="info-label">手机号</text>
      <text class="info-value">13240480413</text>
    </view>

    <!-- 别名设置区域 -->
    <view class="form-card">
      <text class="form-label">设置别名</text>
      <text class="form-tip">设置别名以代替手机号的显示</text>
      <input
        v-model="alias"
        class="alias-input"
        placeholder="请输入别名"
        maxlength="20"
      />
      <view class="save-btn" @tap="handleSave">
        <text class="save-btn-text">保存</text>
      </view>
    </view>
  </view>
</template>

<style lang="scss" scoped>
// ---- 导航栏 ----
// 整条导航栏统一用 px，和 note.vue / note-detail.vue 保持一致：
// 原生标题栏是固定 px 高，导航栏若用 rpx 就会随屏宽变
// （88rpx 只在 375pt 屏上恰好等于 44px，414pt 屏上算出来是 48.6px），几个页面对不齐。
// 右侧按钮组那几个值就是 useBrowser 原生标题栏的原始 px，不再做换算。
$nav-h: 44px;       // 标题栏高，和 useBrowser 的 5+ 原生标题栏（固定 44px）等高
$btn-w: 44px;       // 按钮宽
$pad-r: 9px;        // 按钮右边缘到屏幕右边的留白

.page {
  min-height: 100vh;
  background-color: $uni-bg-color-grey;
  padding: 32rpx;
}

.nav-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 9999;
  background-color: #000;
}

.nav-inner {
  height: $nav-h;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 12px;
  position: relative;
}

.nav-title {
  position: absolute;
  // 左边距对上下面那张卡片的左边缘（.page 的 32rpx），375pt 屏上是 16px。
  // 导航栏统一用固定 px（见文件头注释），所以这里直接写死 16px，
  // 代价是非 375pt 屏上和卡片差一两个像素。
  // 绝对定位的包含块是 .nav-inner 的 padding box，量的是到屏幕边的距离
  left: 16px;
  color: #fff;
  font-size: 17px;
  font-weight: 600;
}

// ---- 右侧按钮组 ----
// 和 note.vue 同款的位置与尺寸，但本页没有可刷新的数据，所以只有一个关闭按钮，
// 没有 note.vue 那种「两个按钮共用一个外框 + 中间一条分隔线」的纯绘制部分
.nav-actions {
  position: absolute;
  top: 0;
  right: $pad-r;
  height: $nav-h;
  display: flex;
  align-items: center;
}

.close-btn {
  width: $btn-w;
  height: $nav-h;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  border: 1.5px solid #fff;
  background-color: transparent;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot::after {
  content: '';
  width: 4px;
  height: 4px;
  border-radius: 50%;
  background-color: #fff;
}

.info-card {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  padding: 32rpx 28rpx;
  // 和下面那张卡片的间距同值，导航栏黑底到卡片之间才不会显得贴在标题栏上
  margin: 24rpx 0;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.info-label {
  font-size: $uni-font-size-base;
  color: $uni-text-color;
}

.info-value {
  font-size: $uni-font-size-base;
  color: $uni-text-color-grey;
}

.form-card {
  background-color: $uni-bg-color;
  border-radius: 16rpx;
  padding: 40rpx 28rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.06);
}

.form-label {
  font-size: $uni-font-size-base;
  color: $uni-text-color;
  font-weight: 600;
  margin-bottom: 24rpx;
  display: block;
}

.form-tip {
  font-size: $uni-font-size-sm;
  color: $uni-text-color-grey;
  margin-bottom: 24rpx;
  display: block;
}

.alias-input {
  height: 88rpx;
  background-color: $uni-bg-color-grey;
  border-radius: 12rpx;
  padding: 0 24rpx;
  font-size: $uni-font-size-base;
  color: $uni-text-color;
}

.save-btn {
  margin-top: 32rpx;
  height: 88rpx;
  background-color: $uni-color-primary;
  border-radius: 12rpx;
  display: flex;
  align-items: center;
  justify-content: center;
}

.save-btn-text {
  color: #fff;
  font-size: $uni-font-size-base;
  font-weight: 600;
}
</style>
