<script setup>
import { computed, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { RANK } from '../data/music'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

const props = defineProps({
  active: Boolean,
})

const emit = defineEmits(['change-tab'])

const { currentId, playing, durations, playFrom, rankWeek, loadWeekRank } = usePlayer()

const tab = ref('week')
// 近7日来自 vb_file_user_rel（按 last_visit_time 圈定、visit_count 排序）；
// 所有时间还是静态榜单
const songs = computed(() => (tab.value === 'week' ? rankWeek.value : RANK.all || []))
const emptyText = computed(() => (tab.value === 'week' ? '近 7 日还没有播放记录' : '榜单是空的'))

// 每次打开「我最常听」重新拉一次：刚听完的歌才能出现在榜上
watch(
  () => props.active,
  (on) => {
    if (on) loadWeekRank()
  }
)

function selectTab(name) {
  if (name === tab.value) return
  tab.value = name
  if (name === 'week') loadWeekRank()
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
      :empty="emptyText"
      show-count
      @select="song => playFrom(songs, song)"
    />
  </section>
</template>
