<script setup>
import { computed } from 'vue'
import { previewLineOne } from '../utils/text'

const props = defineProps({
  note: {
    type: Object,
    required: true,
  },
  content: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['close'])

const title = computed(() => previewLineOne(props.content))
</script>

<template>
  <div class="note-pad">
    <div class="right-bar">
      <span class="detail-first-line"><span v-if="Number(note.is_starred) === 1" class="detail-star">★</span>{{ title }}</span>

      <div class="right-bar-right">
        <button type="button" class="split-close" @click="emit('close')">关闭</button>
      </div>
    </div>

    <div class="split-view">
      <div class="split-content">{{ content }}</div>
    </div>
  </div>
</template>

<style scoped>
/* 正文面板外观对齐编辑区，只读，不参与保存 */
.split-view {
  flex: 1;
  min-height: 0;
  overflow: auto;
  margin-top: 12px;
  padding: 14px 16px;
  background: rgba(9, 12, 18, .55);
  border: 1px solid var(--border);
  border-radius: var(--radius);
}

.split-content {
  font-family: var(--mono);
  font-size: 14px;
  line-height: 1.7;
  tab-size: 6;
  color: var(--text);
  white-space: pre-wrap;
  overflow-wrap: break-word;
}

/* 关闭分屏：轻量按钮，不和主操作抢注意力 */
.split-close {
  height: 28px;
  padding: 0 12px;
  font-family: inherit;
  font-size: 12px;
  color: var(--muted);
  background: transparent;
  border: 1px solid var(--border-strong);
  border-radius: 8px;
  cursor: pointer;
  transition: color .15s ease, border-color .15s ease;
}

.split-close:hover {
  color: var(--text);
  border-color: rgba(91, 141, 239, .55);
}
</style>
