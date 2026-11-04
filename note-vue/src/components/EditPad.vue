<script setup>
import EditorToolbar from './EditorToolbar.vue'
import NoteEditor from './NoteEditor.vue'
import HistoryPanel from './HistoryPanel.vue'

defineProps({
  // 编辑区正文
  modelValue: {
    type: String,
    default: '',
  },
  // 搜索关键词，只用来画高亮
  keyword: {
    type: String,
    default: '',
  },
  // 工具栏上的标题（正文第一行预览）
  title: {
    type: String,
    default: '',
  },
  starred: {
    type: [Boolean, Number],
    default: false,
  },
  pinned: {
    type: [Boolean, Number],
    default: false,
  },
  // 新建但还没保存的笔记没有 id，置顶/加星/历史都落不到实处
  canOperate: Boolean,
  saveAble: Boolean,
  historyOpen: Boolean,
  // 空闲 / 保存期间锁住编辑
  readonly: Boolean,
  // 退出空闲到保存返回之间盖住编辑区
  maskVisible: Boolean,
  history: {
    type: Array,
    default: () => [],
  },
  historyLoading: Boolean,
  conflictIds: {
    type: Array,
    default: () => [],
  },
  // 右侧那块编辑区可以收起；左边的常驻编辑区没有关闭按钮
  closable: Boolean,
  // 右侧编辑区不提供「新建」：新建只从左边发起，免得两块的入口各造一条
  creatable: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits([
  'update:modelValue',
  'create',
  'save',
  'pin',
  'unpin',
  'star',
  'unstar',
  'shortcuts',
  'toggle-history',
  'save-as-new',
  'debug',
  'close-history',
  'preview',
  'close',
])
</script>

<template>
  <div class="note-pad edit-pad">
    <EditorToolbar
      :title="title"
      :starred="starred"
      :pinned="pinned"
      :can-operate="canOperate"
      :save-able="saveAble"
      :history-open="historyOpen"
      :closable="closable"
      :creatable="creatable"
      @create="emit('create')"
      @save="emit('save')"
      @pin="emit('pin')"
      @unpin="emit('unpin')"
      @star="emit('star')"
      @unstar="emit('unstar')"
      @shortcuts="emit('shortcuts')"
      @toggle-history="emit('toggle-history')"
      @save-as-new="emit('save-as-new')"
      @debug="emit('debug')"
      @close="emit('close')"
    />

    <div class="edit-row">
      <NoteEditor
        :model-value="modelValue"
        :keyword="keyword"
        :readonly="readonly"
        :mask-visible="maskVisible"
        @update:model-value="emit('update:modelValue', $event)"
      />

      <!-- 历史版本（点按钮才出现）：条目样式复用左侧列表 -->
      <HistoryPanel
        v-if="historyOpen"
        :history="history"
        :loading="historyLoading"
        :conflict-ids="conflictIds"
        @close="emit('close-history')"
        @preview="emit('preview', $event)"
      />
    </div>
  </div>
</template>
