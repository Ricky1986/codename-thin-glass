<script setup>
import BaseModal from './BaseModal.vue'

const emit = defineEmits(['close'])

// '+' 单独渲染成连接符，其余按键渲染成 kbd
const rows = [
  { keys: ['Ctrl', '+', 'S'], desc: '保存' },
  { keys: ['Ctrl', '+', 'C'], desc: '复制整行' },
  { keys: ['Ctrl', '+', 'X'], desc: '剪切整行' },
  { keys: ['Tab'], desc: '缩进 6 个空格，选中多行则整块缩进' },
  { keys: ['Shift', '+', 'Tab'], desc: '减少缩进，选中多行则整块减少' },
]
</script>

<template>
  <BaseModal narrow @close="emit('close')">
    <template #title>快捷键</template>

    <div class="modal-body shortcuts">
      <div v-for="row in rows" :key="row.desc" class="shortcut-row">
        <span class="shortcut-keys">
          <template v-for="(key, index) in row.keys" :key="index">
            <span v-if="key === '+'" class="shortcut-sep">+</span>
            <kbd v-else>{{ key }}</kbd>
          </template>
        </span>

        <span class="shortcut-desc">{{ row.desc }}</span>
      </div>
    </div>
  </BaseModal>
</template>
