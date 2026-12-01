<script setup>
import AppIcon from './AppIcon.vue'
import { usePlayer } from '../composables/usePlayer'
import { openPlayer, openQueue } from '../composables/useRoute'

const { currentSong, playing, progressPercent, currentCover, togglePlay, next } = usePlayer()
</script>

<template>
  <div
    v-if="currentSong"
    class="mini show"
    :class="{ playing }"
    @click="openPlayer"
  >
    <div class="mini-cover" :style="{ '--cover': currentCover }">
      <AppIcon name="note" />
    </div>

    <div class="mini-info">
      <div class="mini-title">{{ currentSong.title }}</div>
      <div class="mini-artist">{{ currentSong.artist }}</div>
    </div>

    <button class="icon-btn" type="button" @click.stop="togglePlay">
      <AppIcon :name="playing ? 'pause' : 'play'" />
    </button>
    <button class="icon-btn" type="button" @click.stop="next(false)">
      <AppIcon name="next" />
    </button>
    <button class="icon-btn" type="button" @click.stop="openQueue">
      <AppIcon name="queue" />
    </button>

    <div class="mini-progress"><i :style="{ width: `${progressPercent}%` }"></i></div>
  </div>
</template>
