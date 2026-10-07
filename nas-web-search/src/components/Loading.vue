<template>
  <!-- 加载中：overlay 为 true 时铺满屏幕盖住旧内容，否则占位显示 -->
  <div :class="overlay ? 'loading-mask' : 'loading-block'">
    <span class="spinner"></span>
    <span v-if="text" class="loading-text">{{ text }}</span>
  </div>
</template>

<script>
export default {
  props: {
    //是否以蒙层方式覆盖在已有内容之上
    overlay: {
      type: Boolean,
      default: false,
    },
    //提示文字，留空则只显示转圈
    text: {
      type: String,
      default: '搜索中…',
    },
  },
}
</script>

<style scoped>
/* 转圈图标 */
.spinner {
  display: inline-block;
  width: 30px;
  height: 30px;
  border: 3px solid var(--accent-soft);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: loading-rotate 0.8s linear infinite;
}

@keyframes loading-rotate {
  to {
    transform: rotate(360deg);
  }
}

.loading-text {
  margin-left: 12px;
  font-size: 14px;
  color: var(--text-muted);
}

/* 占位方式：首次加载，页面还没有内容 */
.loading-block {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: center;
  padding: 140px 0;
}

/* 蒙层方式：翻页/再次搜索，盖在旧结果之上 */
.loading-mask {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 999;
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.72);
  backdrop-filter: blur(2px);
  -webkit-backdrop-filter: blur(2px);
}
</style>
