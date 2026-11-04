<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { noteApi } from './api/note'
import { useNoteList } from './composables/useNoteList'
import { useNoteEditor } from './composables/useNoteEditor'
import { useIdleGuard } from './composables/useIdleGuard'
import { useToast } from './composables/useToast'
import { authed } from './composables/useAuth'
import { previewLineOne } from './utils/text'

import SearchBox from './components/SearchBox.vue'
import NoteList from './components/NoteList.vue'
import EditorToolbar from './components/EditorToolbar.vue'
import NoteEditor from './components/NoteEditor.vue'
import HistoryPanel from './components/HistoryPanel.vue'
import SplitPreview from './components/SplitPreview.vue'
import ContextMenu from './components/ContextMenu.vue'
import HistoryPreviewDialog from './components/HistoryPreviewDialog.vue'
import ShortcutsDialog from './components/ShortcutsDialog.vue'
import ToastHost from './components/ToastHost.vue'
import LoginGate from './components/LoginGate.vue'
import DebugBadge from './components/DebugBadge.vue'

const { show: toast } = useToast()

// 列表和编辑区各有自己的状态；编辑区的动作通过 list 就地更新左列
const list = useNoteList({ api: noteApi })
const editor = useNoteEditor({ api: noteApi, toast, list })

const {
  keyword,
  pinnedItems,
  normalItems,
  items,
  listVersion,
  onSearchInput,
  clearSearch,
  loadMore,
} = list

const {
  currentNoteId,
  content,
  saveAble,
  currentIsPinned,
  currentIsStarred,
  history,
  historyLoading,
  historyOpen,
  conflictWikilogIds,
  historyPreview,
  copied,
  setContent,
  create,
  changeCurrent,
  save,
  saveAsNew,
  pin,
  unpin,
  star,
  unstar,
  toggleHistory,
  closeHistory,
  previewHistory,
  closeHistoryPreview,
  copyHistory,
} = editor

// 长时间无操作进入空闲；一有活动先保存再放开编辑
const { idleMaskVisible, editorLocked } = useIdleGuard(save)

// ---- 纯前端 UI 状态，不落库 ----
const showShortcuts = ref(false)
const debugMode = ref(false)
// 列表条目右键菜单：null 表示没开；开着时记住鼠标坐标和点中的那条
const ctxMenu = ref(null)
// 右键「打开至右侧」的只读笔记，null 表示没有分屏
const splitNote = ref(null)

const titleLine = computed(() => previewLineOne(content.value))

// 右侧分屏的正文：打开的正好是编辑区这条时跟着编辑区实时走，
// 别显示列表里那份（可能还没保存的）旧快照
const splitContent = computed(() => {
  if (!splitNote.value) return ''

  if (Number(splitNote.value.note_id) === Number(currentNoteId.value)) {
    return content.value
  }

  return splitNote.value.content || ''
})

// 整表换新对象了，分屏开着的那条指回新列表里的同一条，
// 否则它永远停在旧对象上，后续的星标/内容就地更新都跟不过去
watch(listVersion, () => {
  if (!splitNote.value) return

  const fresh = items.value.find((item) => Number(item.note_id) === Number(splitNote.value.note_id))
  if (fresh) splitNote.value = fresh
})

// 列表条目右键：在鼠标位置弹出菜单。
// 贴着视口右边/下边时往回收，别让菜单跑出去一半
function openCtxMenu(event, item) {
  // 菜单实际尺寸：min-width 150 + 内边距/边框，高度约一行菜单项
  const menuWidth = 158
  const menuHeight = 56

  const x = Math.min(event.clientX, window.innerWidth - menuWidth - 8)
  const y = Math.min(event.clientY, window.innerHeight - menuHeight - 8)

  ctxMenu.value = {
    // 视口比菜单还窄的极端情况：至少贴在左上角 8px 处
    x: Math.max(8, x),
    y: Math.max(8, y),
    item,
  }
}

function closeCtxMenu() {
  ctxMenu.value = null
}

// 把右键点中的笔记开在编辑列右边；已经开着一块时换成这一条
function openToRight(item) {
  splitNote.value = item
  ctxMenu.value = null
}

// 拦截 Ctrl+S / Cmd+S，等价于点击保存按钮
function onGlobalKeydown(event) {
  if (!authed.value) return

  if ((event.ctrlKey || event.metaKey) && (event.key === 's' || event.key === 'S')) {
    event.preventDefault()
    save()
  }
}

onMounted(() => {
  // 没 token 就不必先撞一次 401：登录浮层直接盖上来，
  // 等从父窗口拿到 token 后由下面的 watch 补拉列表
  if (authed.value) list.reload()
  document.addEventListener('keydown', onGlobalKeydown)
})

// 从父窗口拿到 token 后把列表补上（首次进入未登录时没有发过请求）
watch(authed, (yes) => {
  if (yes) list.reload()
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onGlobalKeydown)
})
</script>

<template>
  <div class="pad">
    <div class="list-col">
      <!-- 搜索框：输入停顿一下再查 -->
      <SearchBox v-model="keyword" @search="onSearchInput" @clear="clearSearch" />

      <NoteList
        :pinned-items="pinnedItems"
        :normal-items="normalItems"
        :keyword="keyword"
        :current-note-id="currentNoteId"
        :debug-mode="debugMode"
        :list-version="listVersion"
        @select="changeCurrent"
        @context="openCtxMenu"
        @load-more="loadMore"
      />
    </div>

    <div class="note-pad">
      <EditorToolbar
        :title="titleLine"
        :starred="currentIsStarred"
        :pinned="currentIsPinned"
        :can-operate="currentNoteId !== -1"
        :save-able="saveAble"
        :history-open="historyOpen"
        @create="create"
        @save="save"
        @pin="pin"
        @unpin="unpin"
        @star="star"
        @unstar="unstar"
        @shortcuts="showShortcuts = true"
        @toggle-history="toggleHistory"
        @save-as-new="saveAsNew"
        @debug="debugMode = true"
      />

      <div class="edit-row">
        <NoteEditor
          :model-value="content"
          :keyword="keyword"
          :readonly="editorLocked"
          :mask-visible="idleMaskVisible"
          @update:model-value="setContent"
        />

        <!-- 历史版本（点按钮才出现）：条目样式复用左侧列表 -->
        <HistoryPanel
          v-if="historyOpen"
          :history="history"
          :loading="historyLoading"
          :conflict-ids="conflictWikilogIds"
          @close="closeHistory"
          @preview="previewHistory"
        />
      </div>
    </div>

    <!-- 分屏预览：列表条目右键「打开至右侧」后出现，挂在编辑列右边 -->
    <SplitPreview
      v-if="splitNote"
      :note="splitNote"
      :content="splitContent"
      @close="splitNote = null"
    />
  </div>

  <!-- 列表条目右键菜单 -->
  <ContextMenu
    v-if="ctxMenu"
    :x="ctxMenu.x"
    :y="ctxMenu.y"
    :item="ctxMenu.item"
    @close="closeCtxMenu"
    @open-right="openToRight"
  />

  <!-- 历史版本弹窗：只看，不动 textarea -->
  <HistoryPreviewDialog
    v-if="historyPreview"
    :version="historyPreview"
    :copied="copied"
    @copy="copyHistory"
    @close="closeHistoryPreview"
  />

  <!-- 快捷键说明：纯展示 -->
  <ShortcutsDialog v-if="showShortcuts" @close="showShortcuts = false" />

  <!-- 调试模式标记 -->
  <DebugBadge v-if="debugMode" />

  <!-- 轻提示 -->
  <ToastHost />

  <!-- 未登录：盖住应用，只留「从父窗口登录」 -->
  <LoginGate v-if="!authed" />
</template>
