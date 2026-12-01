<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AppIcon from './components/AppIcon.vue'
import HomeView from './components/HomeView.vue'
import MineView from './components/MineView.vue'
import RandomView from './components/RandomView.vue'
import RecentView from './components/RecentView.vue'
import LikeView from './components/LikeView.vue'
import RankView from './components/RankView.vue'
import MiniPlayer from './components/MiniPlayer.vue'
import PlayerView from './components/PlayerView.vue'
import QueueSheet from './components/QueueSheet.vue'
import ToastHost from './components/ToastHost.vue'
import { useToast } from './composables/useToast'
import { usePlayer } from './composables/usePlayer'
import { authed, requestTokenFromParent } from './composables/useAuth'
import {
  closePlayer,
  closeQueue,
  playerOpen,
  queueOpen,
  routeName,
  startRouting,
  view,
} from './composables/useRoute'

const { show: toast } = useToast()

// 播放器是全局单例：App 先初始化，子组件之后 usePlayer() 拿到同一份状态
const player = usePlayer({ toast })
const { autoPlayRandom, togglePlay, next, prev } = player

const viewsEl = ref(null)

function scrollViewsTop() {
  if (viewsEl.value) viewsEl.value.scrollTop = 0
}

// 换视图时把滚动条拉回顶部
watch(view, scrollViewsTop)

// 每次路由落到随机FM都自动出声（包括从播放页返回）；底下的视图可能没变，
// 所以看 routeName 而不是 view
watch(routeName, (name) => {
  if (name === 'random') autoPlayRandom()
})

function onKeydown(event) {
  if (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA') return

  if (event.code === 'Space') {
    event.preventDefault()
    togglePlay()
  } else if (event.code === 'ArrowRight') {
    next(false)
  } else if (event.code === 'ArrowLeft') {
    prev()
  } else if (event.code === 'Escape') {
    if (queueOpen.value) closeQueue()
    else if (playerOpen.value) closePlayer()
  }
}

let stopRouting = null

onMounted(() => {
  // 跨源 iframe（开发版）读不到桌面的 localStorage，启动时向父窗口要一份 token；
  // 同源生产版本来就有，则什么都不用做
  if (!authed.value) requestTokenFromParent()

  // 先恢复上次听到哪儿，再按 hash 落到对应视图
  player.init()
  stopRouting = startRouting()

  document.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  if (stopRouting) stopRouting()
  document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <div class="app-shell">
    <div ref="viewsEl" class="views">
      <HomeView :active="view === 'home'" />
      <MineView :active="view === 'mine'" />
      <RandomView :active="view === 'random'" />
      <RecentView :active="view === 'recent'" />
      <LikeView :active="view === 'like'" />
      <RankView :active="view === 'rank'" @change-tab="scrollViewsTop" />
    </div>

    <!-- 入口只在首页露出来，位置压在播放条上面 -->
    <div class="dock" :class="{ show: view === 'home' }">
      <div class="entry-grid">
        <a class="entry" href="#/rank">
          <AppIcon name="order" />
          <span>我最常听</span>
        </a>

        <a class="entry" href="#/like">
          <AppIcon name="heart" />
          <span>我喜欢的</span>
        </a>

        <a class="entry" href="#/random">
          <AppIcon name="shuffle" />
          <span>随机FM</span>
        </a>

        <a class="entry" href="#/recent">
          <AppIcon name="history" />
          <span>最近播放</span>
        </a>
      </div>
    </div>

    <MiniPlayer />

    <PlayerView :open="playerOpen" @close="closePlayer" />

    <div class="mask" :class="{ show: queueOpen }" @click="closeQueue"></div>

    <QueueSheet :open="queueOpen" @close="closeQueue" />

    <ToastHost />
  </div>
</template>
