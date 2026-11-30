<script setup>
import { computed } from 'vue'

// 图标一律走内联 SVG，整页除了示例音频外不依赖任何外部资源。
// 每个值是一条或多条 path 的 d，viewBox 统一 24×24。
const ICONS = {
  play: ['M8 5v14l11-7z'],
  pause: ['M6 5h4v14H6zM14 5h4v14h-4z'],
  prev: ['M6 5h2v14H6zM20 5v14l-11-7z'],
  next: ['M16 5h2v14h-2zM4 5l11 7-11 7z'],
  repeat: ['M7 7h10v3l4-4-4-4v3H5v6h2V7zm10 10H7v-3l-4 4 4 4v-3h12v-6h-2v4z'],
  shuffle: ['M10.59 9.17 5.41 4 4 5.41l5.17 5.17 1.42-1.41zM14.5 4l2.04 2.04L4 18.59 5.41 20 17.96 7.46 20 9.5V4h-5.5zm.33 9.41-1.41 1.41 3.13 3.13L14.5 20H20v-5.5l-2.04 2.04-3.13-3.13z'],
  order: ['M4 6h11v2H4zM4 11h11v2H4zM4 16h7v2H4z', 'M16 10.5l5 3.5-5 3.5z'],
  queue: ['M3 6h12v2H3zM3 10h12v2H3zM3 14h8v2H3z', 'M16 11l5 3.5-5 3.5z'],
  heart: ['M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z'],
  down: ['M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z'],
  note: ['M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z'],
  trash: ['M9 3h6l1 2h4v2H4V5h4l1-2zM6 8h12l-1 13H7L6 8z'],
  back: ['M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z'],
  history: ['M13 3a9 9 0 0 0-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42A8.95 8.95 0 0 0 13 21a9 9 0 0 0 0-18zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z'],
}

const props = defineProps({
  name: {
    type: String,
    required: true,
  },
})

const paths = computed(() => ICONS[props.name] || [])
</script>

<template>
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path v-for="(d, i) in paths" :key="i" :d="d" />
  </svg>
</template>
