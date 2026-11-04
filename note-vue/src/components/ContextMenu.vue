<script setup>
defineProps({
  x: {
    type: Number,
    required: true,
  },
  y: {
    type: Number,
    required: true,
  },
  item: {
    type: Object,
    required: true,
  },
})

defineEmits(['close', 'open-right'])
</script>

<template>
  <Teleport to="body">
    <div>
      <!-- 透明遮罩接住「点了别处」，点哪儿都只是把菜单关掉 -->
      <span class="menu-mask" @click="$emit('close')"></span>

      <div class="ctx-menu" :style="{ left: x + 'px', top: y + 'px' }">
        <button type="button" class="menu-item" @click="$emit('open-right', item)">打开至右侧</button>
      </div>
    </div>
  </Teleport>
</template>
