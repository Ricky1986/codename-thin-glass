<script setup>
import NoteItem from './NoteItem.vue'

defineProps({
  history: {
    type: Array,
    default: () => [],
  },
  loading: Boolean,
  conflictIds: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['close', 'preview'])
</script>

<template>
  <div class="history-wrap">
    <!-- 定位锚点就是 .history 的外框：按钮挂在面板左上角外侧 -->
    <button type="button" class="history-close" title="关闭历史版本" @click="emit('close')">×</button>

    <div class="history">
      <!-- 请求期间先显示加载中，别把上一次的结果当成这次的历史 -->
      <div v-if="loading" class="history-loading">加载中…</div>

      <template v-else>
        <NoteItem
          v-for="item in history"
          :key="item.created_time"
          :item="item"
          :show-star="false"
          :conflict="conflictIds.includes(Number(item.id))"
          @select="emit('preview', $event)"
        />
      </template>
    </div>
  </div>
</template>

<style scoped>
/* 面板外壳：宽度和高度都等于 .history 的外框，给关闭按钮当定位锚点 */
.history-wrap {
  position: relative;
  flex: 0 0 320px;
  /* flex 项的自动最小宽度是 min-content，条目里 nowrap 的长行会把它撑开，
     面板就跟着变宽、.note-line-one 永远溢出不了也就没有省略号。
     钉成 0 才能让宽度老老实实是 320px，超出的部分走省略号 */
  min-width: 0;
  min-height: 0;
}

/* 历史版本面板：和左侧笔记列表同款外观 */
.history {
  height: 100%;
  padding: 6px;
  overflow-y: auto;
  overflow-x: hidden;
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: var(--radius);
}

/* 历史版本请求中：面板里先占个位，别让人对着上一次的旧列表 */
.history-loading {
  padding: 16px 0;
  text-align: center;
  font-size: 12px;
  color: var(--faint);
}

/* 关闭按钮：挂在 .history 外框上，右上角外侧 */
.history-close {
  position: absolute;
  right: 2px;
  bottom: calc(100% + 8px);
  z-index: 5;
  width: 32px;
  height: 16px;
  padding: 0;
  display: grid;
  place-items: center;
  text-align: center;
  line-height: 1;
  font-size: 22px;
  color: var(--muted);
  background: transparent;
  border: 0;
  transform: translateX(8px);
  cursor: pointer;
  transition: color .15s ease;
}

.history-close:hover {
  color: var(--text);
}
</style>
