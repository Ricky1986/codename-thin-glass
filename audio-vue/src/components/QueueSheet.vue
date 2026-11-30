<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'
import SongRow from './SongRow.vue'
import { usePlayer } from '../composables/usePlayer'
import { fmtTime } from '../utils/format'

const props = defineProps({
  open: Boolean,
})

const emit = defineEmits(['close'])

const { queue, currentId, playing, durations, songById, selectQueueSong, clearQueue } = usePlayer()

// 队列里存的是 id，渲染前换成歌；查不到的（比如换了批次）自动略过
const queueSongs = computed(() => queue.value.map((id) => songById(id)).filter(Boolean))

function durOf(id) {
  return durations[id] ? fmtTime(durations[id]) : '--:--'
}

function onClear() {
  if (!queue.value.length) return
  clearQueue()
  emit('close')
}
</script>

<template>
  <div class="sheet" :class="{ show: open }">
    <div class="sheet-hd">
      <span>当前播放 ({{ queue.length }})</span>
      <button class="icon-btn" type="button" title="清空" @click="onClear">
        <AppIcon name="trash" />
      </button>
    </div>

    <div class="sheet-bd song-list">
      <SongRow
        v-for="(song, i) in queueSongs"
        :key="`${song.id}:${i}`"
        :song="song"
        :n="i + 1"
        :playing="song.id === currentId"
        :paused="song.id === currentId && !playing"
        :duration="durOf(song.id)"
        @select="selectQueueSong"
      />

      <div v-if="!queueSongs.length" class="song-empty">播放列表是空的</div>
    </div>
  </div>
</template>
