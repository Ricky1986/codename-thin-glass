<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  user: { type: Object, default: null },
  userId: { type: Number, default: 0 },
  userName: { type: String, default: '' },
  error: { type: String, default: '' },
})

const displayName = computed(() => ((props.user && props.user.display_name) || props.userName || '').trim())

// 标题：「XXX 经常听」；拿不到名字时就只写「经常听」
const pageTitle = computed(() => (displayName.value ? `${displayName.value}经常听` : '经常听'))

watch(pageTitle, (title) => {
  document.title = title
}, { immediate: true })

// 返回主页（资料页上「喜欢」卡片里的「听歌排行」）
const backHref = computed(() => {
  if (props.userName) {
    return `${import.meta.env.BASE_URL}${props.userName}/profile`
  }
  const id = (props.user && props.user.id) || props.userId
  return id ? `${import.meta.env.BASE_URL}${id}/profile` : '#'
})

// 榜单内容先写死，照桌面 audio.jpg 的 8 首。
// 「所有时间」用同一批歌，次数按累积算，比一周大 —— 跟 h5_audio 那份数据的思路一样。
const weekSongs = [
  {
    title: 'attraction (天下足球 top10 背景音乐)',
    badges: ['VIP', '试听', '超清母带'],
    meta: '小泽正澄 - Guitar Monster Vol.1',
    plays: 1,
  },
  {
    title: '等不到的爱-樊凡#1qBye',
    badges: ['沉浸声'],
    meta: 'Tom - 等不到的爱',
    plays: 1,
  },
  {
    title: '给未来的自己 (R&B 女生版)',
    badges: ['超清母带'],
    meta: 'Hattie 海婷 - 海婷 R&B… ｜ 原唱：梁静茹',
    plays: 1,
  },
  {
    title: '外五县瑜伽裤进行曲',
    badges: ['VIP', '超清母带'],
    meta: 'Alyssa Bins - 爱的尽头恶语相向',
    plays: 1,
  },
  {
    title: '欧若拉(元气女声)',
    badges: ['超清母带'],
    meta: 'Hattie 海婷 - 片段一打 ｜ 原唱：张韶涵',
    plays: 1,
  },
  {
    title: '跳楼机',
    badges: ['VIP', '试听', '超清母带'],
    meta: 'LBI利比 - 跳楼机',
    plays: 1,
  },
  {
    title: 'Everytime We Touch (一百个字)…',
    badges: ['超清母带'],
    meta: '褚晨茜/Hattie 海婷 - Everyday We To…',
    plays: 1,
  },
  {
    title: '星河万里 伴奏',
    badges: ['超清母带'],
    meta: 'Rom 邢锐 - 星河万里',
    plays: 1,
  },
]

const allSongs = weekSongs.map((song, index) => ({
  ...song,
  plays: [37, 29, 24, 18, 15, 11, 8, 6][index],
}))

const tab = ref('week')
const songs = computed(() => (tab.value === 'week' ? weekSongs : allSongs))

// 标签配色跟截图一致：VIP 红、试听 橙、其余（超清母带 / 沉浸声）灰
function badgeClass(text) {
  return text === 'VIP' ? 'badge-vip' : text === '试听' ? 'badge-audition' : 'badge-master'
}
</script>

<template>
  <div v-if="error" class="status is-error">{{ error }}</div>

  <template v-else>
    <div class="wrap">
      <!-- 顶栏：左边返回，标题居中 -->
      <header class="topbar">
        <a class="back" :href="backHref" aria-label="返回">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 5 8 12l7 7" />
          </svg>
        </a>
        <h1 class="title">{{ pageTitle }}</h1>
      </header>

      <!-- 近7日 / 所有时间 -->
      <div class="tabs" role="tablist">
        <button class="tab" :class="{ active: tab === 'week' }" type="button" role="tab"
          :aria-selected="tab === 'week'" @click="tab = 'week'">近7日</button>
        <button class="tab" :class="{ active: tab === 'all' }" type="button" role="tab"
          :aria-selected="tab === 'all'" @click="tab = 'all'">所有时间</button>
      </div>

      <!-- 榜单：名次 + 歌名/标签 + 播放次数 -->
      <div class="song-list">
        <article v-for="(song, index) in songs" :key="index" class="song">
          <span class="rank">{{ index + 1 }}</span>
          <div class="song-main">
            <p class="song-title">{{ song.title }}</p>
            <p class="song-sub">
              <span v-for="badge in song.badges" :key="badge" class="badge" :class="badgeClass(badge)">{{ badge }}</span>
              <span class="song-meta">{{ song.meta }}</span>
            </p>
          </div>
          <div class="song-side">
            <span class="plays">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M9 5.5v13l11-6.5-11-6.5Z" />
              </svg>
              {{ song.plays }}次
            </span>
            <button class="more" type="button" aria-label="更多">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <circle cx="12" cy="5" r="1.6" />
                <circle cx="12" cy="12" r="1.6" />
                <circle cx="12" cy="19" r="1.6" />
              </svg>
            </button>
          </div>
        </article>
      </div>
    </div>
  </template>
</template>

<style scoped>
/* 手机上就是一整屏宽，宽屏浏览器里居中兜底 */
.wrap {
  max-width: 640px;
  min-height: 100vh;
  margin: 0 auto;
  background: var(--bg);
}

/* ---------- 顶栏 ---------- */
.topbar {
  position: sticky;
  top: 0;
  z-index: 10;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 56px;
  background: var(--bg);
}

.back {
  position: absolute;
  left: 8px;
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  color: var(--ink);
  text-decoration: none;
}

.back:active {
  opacity: 0.6;
}

.title {
  margin: 0;
  padding: 0 52px;
  font-size: 18px;
  font-weight: 600;
  line-height: 24px;
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ---------- 近7日 / 所有时间 ---------- */
.tabs {
  display: flex;
  justify-content: center;
  gap: 40px;
  padding: 8px 16px 4px;
}

.tab {
  position: relative;
  border: 0;
  background: none;
  padding: 6px 0 10px;
  color: var(--ink-2);
  font: inherit;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
}

.tab.active {
  color: var(--ink);
}

/* 选中项底下那根短红线，跟截图一样 */
.tab.active::after {
  content: "";
  position: absolute;
  left: 50%;
  bottom: 0;
  width: 26px;
  height: 3px;
  border-radius: 999px;
  background: #ec4141;
  transform: translateX(-50%);
}

/* ---------- 榜单 ---------- */
.song-list {
  padding: 4px 16px calc(24px + env(safe-area-inset-bottom));
}

.song {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 0;
}

.rank {
  flex: none;
  width: 24px;
  padding-top: 2px;
  text-align: center;
  color: var(--ink-3);
  font-size: 15px;
  line-height: 22px;
}

.song-main {
  flex: 1;
  min-width: 0;
}

.song-title {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  line-height: 22px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.song-sub {
  display: flex;
  align-items: center;
  gap: 4px;
  margin: 3px 0 0;
  min-width: 0;
  color: var(--ink-3);
  font-size: 12px;
  line-height: 16px;
}

.badge {
  flex: none;
  padding: 0 3px;
  border: 1px solid currentColor;
  border-radius: 2px;
  font-size: 10px;
  line-height: 13px;
}

.badge-vip {
  color: #ec4141;
}

.badge-audition {
  color: #e0a23c;
}

.badge-master {
  color: var(--ink-3);
}

.song-meta {
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.song-side {
  flex: none;
  display: flex;
  align-items: center;
  gap: 4px;
  padding-top: 2px;
  color: var(--ink-3);
  font-size: 12px;
}

.plays {
  display: inline-flex;
  align-items: center;
  gap: 1px;
  white-space: nowrap;
}

.more {
  display: grid;
  place-items: center;
  border: 0;
  background: none;
  padding: 2px;
  color: var(--ink-3);
  cursor: pointer;
}

/* 加载出错时的占位，跟主页一致 */
.status {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  padding: 24px;
  color: var(--ink-2);
  font-size: 14px;
  text-align: center;
}

.status.is-error {
  color: #ff8a80;
}
</style>
