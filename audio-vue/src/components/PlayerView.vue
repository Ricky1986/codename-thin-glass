<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import { usePlayer } from '../composables/usePlayer'
import { openQueue } from '../composables/useRoute'
import { fmtTime } from '../utils/format'
import { parseLrc } from '../utils/lyric'

const props = defineProps({
  open: Boolean,
})

const emit = defineEmits(['close'])

const {
  currentSong,
  playing,
  currentTime,
  duration,
  isLiked,
  currentCover,
  modeInfo,
  mode,
  togglePlay,
  next,
  prev,
  cycleMode,
  toggleLike,
  seek,
} = usePlayer()

// 点唱片 / 歌词区域，在封面和歌词之间切
const showLyric = ref(false)

// 进度条拖拽：拖的时候只改显示，松手才真的跳
const dragging = ref(false)
const dragRatio = ref(0)
const progressEl = ref(null)
const lyricEl = ref(null)

const discLabel = computed(() => (currentSong.value ? currentSong.value.title : '').trim().charAt(0))

// 库里的 lyric 两种都有：带时间轴的才逐行滚动，纯文本整篇排下来
const lyric = computed(() => {
  const raw = currentSong.value && currentSong.value.lyric
    ? currentSong.value.lyric.replace(/\r\n?/g, '\n').trim()
    : ''
  if (!raw) return { type: 'empty', lines: [] }

  const timed = parseLrc(raw)
  // 零星几行带时间轴的不算，得够多才按 LRC 走
  if (timed.length >= 5) return { type: 'timed', lines: timed }
  return { type: 'plain', lines: raw.split('\n') }
})

const activeLyric = computed(() => {
  if (lyric.value.type !== 'timed') return -1

  const t = currentTime.value + 0.2
  let idx = -1
  for (let i = 0; i < lyric.value.lines.length; i++) {
    if (lyric.value.lines[i].time <= t) idx = i
    else break
  }
  return idx
})

// 当前行滚到歌词区正中间
watch(
  () => [props.open, showLyric.value, currentSong.value && currentSong.value.id, activeLyric.value],
  async () => {
    if (!props.open || !showLyric.value) return
    const idx = activeLyric.value
    if (idx < 0) return

    await nextTick()
    const container = lyricEl.value
    if (!container) return

    const line = container.querySelectorAll('.lyric-line')[idx]
    if (!line) return

    container.scrollTo({
      top: line.offsetTop - container.clientHeight / 2 + line.offsetHeight / 2,
      behavior: 'smooth',
    })
  },
)

// 收起播放页时把歌词模式一起关掉，下次打开还是唱片
watch(() => props.open, (open) => {
  if (!open) showLyric.value = false
})

const shownRatio = computed(() => {
  if (dragging.value) return dragRatio.value
  return duration.value ? Math.min(1, currentTime.value / duration.value) : 0
})

const shownCurrent = computed(() => (
  dragging.value ? dragRatio.value * duration.value : currentTime.value
))

const currentText = computed(() => fmtTime(shownCurrent.value))
const durationText = computed(() => (duration.value ? fmtTime(duration.value) : '--:--'))

function ratioOf(event) {
  const rect = progressEl.value.getBoundingClientRect()
  return Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width))
}

function onPointerDown(event) {
  if (!duration.value) return
  dragging.value = true
  dragRatio.value = ratioOf(event)
  progressEl.value.setPointerCapture(event.pointerId)
}

function onPointerMove(event) {
  if (!dragging.value) return
  dragRatio.value = ratioOf(event)
}

function onPointerUp(event) {
  if (!dragging.value) return
  const ratio = ratioOf(event)
  dragging.value = false
  if (duration.value) seek(ratio * duration.value)
}

function onPointerCancel() {
  dragging.value = false
}

function toggleLyric() {
  if (!currentSong.value) return
  showLyric.value = !showLyric.value
}
</script>

<template>
  <div class="player" :class="{ show: open, playing, 'show-lyric': showLyric }">
    <div class="player-bg" :style="{ '--cover': currentCover }"></div>

    <div class="player-hd">
      <button class="icon-btn" type="button" @click="emit('close')">
        <AppIcon name="down" />
      </button>
      <div class="player-hd-t">
        <div class="player-title">{{ currentSong && currentSong.title }}</div>
        <div class="player-artist">{{ currentSong && currentSong.artist }}</div>
      </div>
      <button
        class="icon-btn player-heart"
        :class="{ liked: isLiked }"
        type="button"
        @click="toggleLike"
      >
        <AppIcon name="heart" />
      </button>
    </div>

    <div class="player-stage" @click="toggleLyric">
      <div class="disc">
        <div class="disc-art" :style="{ '--cover': currentCover }">
          <span class="disc-label">{{ discLabel }}</span>
        </div>
      </div>

      <div ref="lyricEl" class="lyric">
        <div v-if="lyric.type === 'empty'" class="lyric-empty">暂无歌词</div>

        <div v-else-if="lyric.type === 'timed'" class="lyric-in">
          <div
            v-for="(line, i) in lyric.lines"
            :key="i"
            class="lyric-line"
            :class="{ active: i === activeLyric }"
          >
            {{ line.text || ' ' }}
          </div>
        </div>

        <div v-else class="lyric-plain">
          <div v-for="(line, i) in lyric.lines" :key="i">
            {{ line.trim() || ' ' }}
          </div>
        </div>
      </div>
    </div>

    <div class="player-ft">
      <div
        ref="progressEl"
        class="progress"
        :class="{ dragging }"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerUp"
        @pointercancel="onPointerCancel"
      >
        <div class="progress-track">
          <i class="progress-fill" :style="{ width: `${shownRatio * 100}%` }">
            <b class="progress-dot"></b>
          </i>
        </div>
      </div>

      <div class="times">
        <span>{{ currentText }}</span>
        <span>{{ durationText }}</span>
      </div>

      <div class="controls">
        <button
          class="icon-btn btn-mode"
          :class="{ single: mode === 'single', shuffle: mode === 'shuffle' }"
          type="button"
          title="播放模式"
          @click="cycleMode"
        >
          <AppIcon :name="modeInfo.icon" />
          <em class="badge">1</em>
        </button>
        <button class="icon-btn" type="button" @click="prev">
          <AppIcon name="prev" />
        </button>
        <button class="icon-btn btn-main" type="button" @click="togglePlay">
          <AppIcon :name="playing ? 'pause' : 'play'" />
        </button>
        <button class="icon-btn" type="button" @click="next(false)">
          <AppIcon name="next" />
        </button>
        <button class="icon-btn" type="button" @click="openQueue">
          <AppIcon name="queue" />
        </button>
      </div>
    </div>
  </div>
</template>
