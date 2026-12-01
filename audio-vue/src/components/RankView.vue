<script setup>
import { computed, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import SongList from './SongList.vue'
import { usePlayer } from '../composables/usePlayer'
import { closeSub } from '../composables/useRoute'

const props = defineProps({
  active: Boolean,
})

const emit = defineEmits(['change-tab'])

const { currentId, playing, durations, playFrom, rankWeek, rankAll, loadWeekRank, loadAllRank } = usePlayer()

const tab = ref('week')
// 两个榜都来自服务端：近7日按 vb_file_visit_log 近 7 天的记录数，
// 所有时间按 vb_file_user_rel.visit_count 的累计次数
const songs = computed(() => (tab.value === 'week' ? rankWeek.value : rankAll.value))
const emptyText = computed(() => (tab.value === 'week' ? '近 7 日还没有播放记录' : '还没有播放记录'))

// 每次打开「我最常听」重新拉一次当前 tab：刚听完的歌才能出现在榜上
watch(
  () => props.active,
  (on) => {
    if (!on) return
    if (tab.value === 'week') loadWeekRank()
    else loadAllRank()
  }
)

function selectTab(name) {
  if (name === tab.value) return
  tab.value = name
  if (name === 'week') loadWeekRank()
  else loadAllRank()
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
