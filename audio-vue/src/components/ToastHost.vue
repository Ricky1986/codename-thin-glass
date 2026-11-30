<script setup>
import { useToast } from '../composables/useToast'

const { toasts } = useToast()
</script>

<template>
  <Teleport to="body">
    <div class="toast-host">
      <div v-for="toast in toasts" :key="toast.id" class="toast">{{ toast.message }}</div>
    </div>
  </Teleport>
</template>
