<script setup>
import { ref } from 'vue'
import { useToast } from '../composables/useToast'

const props = defineProps({
  // 正文第一行的预览
  title: {
    type: String,
    default: '',
  },
  starred: Boolean,
  pinned: Boolean,
  // 新建但还没保存的笔记没有 id，置顶/加星/历史都落不到实处
  canOperate: Boolean,
  saveAble: Boolean,
  historyOpen: Boolean,
  // 是否处于调试模式：调试模式下连点「已保存」会退出
  debug: Boolean,
  // 两块编辑区并排时才显示「关闭」：只剩一块时不给关，免得编辑区全被收掉
  closable: Boolean,
  // 两块并排时「新建」由右侧提供，左侧让出来，避免出现两个入口；
  // 只有一块时它自己带「新建」
  creatable: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits([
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
  'debug-off',
  'close',
])

// 「操作」下拉是否展开，纯前端状态，不落库
const open = ref(false)

const { show: toast } = useToast()

// 彩蛋：连续点 5 次「已保存」进入调试模式；调试模式下再连点 5 次退出。
// 两次点击隔太久就重新数；按钮变回「保存」时也从零开始
const SAVED_CLICK_WINDOW = 1500
let savedClicks = 0
let lastSavedClickAt = 0

function onSaveClick() {
  if (props.saveAble) {
    savedClicks = 0
  } else {
    const now = Date.now()
    savedClicks = now - lastSavedClickAt > SAVED_CLICK_WINDOW ? 1 : savedClicks + 1
    lastSavedClickAt = now

    if (savedClicks === 5) {
      savedClicks = 0

      if (props.debug) {
        toast('已退出调试模式')
        emit('debug-off')
      } else {
        toast('已进入调试模式')
        emit('debug')
      }
    }
  }

  emit('save')
}

function toggleActions() {
  if (!props.canOperate) return
  open.value = !open.value
}

function run(action) {
  open.value = false
  emit(action)
}
</script>

<template>
  <div class="right-bar">
    <span class="detail-first-line"><span v-if="starred" class="detail-star">★</span>{{ title }}</span>

    <div class="right-bar-right">
      <button
        type="button"
        class="btn"
        :class="{ 'btn-disabled': !saveAble }"
        @click="onSaveClick"
      >{{ saveAble ? '保存' : '已保存' }}</button>

      <button v-if="creatable" type="button" class="btn btn-danger" @click="emit('create')">新建</button>

      <!-- 收起这一块编辑区 -->
      <button v-if="closable" type="button" class="btn btn-normal" @click="emit('close')">关闭</button>

      <span class="menu-wrap">
        <button
          type="button"
          class="btn btn-normal btn-more"
          :class="{ 'btn-disabled': !canOperate }"
          title="操作"
          @click="toggleActions"
        >
          <svg class="more-dots" viewBox="0 0 18 6" aria-hidden="true">
            <circle cx="3" cy="3" r="1.6" />
            <circle cx="9" cy="3" r="1.6" />
            <circle cx="15" cy="3" r="1.6" />
          </svg>
        </button>

        <!-- 透明遮罩：接住「点了别处」，点哪儿都只是把菜单收起来 -->
        <span v-if="open" class="menu-mask" @click="open = false"></span>

        <div v-if="open" class="menu">
          <!-- 菜单项跟着当前状态在置顶/取消置顶之间换 -->
          <button v-if="!pinned" type="button" class="menu-item" @click="run('pin')">置顶</button>
          <button v-else type="button" class="menu-item" @click="run('unpin')">取消置顶</button>

          <!-- 加星：状态存在 vb_note.is_starred -->
          <button v-if="!starred" type="button" class="menu-item" @click="run('star')">加星</button>
          <button v-else type="button" class="menu-item" @click="run('unstar')">取消加星</button>

          <button type="button" class="menu-item" @click="run('shortcuts')">快捷键</button>

          <button
            type="button"
            class="menu-item"
            :class="{ 'menu-item-disabled': !canOperate }"
            @click="run('toggle-history')"
          >{{ historyOpen ? '隐藏历史版本' : '显示历史版本' }}</button>

          <button type="button" class="menu-item" @click="run('save-as-new')">转存为新笔记</button>
        </div>
      </span>
    </div>
  </div>
</template>

<style scoped>
/* 「操作」：三个点用 SVG 画，比文字省略号更容易对齐、看起来更圆润 */
.btn-more {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  padding: 0;
}

.more-dots {
  width: 18px;
  height: 6px;
  fill: currentColor;
}
</style>
