<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { writeClipboard } from '../utils/clipboard'
import { indentSelection, outdentSelection } from '../utils/indent'
import { highlightText } from '../utils/text'

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  // 搜索关键词：高亮层只画关键词底色
  keyword: {
    type: String,
    default: '',
  },
  // 空闲 / 保存期间锁住编辑
  readonly: Boolean,
  // 退出空闲到保存返回之间盖住编辑区
  maskVisible: Boolean,
})

const emit = defineEmits(['update:modelValue'])

const textareaEl = ref(null)
// 高亮层要跟着 textarea 的滚动位移，滚多少这里记多少
const scrollTop = ref(0)
const scrollLeft = ref(0)

const highlightedContent = computed(() => highlightText(props.modelValue, props.keyword))

// 高亮层内层跟着 textarea 滚，不然关键词底色会留在原地
const backdropStyle = computed(() => ({
  transform: `translate(${-scrollLeft.value}px, ${-scrollTop.value}px)`,
}))

// 高亮层跟 textarea 的滚动位置走
function syncScroll() {
  const el = textareaEl.value
  if (!el) return

  scrollTop.value = el.scrollTop
  scrollLeft.value = el.scrollLeft
}

// 换笔记、新建时内容是程序改的，textarea 的滚动条不一定派发 scroll 事件，补一次同步
watch(() => props.modelValue, () => {
  nextTick(syncScroll)
})

// 锁住编辑时失焦，避免光标停在编辑区
watch(() => props.readonly, (locked) => {
  if (locked) textareaEl.value?.blur()
})

function onInput(event) {
  emit('update:modelValue', event.target.value)
}

function applySelection(value, start, end) {
  // 程序改 value 时浏览器会把视口带到末尾，先记下当前位置，回复选区后拨回来
  const top = textareaEl.value?.scrollTop ?? 0
  const left = textareaEl.value?.scrollLeft ?? 0

  emit('update:modelValue', value)

  nextTick(() => {
    const el = textareaEl.value
    if (!el) return
    el.selectionStart = start
    el.selectionEnd = end
    el.scrollTop = top
    el.scrollLeft = left
  })
}

// 处理 textarea 里的 Tab / Shift+Tab
function handleTab(event) {
  const el = event.target

  if (event.shiftKey) {
    const result = outdentSelection(props.modelValue, el.selectionStart, el.selectionEnd)
    if (result) applySelection(result.value, result.start, result.end)
    return
  }

  const result = indentSelection(props.modelValue, el.selectionStart, el.selectionEnd)
  applySelection(result.value, result.start, result.end)
}

// 文本区按键分发：Tab 缩进、Ctrl+C 复制整行、Ctrl+X 剪切整行
function onKeydown(event) {
  if (event.key === 'Tab') {
    event.preventDefault()
    handleTab(event)
    return
  }

  if (handleCopy(event)) return

  handleCut(event)
}

// 像 VS Code 那样，没选中内容时复制整行
//  - 有选区：不拦截，交给浏览器原生复制
//  - 剪贴板里带上行尾换行；最后一行本来就没有换行，只放内容
function handleCopy(event) {
  if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) return false
  if (event.key !== 'c' && event.key !== 'C') return false

  const el = event.target
  const start = el.selectionStart
  const end = el.selectionEnd

  // 有选区时走默认复制
  if (start !== end) return false

  const value = props.modelValue
  const lineStart = value.lastIndexOf('\n', start - 1) + 1
  const lineEnd = value.indexOf('\n', start)
  const lineText = lineEnd === -1 ? value.slice(lineStart) : value.slice(lineStart, lineEnd + 1)

  event.preventDefault()
  writeClipboard(lineText)
  return true
}

// 像 VS Code 那样，没选中内容时剪切整行
//  - 有选区：不拦截，交给浏览器原生剪切
//  - 光标在某一行：连同行尾换行一起剪切，光标落到原行首
//  - 最后一行（末尾没有换行）：连前面的换行一起删，剪贴板里只放这行内容，
//    否则剪完会多出一个空行
function handleCut(event) {
  if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) return
  if (event.key !== 'x' && event.key !== 'X') return

  const el = event.target
  const start = el.selectionStart
  const end = el.selectionEnd

  // 有选区时走默认剪切
  if (start !== end) return

  const value = props.modelValue
  const lineStart = value.lastIndexOf('\n', start - 1) + 1
  const lineEnd = value.indexOf('\n', start)

  let cutText
  let next
  let caret

  if (lineEnd === -1) {
    // ---- 最后一行 ----
    cutText = value.slice(lineStart)
    const removeStart = lineStart > 0 ? lineStart - 1 : 0
    next = value.slice(0, removeStart)
    caret = removeStart
  } else {
    // ---- 普通行：把换行符也带上 ----
    cutText = value.slice(lineStart, lineEnd + 1)
    next = value.slice(0, lineStart) + value.slice(lineEnd + 1)
    caret = lineStart
  }

  event.preventDefault()

  // 空文档，没有可剪的东西（也避免把剪贴板清成空串）
  if (!cutText && next === value) return

  // 回车后 value 被重写，浏览器会把光标带到末尾、视口滚到底；先记住剪切前的滚动位置
  const top = el.scrollTop
  const left = el.scrollLeft

  writeClipboard(cutText)
  emit('update:modelValue', next)

  nextTick(() => {
    const element = textareaEl.value
    if (!element) return
    element.focus({ preventScroll: true })
    element.selectionStart = element.selectionEnd = caret
    // 选区恢复不会自己把视口带回来，这里显式拨回剪切前的滚动位置
    element.scrollTop = top
    element.scrollLeft = left
  })
}
</script>

<template>
  <div class="editor">
    <!-- 编辑区：textarea 下面垫一层只画关键词底色的高亮层，两层滚动同步 -->
    <div class="editor-backdrop" aria-hidden="true">
      <div class="editor-backdrop-inner" :style="backdropStyle" v-html="highlightedContent"></div>
    </div>

    <textarea
      ref="textareaEl"
      class="editor-textarea"
      :value="modelValue"
      :readonly="readonly"
      @input="onInput"
      @scroll="syncScroll"
      @keydown="onKeydown"
    ></textarea>

    <div v-if="maskVisible" class="editor-mask">
      <span class="editor-mask-text">正在恢复编辑…</span>
    </div>
  </div>
</template>

<style scoped>
/* 编辑区外框：背景和边框放这儿，textarea 本身透明，下面的高亮层才透得出来 */
.editor {
  position: relative;
  flex: 1;
  min-width: 0;
  min-height: 0;
  display: flex;
  background: rgba(9, 12, 18, .55);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  transition: border-color .18s ease, box-shadow .18s ease;
}

.editor:focus-within {
  border-color: rgba(91, 141, 239, .55);
  box-shadow: 0 0 0 3px rgba(91, 141, 239, .14);
}

/* 高亮层：垫在 textarea 底下，只画搜索词的底色，文字设成透明 */
.editor-backdrop {
  position: absolute;
  inset: 0;
  overflow: hidden;
  pointer-events: none;
  user-select: none;
  color: transparent;
}

/* 内层跟着 textarea 的滚动位移；内边距、字体、换行规则必须和 .editor-textarea 一模一样，
   右边多留 8px，抵掉 textarea 常驻滚动条占掉的那一块，否则换行位置会对不上 */
.editor-backdrop-inner {
  padding: 14px 24px 14px 16px;
  font-family: var(--mono);
  font-size: 14px;
  line-height: 1.7;
  tab-size: 6;
  white-space: pre-wrap;
  overflow-wrap: break-word;
}

/* 关键词底色：不加 padding / border，免得把字挤歪 */
.editor-backdrop :deep(mark) {
  background: #00f;
  color: transparent;
  border-radius: 2px;
}

.editor-textarea {
  position: relative;
  z-index: 1;
  flex: 1;
  min-height: 0;
  width: 100%;
  padding: 14px 16px;
  resize: none;
  border: 0;
  border-radius: inherit;
  background: transparent;
  color: var(--text);
  font-family: var(--mono);
  font-size: 14px;
  line-height: 1.7;
  caret-color: var(--accent);
  outline: none;
  tab-size: 6;
  white-space: pre-wrap;
  overflow-wrap: break-word;
  /* 滚动条常驻占位，宽度始终和高亮层对得上 */
  scrollbar-gutter: stable;
}

/* 退出空闲到保存返回之间的遮罩：这段时间 readonly 还没解除，
   盖住编辑区，免得看起来能编辑却敲不进字 */
.editor-mask {
  position: absolute;
  inset: 0;
  z-index: 2; /* 压住 .editor-textarea 的 z-index: 1 */
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: inherit;
  background: rgba(9, 12, 18, .6);
  pointer-events: none;
  user-select: none;
}

.editor-mask-text {
  font-size: 12px;
  color: var(--muted);
}
</style>
