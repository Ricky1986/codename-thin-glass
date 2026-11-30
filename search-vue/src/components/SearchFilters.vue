<script setup>
defineProps({
  modelValue: {
    type: String,
    default: 'audio',
  },
})

const emit = defineEmits(['update:modelValue'])

const options = [
  { value: 'audio', label: '音频' },
  { value: 'doc', label: '文档' },
  { value: 'video', label: '视频' },
]
</script>

<template>
  <div class="filters">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      class="filter"
      :class="{ active: modelValue === option.value }"
      @click="emit('update:modelValue', option.value)"
    >
      {{ option.label }}
    </button>
  </div>
</template>

<style scoped>
/* 横向不换行，窄屏可以左右滑动；移动端隐藏滚动条 */
.filters {
  display: flex;
  flex-wrap: nowrap;
  gap: 8px;
  overflow-x: auto;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}

.filters::-webkit-scrollbar {
  display: none;
}

/* 触控目标不小于 38px 高 */
.filter {
  flex-shrink: 0;
  min-height: 38px;
  padding: 8px 18px;
  font-size: 14px;
  line-height: 20px;
  color: var(--text-muted);
  background: var(--bg-soft);
  border: 1px solid transparent;
  border-radius: var(--radius-pill);
  cursor: pointer;
  transition: color 0.15s var(--ease), background 0.15s var(--ease),
    border-color 0.15s var(--ease);
}

.filter:active {
  color: var(--accent);
  background: var(--accent-soft);
}

.filter.active {
  color: var(--accent);
  background: var(--accent-soft);
  border-color: var(--accent-ring);
  font-weight: 600;
}
</style>
