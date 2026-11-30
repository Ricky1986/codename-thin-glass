<script setup>
import { computed } from 'vue'
import { pad2 } from '../utils/format'

const props = defineProps({
  song: {
    type: Object,
    required: true,
  },
  n: {
    type: Number,
    required: true,
  },
  // 正在播放 / 暂停：由列表统一传，行本身不关心队列
  playing: Boolean,
  paused: Boolean,
  // 右边的格子：给了就显示次数（排行），否则显示时长
  tail: {
    type: String,
    default: null,
  },
  duration: {
    type: String,
    default: '--:--',
  },
})

const emit = defineEmits(['select'])

const sub = computed(() => props.song.artist + (props.song.album ? ` · ${props.song.album}` : ''))
</script>

<template>
  <div class="song" :class="{ playing, paused }" @click="emit('select', song)">
    <div class="song-idx" :data-n="pad2(n)">
      <span v-if="playing" class="bars"><i></i><i></i><i></i></span>
      <template v-else>{{ pad2(n) }}</template>
    </div>

    <div class="song-main">
      <div class="song-title">{{ song.title }}</div>
      <div class="song-sub">{{ sub }}</div>
    </div>

    <div v-if="tail == null" class="song-dur">{{ duration }}</div>
    <div v-else class="song-count">{{ tail }}</div>
  </div>
</template>
