<script setup>
defineProps({
  narrow: Boolean,
})

defineEmits(['close'])
</script>

<template>
  <Teleport to="body">
    <div class="modal-mask" @click="$emit('close')">
      <div class="modal" :class="{ 'modal-narrow': narrow }" @click.stop>
        <div class="modal-head">
          <slot name="title" />

          <span class="modal-actions">
            <slot name="actions" />
            <span class="modal-close" @click="$emit('close')">×</span>
          </span>
        </div>

        <slot />
      </div>
    </div>
  </Teleport>
</template>
