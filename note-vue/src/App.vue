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
import EditPad from './components/EditPad.vue'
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

// 右侧编辑区：和左边各持一份 useNoteEditor 状态，互不干扰。
// 保存/置顶/加星仍通过同一个 list 就地更新左列。
const rightEditor = useNoteEditor({ api: noteApi, toast, list })

const {
  currentNoteId: rightNoteId,
  content: rightContent,
  saveAble: rightSaveAble,
  currentIsPinned: rightIsPinned,
  currentIsStarred: rightIsStarred,
  history: rightHistory,
  historyLoading: rightHistoryLoading,
  historyOpen: rightHistoryOpen,
  conflictWikilogIds: rightConflictIds,
  historyPreview: rightHistoryPreview,
  copied: rightCopied,
  setContent: setRightContent,
  create: createRight,
  changeCurrent: changeRightCurrent,
  save: saveRight,
  saveAsNew: saveRightAsNew,
  pin: pinRight,
  unpin: unpinRight,
  star: starRight,
  unstar: unstarRight,
  toggleHistory: toggleRightHistory,
  closeHistory: closeRightHistory,
  previewHistory: previewRightHistory,
  closeHistoryPreview: closeRightHistoryPreview,
  copyHistory: copyRightHistory,
} = rightEditor

// ---- 纯前端 UI 状态，不落库 ----
const showShortcuts = ref(false)
const debugMode = ref(false)
// 列表条目右键菜单：null 表示没开；开着时记住鼠标坐标和点中的那条
const ctxMenu = ref(null)
// 右侧编辑区是否展开
const rightOpen = ref(false)

// 两块编辑区一起保存；右侧收起时不打扰它（收起前已经存过了）
function saveAll() {
  return rightOpen.value ? Promise.all([save(), saveRight()]) : save()
}

// 长时间无操作进入空闲；一有活动先保存再放开编辑。
// 醒来后重拉一次左列：休眠期间别处可能新建或改过笔记
const { idleMaskVisible, editorLocked } = useIdleGuard(saveAll, {
  onLeaveIdle: () => list.reload(),
})

const titleLine = computed(() => previewLineOne(content.value))
const rightTitle = computed(() => previewLineOne(rightContent.value))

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

// 把右键点中的笔记开在右边的独立编辑区；已经开着一块时换成这一条
function openToRight(item) {
  ctxMenu.value = null

  // 同一支笔记不能两边同时编辑：两边各拿一份缓冲，后保存的会把对方覆盖掉
  if (Number(item.note_id) === Number(currentNoteId.value)) {
    toast('该笔记已在左侧打开')
    return
  }

  // 右侧开着的就是这条：保持原样，别冲掉它还没保存的改动
  if (rightOpen.value && Number(item.note_id) === Number(rightNoteId.value)) return

  rightOpen.value = true
  changeRightCurrent(item)
}

// 收起右侧编辑区之前，先存掉它没保存的改动
async function closeRight() {
  if (rightSaveAble.value) await saveRight()
  rightOpen.value = false
}

// 两块面板并排时，左侧的「关闭」不是收起左侧，而是把右侧正在看的笔记交给左侧，
// 再收起右侧：左侧原来的笔记先存掉，右侧没保存的改动跟着状态一起过来
async function closeLeft() {
  if (!rightOpen.value) return
  if (saveAble.value) await save()

  editor.adopt(rightEditor)
  // 右侧的缓冲已经交给左侧了，清空它，免得以后打开别的笔记时把旧内容又存一遍
  rightEditor.resetCurrent()
  rightOpen.value = false
}

// 列表点选：点中的这条如果正在右侧编辑，先把它从右侧收起，
// 否则同一支笔记会在两边各留一份缓冲
async function selectNote(item) {
  if (rightOpen.value && Number(item.note_id) === Number(rightNoteId.value)) {
    await closeRight()
  }
  changeCurrent(item)
}

// 拦截 Ctrl+S / Cmd+S，等价于点击保存按钮（两块编辑区一起存）
function onGlobalKeydown(event) {
  if (!authed.value) return

  if ((event.ctrlKey || event.metaKey) && (event.key === 's' || event.key === 'S')) {
    event.preventDefault()
    saveAll()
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
        @select="selectNote"
        @context="openCtxMenu"
        @load-more="loadMore"
      />
    </div>

    <EditPad
      :model-value="content"
      :keyword="keyword"
      :title="titleLine"
      :starred="currentIsStarred"
      :pinned="currentIsPinned"
      :can-operate="currentNoteId !== -1"
      :save-able="saveAble"
      :history-open="historyOpen"
      :debug="debugMode"
      :readonly="editorLocked"
      :mask-visible="idleMaskVisible"
      :history="history"
      :history-loading="historyLoading"
      :conflict-ids="conflictWikilogIds"
      :closable="rightOpen"
      :creatable="!rightOpen"
      @update:model-value="setContent"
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
      @debug-off="debugMode = false"
      @close-history="closeHistory"
      @preview="previewHistory"
      @close="closeLeft"
    />

    <!-- 右侧编辑区：列表条目右键「打开至右侧」后出现，和左边各自独立编辑 -->
    <EditPad
      v-if="rightOpen"
      :model-value="rightContent"
      :keyword="keyword"
      :title="rightTitle"
      :starred="rightIsStarred"
      :pinned="rightIsPinned"
      :can-operate="rightNoteId !== -1"
      :save-able="rightSaveAble"
      :history-open="rightHistoryOpen"
      :debug="debugMode"
      :readonly="editorLocked"
      :mask-visible="idleMaskVisible"
      :history="rightHistory"
      :history-loading="rightHistoryLoading"
      :conflict-ids="rightConflictIds"
      closable
      @update:model-value="setRightContent"
      @create="createRight"
      @save="saveRight"
      @pin="pinRight"
      @unpin="unpinRight"
      @star="starRight"
      @unstar="unstarRight"
      @shortcuts="showShortcuts = true"
      @toggle-history="toggleRightHistory"
      @save-as-new="saveRightAsNew"
      @debug="debugMode = true"
      @debug-off="debugMode = false"
      @close-history="closeRightHistory"
      @preview="previewRightHistory"
      @close="closeRight"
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

  <!-- 历史版本弹窗：右侧编辑区也各有一份，只看，不动 textarea -->
  <HistoryPreviewDialog
    v-if="rightHistoryPreview"
    :version="rightHistoryPreview"
    :copied="rightCopied"
    @copy="copyRightHistory"
    @close="closeRightHistoryPreview"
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
