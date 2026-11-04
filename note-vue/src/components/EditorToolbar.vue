<script setup>
import { ref } from 'vue'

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
  // 右侧那块编辑区可以收起；左边的常驻编辑区没有关闭按钮
  closable: Boolean,
  // 右侧编辑区不提供「新建」：新建只从左边发起，免得两块的入口各造一条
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
  'close',
])

// 「操作」下拉是否展开，纯前端状态，不落库
const open = ref(false)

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
        @click="emit('save')"
      >{{ saveAble ? '保存' : '已保存' }}</button>

      <span class="menu-wrap">
        <button
          type="button"
          class="btn btn-normal"
          :class="{ 'btn-disabled': !canOperate }"
          @click="toggleActions"
        >操作</button>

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

          <button type="button" class="menu-item" @click="run('debug')">调试模式</button>
        </div>
      </span>

      <button v-if="creatable" type="button" class="btn btn-danger" @click="emit('create')">新建</button>

      <!-- 右侧编辑区才有：收起这一块，左边常驻编辑区保持不变 -->
      <button v-if="closable" type="button" class="btn btn-normal" @click="emit('close')">关闭</button>
    </div>
  </div>
</template>
