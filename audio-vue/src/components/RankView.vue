<script setup>
import { computed, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { RANK } from '../data/music'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

defineProps({
  active: Boolean,
})

const emit = defineEmits(['change-tab'])

const { currentId, playing, durations, playFrom } = usePlayer()

const tab = ref('week')
const songs = computed(() => RANK[tab.value] || [])

function selectTab(name) {
  if (name === tab.value) return
  tab.value = name
  emit('change-tab')
}
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd hd-bar">
      <button class="icon-btn" type="button" @click="closeSub('#/rank')">
        <AppIcon name="back" />
      </button>
      <div class="hd-title">我最常听</div>
    </header>

    <div class="rank-tabs">
      <button
        class="rank-tab"
        :class="{ active: tab === 'week' }"
        type="button"
        @click="selectTab('week')"
      >
        近7日
      </button>
      <button
        class="rank-tab"
        :class="{ active: tab === 'all' }"
        type="button"
        @click="selectTab('all')"
      >
        所有时间
      </button>
    </div>

    <SongList
      :songs="songs"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      empty="榜单是空的"
      show-count
      @select="song => playFrom(songs, song)"
    />
  </section>
</template>
