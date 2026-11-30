<script setup>
import SongRow from './SongRow.vue'
import { fmtTime } from '../utils/format'

const props = defineProps({
  songs: {
    type: Array,
    default: () => [],
  },
  currentId: {
    type: String,
    default: '',
  },
  playing: Boolean,
  // 时长缓存：reactive 对象，探到新时长时行内数字跟着变
  durations: {
    type: Object,
    default: () => ({}),
  },
  empty: {
    type: String,
    default: '',
  },
  // 空列表这行字本身是不是重试按钮（取歌失败时）
  retryable: Boolean,
  // 排行：右边显示播放次数，不显示时长
  showCount: Boolean,
})

const emit = defineEmits(['select', 'retry'])

function durOf(id) {
  return props.durations[id] ? fmtTime(props.durations[id]) : '--:--'
}

function onEmptyClick() {
  if (props.retryable) emit('retry')
}
</script>

<template>
  <div class="song-list">
    <SongRow
      v-for="(song, i) in songs"
      :key="`${song.id}:${i}`"
      :song="song"
      :n="i + 1"
      :playing="song.id === currentId"
      :paused="song.id === currentId && !playing"
      :tail="showCount ? `${song.n} 次` : null"
      :duration="durOf(song.id)"
      @select="emit('select', $event)"
    />

    <div
      v-if="!songs.length"
      class="song-empty"
      :class="{ retry: retryable }"
      @click="onEmptyClick"
    >
      {{ empty }}
    </div>
  </div>
</template>
