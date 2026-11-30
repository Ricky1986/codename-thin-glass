<script setup>
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

defineProps({
  active: Boolean,
})

const { recent, currentId, playing, durations, playFrom } = usePlayer()
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd hd-bar">
      <button class="icon-btn" type="button" @click="closeSub('#/recent')">
        <AppIcon name="back" />
      </button>
      <div class="hd-title">最近播放</div>
    </header>

    <SongList
      :songs="recent"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      empty="还没有播放记录"
      @select="song => playFrom(recent, song)"
    />
  </section>
</template>
