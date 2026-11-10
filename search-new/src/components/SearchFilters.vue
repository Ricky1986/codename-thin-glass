<script setup>
defineProps({
  modelValue: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:modelValue'])

const options = [
  { value: '', label: '全部' },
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
.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.filter {
  padding: 5px 16px;
  font-size: 13px;
  line-height: 20px;
  color: var(--text-muted);
  background: var(--bg-soft);
  border: 1px solid transparent;
  border-radius: var(--radius-pill);
  cursor: pointer;
  transition: color 0.18s var(--ease), background 0.18s var(--ease),
    border-color 0.18s var(--ease);
}

.filter:hover {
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
