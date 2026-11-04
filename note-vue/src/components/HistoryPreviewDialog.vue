<script setup>
import BaseModal from './BaseModal.vue'
import { formatDate } from '../utils/date'

defineProps({
  version: {
    type: Object,
    required: true,
  },
  copied: Boolean,
})

const emit = defineEmits(['close', 'copy'])
</script>

<template>
  <BaseModal @close="emit('close')">
    <template #title>{{ formatDate('Y-m-d H:i:s', version.created_time) }}</template>

    <template #actions>
      <button type="button" class="modal-btn" @click="emit('copy')">{{ copied ? '已复制' : '复制' }}</button>
    </template>

    <pre class="modal-body">{{ version.content }}</pre>
  </BaseModal>
</template>
