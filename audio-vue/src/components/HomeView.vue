<script setup>
import { watch } from 'vue'
import SongList from './SongList.vue'
import { usePlayer } from '../composables/usePlayer'

const props = defineProps({
  active: Boolean,
})

const { hot, latest, currentId, playing, durations, playFrom, loadHot, loadLatest } = usePlayer()

// 回到首页时刷新一次：播放次数和最新入库的音频都可能已经变了
watch(
  () => props.active,
  (on) => {
    if (!on) return
    loadHot()
    loadLatest()
  }
)
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd">
      <div class="hd-title">音频</div>
    </header>

    <div class="hd-sub">
      <span>全站热门 <em>{{ hot.length }} 首</em></span>
    </div>

    <SongList
      :songs="hot"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      empty="还没有播放记录"
      show-count
      @select="song => playFrom(hot, song)"
    />

    <div class="hd-sub">
      <span>最新 <em>{{ latest.length }} 首</em></span>
    </div>

    <SongList
      :songs="latest"
      :current-id="currentId"
      :playing="playing"
      :durations="durations"
      empty="还没有音频"
      @select="song => playFrom(latest, song)"
    />
  </section>
</template>
