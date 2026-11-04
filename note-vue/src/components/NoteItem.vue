<script setup>
import { computed } from 'vue'
import { formatDate } from '../utils/date'
import { highlightText, previewLineOne, previewLineTwo } from '../utils/text'

const props = defineProps({
  item: {
    type: Object,
    required: true,
  },
  // 搜索关键词：第二行里命中的词会标底色
  keyword: {
    type: String,
    default: '',
  },
  // 是否是编辑区当前打开的那条
  current: Boolean,
  showStar: {
    type: Boolean,
    default: true,
  },
  showPin: Boolean,
  // 调试模式下右下角显示 note_id / wikilog_id
  debug: Boolean,
  // 历史版本里，别处写过的那一版
  conflict: Boolean,
  // 只有左列列表需要右键菜单，历史条目保持浏览器默认行为
  contextable: Boolean,
})

const emit = defineEmits(['select', 'context'])

const dateText = computed(() => formatDate('Y-m-d H:i:s', props.item.created_time))
const lineOne = computed(() => previewLineOne(props.item.content))
const lineTwoHtml = computed(() => {
  return highlightText(previewLineTwo(props.item.content, props.keyword), props.keyword)
})

function onContextMenu(event) {
  if (!props.contextable) return

  event.preventDefault()
  emit('context', event, props.item)
}
</script>

<template>
  <div class="item" :class="{ currentItem: current }" @click="emit('select', item)" @contextmenu="onContextMenu">
    <div class="bar">
      <span>{{ dateText }}</span>

      <!-- 右上角这组按「星标在左、置顶在右」排 -->
      <span class="bar-tags">
        <span v-if="showStar && Number(item.is_starred) === 1" class="item-star">★</span>

        <span v-if="showPin && Number(item.is_pinned) === 1" class="item-pin">置顶</span>

        <span v-if="conflict" class="item-conflict">由其他界面保存</span>
      </span>
    </div>

    <div class="list-content">
      <div class="note-line-one">{{ lineOne }}</div>
      <div class="note-line-two" v-html="lineTwoHtml"></div>
    </div>

    <!-- 调试模式：右下角显示这条笔记的 note_id / wikilog_id -->
    <span v-if="debug" class="item-debug">id: {{ item.note_id }}, wikilog_id: {{ item.wikilog_id }}</span>
  </div>
</template>

<style scoped>
.item {
  position: relative;
  margin-bottom: 8px;
  padding: 9px 12px 9px 16px;
  border: 1px solid transparent;
  border-radius: 8px;
  background: var(--panel-2);
  cursor: pointer;
  overflow: hidden;
  transition: border-color .18s ease, background .18s ease, box-shadow .18s ease;
}

.item:hover {
  background: var(--panel-hover);
  border-color: var(--border-strong);
  box-shadow: 0 4px 16px rgba(0, 0, 0, .28);
}

.item.currentItem {
  border-color: rgba(91, 141, 239, .55);
  background: linear-gradient(180deg, rgba(91, 141, 239, .16), rgba(91, 141, 239, .05));
}

.item.currentItem::before {
  content: '';
  position: absolute;
  left: 0;
  top: 16%;
  bottom: 16%;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: var(--accent);
}

.bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
  font-size: 12px;
}

.bar > span:first-child {
  color: var(--faint);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* 条目右上角那组标记（星标 / 置顶 / 冲突）：两个挨在一起，靠 flex 的 gap */
.bar-tags {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

/* 加星条目的黄色星标：不套胶囊，就是个光杆星星 */
.item-star {
  font-size: 13px;
  line-height: 1;
  color: #ffc978;
}

/* 条目上的“置顶”标签；置顶分组标题里的数量胶囊同款 */
.item-pin {
  flex-shrink: 0;
  padding: 0 8px;
  font-size: 11px;
  line-height: 18px;
  border-radius: 999px;
  color: #ffc978;
  background: rgba(255, 186, 92, .12);
  border: 1px solid rgba(255, 186, 92, .3);
}

/* 冲突版本：别的设备写过、和本地这版撞上的那一版，标在历史条目右上角 */
.item-conflict {
  flex-shrink: 0;
  padding: 0 8px;
  font-size: 11px;
  line-height: 18px;
  border-radius: 999px;
  color: var(--danger);
  background: rgba(255, 138, 128, .12);
  border: 1px solid rgba(255, 138, 128, .3);
}

/* 调试模式下，列表条目右下角显示这条笔记的 note_id / wikilog_id */
.item-debug {
  position: absolute;
  right: 8px;
  bottom: 4px;
  font-family: var(--mono);
  font-size: 10px;
  line-height: 1;
  color: var(--faint);
  pointer-events: none;
}

.list-content {
  overflow: hidden;
}

.note-line-one {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 14px;
  font-weight: 600;
  line-height: 1.6;
  color: var(--text);
}

.note-line-two {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  margin-top: 1px;
  font-size: 13px;
  line-height: 1.6;
  color: var(--muted);
}

/* 搜索结果第二行里命中的词：跟编辑区同一个蓝底，字提亮一档保证看得清 */
.note-line-two :deep(mark) {
  background: #00f;
  color: var(--text);
  border-radius: 2px;
}
</style>
