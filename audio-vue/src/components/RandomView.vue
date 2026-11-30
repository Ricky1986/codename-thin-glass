<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

defineProps({
  active: Boolean,
})

const { songs, listState, loading, currentId, playing, durations, loadSongs, playFrom } = usePlayer()

const emptyText = computed(() => {
  if (songs.value.length) return '一首歌都没有'
  return listState.value === 'error' ? '没取到歌曲，点这里重试' : '加载中…'
})

const retryable = computed(() => !songs.value.length && listState.value === 'error')
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd hd-bar">
      <button class="icon-btn" type="button" @click="closeSub('#/random')">
        <AppIcon name="back" />
      </button>
      <div class="hd-title">随机FM</div>
      <button class="btn-refresh" type="button" :disabled="loading" @click="loadSongs">
        换一批
      </button>
    </header>

    <SongList
      :songs="songs"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      :empty="emptyText"
      :retryable="retryable"
      @retry="loadSongs"
      @select="song => playFrom(songs, song)"
    />
  </section>
</template>
