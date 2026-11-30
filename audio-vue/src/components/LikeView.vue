<script setup>
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

defineProps({
  active: Boolean,
})

const { likes, currentId, playing, durations, playFrom } = usePlayer()
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd hd-bar">
      <button class="icon-btn" type="button" @click="closeSub('#/like')">
        <AppIcon name="back" />
      </button>
      <div class="hd-title">我喜欢的</div>
    </header>

    <SongList
      :songs="likes"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      empty="还没有喜欢的音乐，在播放页点右上角的心"
      @select="song => playFrom(likes, song)"
    />
  </section>
</template>
