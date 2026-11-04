<script setup>
import { nextTick, ref, watch } from 'vue'
import NoteItem from './NoteItem.vue'

const props = defineProps({
  pinnedItems: {
    type: Array,
    default: () => [],
  },
  normalItems: {
    type: Array,
    default: () => [],
  },
  keyword: {
    type: String,
    default: '',
  },
  currentNoteId: {
    type: [Number, String],
    default: -1,
  },
  debugMode: Boolean,
  // 列表整体重置的标记，变化时把滚动条拉回顶部
  listVersion: {
    type: Number,
    default: 0,
  },
})

const emit = defineEmits(['select', 'context', 'load-more'])

// 置顶分组是否展开：默认折叠，纯前端状态，不落库
const showPinned = ref(false)
const scrollEl = ref(null)

function isCurrent(item) {
  return Number(item.note_id) === Number(props.currentNoteId)
}

function onSelect(item) {
  emit('select', item)
}

function onContext(event, item) {
  emit('context', event, item)
}

function onScroll(event) {
  const el = event.target

  // 离底不到 80px 就开始要下一页，别等真滚到底
  if (el.scrollHeight - el.scrollTop - el.clientHeight < 80) {
    emit('load-more')
  }
}

// 一页装不满容器（超大屏）时不会出现滚动条，也就没有滚动事件，先补到能滚为止
function checkFill() {
  nextTick(() => {
    const el = scrollEl.value
    if (el && el.scrollHeight <= el.clientHeight) {
      emit('load-more')
    }
  })
}

// 列表换了一批（保存、置顶之后），滚动位置回顶部，再检查一次是否装得满
watch(
  () => props.listVersion,
  () => {
    nextTick(() => {
      if (scrollEl.value) scrollEl.value.scrollTop = 0
      checkFill()
    })
  },
)

// 首屏 / 追加一页之后，容器可能还是没满
watch(
  () => [props.pinnedItems.length, props.normalItems.length],
  checkFill,
  { immediate: true },
)
</script>

<template>
  <div class="list">
    <div ref="scrollEl" class="list-scroll" @scroll="onScroll">

      <!-- 置顶分组（整组可折叠） -->
      <div v-if="pinnedItems.length" class="group">
        <div class="group-head" @click="showPinned = !showPinned">
          <span class="group-head-left">
            <span class="group-title">置顶</span>
            <span class="group-count">{{ pinnedItems.length }}</span>
          </span>
          <span class="group-arrow">{{ showPinned ? '▾' : '▸' }}</span>
        </div>

        <!-- 用 v-show 而非 v-if：折叠只是隐藏，展开时不必重新渲染整组 -->
        <div v-show="showPinned">
          <NoteItem
            v-for="item in pinnedItems"
            :key="item.note_id"
            :item="item"
            :keyword="keyword"
            :current="isCurrent(item)"
            :debug="debugMode"
            contextable
            show-pin
            @select="onSelect"
            @context="onContext"
          />
        </div>
      </div>

      <!-- 其余笔记（搜索时这里包含置顶项，置顶胶囊照常显示） -->
      <NoteItem
        v-for="item in normalItems"
        :key="item.note_id"
        :item="item"
        :keyword="keyword"
        :current="isCurrent(item)"
        :debug="debugMode"
        contextable
        show-pin
        @select="onSelect"
        @context="onContext"
      />
    </div>
  </div>
</template>

<style scoped>
/* 列表面板：条目区滚动到最底下时自动加载下一页 */
.list {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: var(--radius);
}

/* 条目区：这里才是滚动容器 */
.list-scroll {
  flex: 1;
  min-height: 0;
  padding: 6px;
  overflow-y: auto;
  overflow-x: hidden;
}

/* 只有列表顶层的最后一项去掉下边距；分组内部的 item 保留间距 */
.list-scroll > :deep(.item:last-child) {
  margin-bottom: 0;
}

/* ---- 分组标题（“置顶”折叠按钮） ---- */
.group {
  margin-bottom: 4px;
}

.group-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  padding: 7px 12px 7px 16px;
  border-radius: 8px;
  cursor: pointer;
  user-select: none;
  transition: background .18s ease;
}

.group-head:hover {
  background: var(--panel-hover);
}

.group-title {
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .5px;
  color: var(--muted);
}

/* 标题和数量挨在一起靠左，箭头单独占最右 */
.group-head-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* 数量胶囊与条目上的“置顶”标签同款 */
.group-count {
  flex-shrink: 0;
  padding: 0 8px;
  font-size: 11px;
  line-height: 18px;
  border-radius: 999px;
  color: #ffc978;
  background: rgba(255, 186, 92, .12);
  border: 1px solid rgba(255, 186, 92, .3);
}

.group-arrow {
  width: 16px;
  font-size: 20px;
  line-height: 1;
  text-align: center;
  color: var(--faint);
  transition: color .18s ease;
}

.group-head:hover .group-arrow {
  color: var(--text);
}
</style>
