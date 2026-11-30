<script setup>
import { computed } from 'vue'

const props = defineProps({
  // 总条数
  total: {
    type: Number,
    default: 0,
  },
  // 每页条数
  pageSize: {
    type: Number,
    default: 10,
  },
  // 当前页
  currentPage: {
    type: Number,
    default: 1,
  },
  // 是否显示总条数
  showTotal: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['change'])

const current = computed(() => parseInt(props.currentPage) || 1)
const maxPage = computed(() => Math.max(1, Math.ceil(props.total / props.pageSize)))
const isFirst = computed(() => current.value <= 1)
const isLast = computed(() => current.value >= maxPage.value)

function setPage(param) {
  if (param === 'prev' && !isFirst.value) emit('change', current.value - 1)
  if (param === 'next' && !isLast.value) emit('change', current.value + 1)
}
</script>

<template>
  <!-- 移动端分页：只保留上一页 / 页码 / 下一页，避免一排数字按钮挤在窄屏上 -->
  <div class="pager">
    <div v-if="showTotal" class="pager-total">共 {{ total }} 条记录</div>

    <div class="pager-row">
      <button
        type="button"
        class="pager-btn"
        :disabled="isFirst"
        @click="setPage('prev')"
      >
        上一页
      </button>

      <span class="pager-page">
        <b>{{ current }}</b> / {{ maxPage }}
      </span>

      <button
        type="button"
        class="pager-btn"
        :disabled="isLast"
        @click="setPage('next')"
      >
        下一页
      </button>
    </div>
  </div>
</template>

<style scoped>
.pager {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.pager-total {
  font-size: 12px;
  color: var(--text-faint);
  text-align: center;
}

.pager-row {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 12px;
}

/* 拇指友好的大按钮，左右各占一半 */
.pager-btn {
  flex: 1;
  min-width: 0;
  height: 44px;
  padding: 0 12px;
  font-size: 15px;
  color: var(--text);
  background: #fff;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-pill);
  cursor: pointer;
  transition: color 0.15s var(--ease), background 0.15s var(--ease),
    border-color 0.15s var(--ease);
}

.pager-btn:active:not(:disabled) {
  color: var(--accent);
  background: var(--accent-soft);
  border-color: var(--accent);
}

.pager-btn:disabled {
  color: var(--text-faint);
  background: var(--bg-soft);
  border-color: var(--border);
  cursor: default;
}

.pager-page {
  flex-shrink: 0;
  min-width: 64px;
  font-size: 13px;
  color: var(--text-muted);
  text-align: center;
  white-space: nowrap;
}

.pager-page b {
  font-size: 16px;
  font-weight: 600;
  color: var(--accent);
}
</style>
