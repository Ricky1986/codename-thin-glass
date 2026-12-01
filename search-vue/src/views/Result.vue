<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import SearchBox from '../components/SearchBox.vue'
import SearchFilters from '../components/SearchFilters.vue'
import Pager from '../components/Pager.vue'
import Footer from '../components/Footer.vue'
import Loading from '../components/Loading.vue'
import { useSearchResult } from '../composables/useSearchResult'
import { highlight } from '../utils/highlight'

const {
  list,
  total,
  pageSize,
  currentPage,
  keyword,
  type,
  pending,
  loading,
  failed,
  load,
  goto,
  changeType,
} = useSearchResult()

// 滚动超过顶栏高度后给顶栏加阴影
const scrolled = ref(false)

// 文档结果里的图片取 OSS 缩略图；pdf 之类没有缩略图，用占位块
function isDocImage(uri) {
  return /\.(jpe?g|png|gif|webp|bmp)(?:[?#]|$)/i.test(uri || '')
}

function ossThumb(uri, w = 360, h = 480) {
  if (!uri) return ''

  const sep = uri.includes('?') ? '&' : '?'
  return `${uri}${sep}x-oss-process=image/resize,m_lfit,w_${w},h_${h}/quality,q_80`
}

// 视频缩略图同样由 OSS 截帧
function ossVideoThumb(uri, w = 480, h = 270) {
  if (!uri) return ''

  const sep = uri.includes('?') ? '&' : '?'
  return `${uri}${sep}x-oss-process=video/snapshot,t_40000,f_jpg,w_${w},h_${h},m_fast`
}

// 音频摘要：从最早出现的关键字往前推 7 个字开始，最多 218 个字
const EXCERPT_LEAD = 7
const EXCERPT_LEN = 218

function excerpt(content, keywords) {
  if (!content) return ''

  const lower = content.toLowerCase()
  let at = -1

  for (const word of keywords) {
    if (!word) continue

    const i = lower.indexOf(word.toLowerCase())
    if (i !== -1 && (at === -1 || i < at)) at = i
  }

  // 没定位到就从头截；Array.from 按字切，别把 emoji 之类的代理对切一半
  const pos = at === -1 ? 0 : Array.from(content.slice(0, at)).length
  const chars = Array.from(content)
  const start = Math.max(0, pos - EXCERPT_LEAD)
  const end = Math.min(start + EXCERPT_LEN, chars.length)

  // 没截到开头 / 结尾就补省略号
  return (start > 0 ? '...' : '') + chars.slice(start, end).join('') + (end < chars.length ? '...' : '')
}

// 缩略图加载失败的 uri。不能用 remove() 直接删 DOM —— 那是 Vue 管理的节点，
// 翻页时再 patch 就会对着已删除的节点 insertBefore 报错。
const failedThumbs = ref({})

function markThumbFailed(uri, src, event) {
  // 旧图的失败回调可能在节点被复用之后才回来，只认当前 src 的那次失败
  if (event.target.getAttribute('src') !== src) return
  if (uri) failedThumbs.value = { ...failedThumbs.value, [uri]: true }
}

// 切换类型后旧类型的失败记录就没用了，清掉，免得影响新结果
watch(type, () => {
  failedThumbs.value = {}
})

// 音频结果不跳链接，交给宿主环境注册的 open_audio(file_id) 打开播放器
function openAudio(fileId) {
  if (typeof window.open_audio === 'function') window.open_audio(fileId)
}

function onScroll() {
  scrolled.value = window.scrollY > 8
}

onMounted(() => {
  load()
  window.addEventListener('scroll', onScroll, { passive: true })
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
})
</script>

<template>
  <!-- 搜索结果页：移动端顶栏只留返回 + 搜索框，筛选条吸顶 -->
  <div class="result">
    <nav class="nav" :class="{ shadow: scrolled }">
      <div class="nav-inner">
        <router-link to="/" class="back" aria-label="返回首页">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path
              d="M15 5l-7 7 7 7"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
        </router-link>

        <SearchBox
          class="nav-search"
          :keyword-backend="keyword.join(' ')"
          :type-backend="type"
          :show-filters="false"
          :auto-focus="false"
        />
      </div>
    </nav>

    <main class="main" v-if="!pending">
      <!-- 翻页或再次搜索时，在旧结果上盖一层转圈 -->
      <Loading v-if="loading" overlay />

      <div v-if="total" class="tip">
        为您找到相关结果 {{ total }} 个
      </div>

      <!-- 类型筛选：吸在顶栏下面，换一项就回到第一页重查 -->
      <SearchFilters
        class="result-filters"
        :model-value="type"
        @update:model-value="changeType"
      />

      <template v-if="total">
        <!-- 文档 / 视频：两列缩略图网格 -->
        <div v-if="type === 'doc' || type === 'video'" class="thumb-grid" :class="type">
          <a
            v-for="(v, k) in list"
            :key="v.id || k"
            class="thumb-card"
            :href="v.uri"
            :title="v.title"
            target="_blank"
          >
            <div class="thumb-frame" :class="type">
              <span
                v-if="type === 'video' || !isDocImage(v.uri) || failedThumbs[v.uri]"
                class="thumb-placeholder"
              >
                {{ type === 'video' ? '视频' : (isDocImage(v.uri) ? '图片' : 'PDF') }}
              </span>

              <img
                v-if="type === 'video' && !failedThumbs[v.uri]"
                :src="ossVideoThumb(v.uri)"
                :alt="v.title"
                loading="lazy"
                @error="markThumbFailed(v.uri, ossVideoThumb(v.uri), $event)"
              />
              <img
                v-else-if="type === 'doc' && isDocImage(v.uri) && !failedThumbs[v.uri]"
                :src="ossThumb(v.uri)"
                :alt="v.title"
                loading="lazy"
                @error="markThumbFailed(v.uri, ossThumb(v.uri), $event)"
              />

              <span v-if="type === 'video'" class="play-badge"></span>
            </div>

            <div class="thumb-title" v-html="highlight(v.title, keyword)"></div>
          </a>
        </div>

        <template v-else>
          <div
            v-for="(v, k) in list"
            :key="k"
            class="res-card"
            role="button"
            tabindex="0"
            @click="openAudio(v.id)"
            @keydown.enter.prevent="openAudio(v.id)"
          >
            <div class="title" v-html="highlight(v.title, keyword)"></div>

            <div class="content" v-html="highlight(excerpt(v.content, keyword), keyword)"></div>
          </div>
        </template>
      </template>

      <template v-else>
        <div class="no-result">
          <template v-if="failed">
            搜索出错了，请稍后重试。
          </template>

          <template v-else>
            没有找到与“<span class="kw">{{ keyword.join(' ') }}</span>”相关的内容。
          </template>
        </div>
      </template>
    </main>

    <!-- 首次进入结果页，还没有任何内容可显示 -->
    <Loading v-else />

    <footer class="foot" v-if="!pending">
      <!-- 分页器 -->
      <Pager
        v-if="total"
        class="pager"
        :total="total"
        :page-size="pageSize"
        :current-page="currentPage"
        @change="goto"
      />
      <!-- /分页器 -->

      <Footer class="copyright" />
    </footer>
  </div>
</template>

<style scoped>
.result {
  flex: 1;
  display: flex;
  flex-direction: column;
}

/* ---------- 顶栏 ---------- */
.nav {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  z-index: 100;
  padding-top: 0;
  padding-top: env(safe-area-inset-top, 0px);
  background: rgba(255, 255, 255, 0.92);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border-bottom: 1px solid transparent;
  transition: border-color 0.25s var(--ease), box-shadow 0.25s var(--ease);
}

/* 滚动后由 onScroll 挂上 shadow */
.nav.shadow {
  border-bottom-color: var(--border);
  box-shadow: var(--shadow-1);
}

.nav-inner {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 8px;
  width: 100%;
  max-width: var(--content-max);
  height: var(--nav-h);
  margin: 0 auto;
  padding: 0 12px 0 6px;
}

/* 返回首页：40px 圆形热区，拇指好点 */
.back {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  color: var(--text-muted);
  border-radius: 50%;
  transition: background 0.15s var(--ease), color 0.15s var(--ease);
}

.back:active {
  color: var(--accent);
  background: var(--accent-soft);
}

.back svg {
  width: 22px;
  height: 22px;
}

.nav-search {
  flex: 1;
  min-width: 0;
}

/* ---------- 结果区 ---------- */
.main {
  flex: 1;
  width: 100%;
  max-width: var(--content-max);
  margin: 0 auto;
  padding: calc(var(--nav-h) + 12px) var(--page-pad) 16px;
  padding-top: calc(var(--nav-h) + env(safe-area-inset-top, 0px) + 12px);
}

.tip {
  padding: 2px 0 10px;
  font-size: 12px;
  color: var(--text-faint);
}

/* 筛选条吸在顶栏下方，滚动结果时随时能换类型 */
.result-filters {
  position: sticky;
  top: var(--nav-h);
  top: calc(var(--nav-h) + env(safe-area-inset-top, 0px));
  z-index: 50;
  margin: 0 calc(var(--page-pad) * -1);
  padding: 8px var(--page-pad) 10px;
  background: var(--bg);
}

.no-result {
  padding: 48px 0;
  font-size: 15px;
  line-height: 1.7;
  color: var(--text-muted);
  text-align: center;
  word-break: break-word;
}

.kw {
  font-weight: 600;
  color: var(--mark);
}

/* ---------- 结果卡片 ---------- */
.res-card {
  display: block;
  padding: 14px 0;
  border-bottom: 1px solid var(--border);
  cursor: pointer;
}

.res-card:active {
  background: var(--bg-soft);
}

.title {
  font-size: 17px;
  font-weight: 500;
  line-height: 1.45;
  color: var(--accent);
  word-break: break-word;
}

.content {
  display: -webkit-box;
  margin-top: 6px;
  overflow: hidden;
  font-size: 14px;
  line-height: 1.7;
  color: var(--text-muted);
  word-break: break-word;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
}

/* ---------- 文档 / 视频缩略图 ---------- */
/* 移动端固定两列，窄屏也保证缩略图够大 */
.thumb-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px 10px;
  padding-top: 4px;
}

.thumb-card {
  display: block;
  min-width: 0;
}

.thumb-frame {
  position: relative;
  aspect-ratio: 3 / 4;
  overflow: hidden;
  background: var(--bg-soft);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  transition: border-color 0.15s var(--ease);
}

.thumb-frame.video {
  aspect-ratio: 16 / 9;
}

.thumb-card:active .thumb-frame {
  border-color: var(--accent-ring);
}

.thumb-frame img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top center;
}

.thumb-frame.video img {
  object-position: center;
}

/* pdf / 截帧失败时的占位块 */
.thumb-placeholder {
  position: absolute;
  inset: 0;
  z-index: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--text-faint);
  background: linear-gradient(160deg, var(--bg-sunken), var(--bg-soft));
}

/* 视频缩略图中间的播放按钮 */
.play-badge {
  position: absolute;
  z-index: 2;
  top: 50%;
  left: 50%;
  width: 42px;
  height: 42px;
  margin: -21px 0 0 -21px;
  background: rgba(0, 0, 0, 0.45);
  border-radius: 50%;
}

.play-badge::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  margin: -8px 0 0 -5px;
  border-style: solid;
  border-width: 8px 0 8px 13px;
  border-color: transparent transparent transparent #fff;
}

.thumb-title {
  display: -webkit-box;
  margin-top: 8px;
  overflow: hidden;
  font-size: 13px;
  line-height: 1.5;
  color: var(--text);
  word-break: break-word;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.thumb-card:active .thumb-title {
  color: var(--accent);
}

/* ---------- 页脚 ---------- */
.foot {
  width: 100%;
  max-width: var(--content-max);
  margin: 0 auto;
  padding: 4px var(--page-pad) 20px;
  padding-bottom: calc(20px + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid var(--border);
}

.pager {
  padding: 14px 0 18px;
}

.copyright {
  margin-top: 4px;
}
</style>
