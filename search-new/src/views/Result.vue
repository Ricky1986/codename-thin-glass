<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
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

// 滚动超过导航高度后给顶栏加阴影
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

function onScroll() {
  scrolled.value = window.scrollY > 110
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
  <!-- 搜索结果页 -->
  <div class="result">
    <nav class="nav" :class="{ shadow: scrolled }">
      <div class="nav-inner">
        <router-link to="/" class="logo">
          泥土搜索
        </router-link>

        <SearchBox
          class="nav-search"
          :keyword-backend="keyword.join(' ')"
          :type-backend="type"
          :show-filters="false"
        />
      </div>
    </nav>

    <main class="main" v-if="!pending">
      <!-- 翻页或再次搜索时，在旧结果上盖一层转圈 -->
      <Loading v-if="loading" overlay />

      <!-- 类型筛选：换一项就回到第一页重查 -->
      <SearchFilters
        class="result-filters"
        :model-value="type"
        @update:model-value="changeType"
      />

      <template v-if="total">
        <div class="tip">
          为您找到相关结果 {{ total }} 个
        </div>

        <!-- 文档：缩略图网格，图片取 OSS 缩略图，pdf 用占位块 -->
        <div v-if="type === 'doc'" class="doc-grid">
          <a
            v-for="(v, k) in list"
            :key="k"
            class="doc-card"
            :href="v.uri"
            :title="v.title"
            target="_blank"
          >
            <div class="doc-thumb">
              <img
                v-if="isDocImage(v.uri)"
                :src="ossThumb(v.uri)"
                :alt="v.title"
                loading="lazy"
              />
              <span v-else class="doc-pdf">PDF</span>
            </div>

            <div class="doc-title" v-html="highlight(v.title, keyword)"></div>
          </a>
        </div>

        <template v-else>
          <div v-for="(v, k) in list" :key="k" class="res-card">
            <div class="title">
              <a
                v-html="highlight(v.title, keyword)"
                :href="v.uri"
                target="_blank"
              ></a>
            </div>

            <div class="content" v-html="highlight(v.content, keyword)"></div>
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
        :btn-num="10"
        show-total
        @change="goto"
      />
      <!-- /分页器 -->

      <Footer class="copyright" />
    </footer>
  </div>
</template>

<style scoped>
.result {
  /* 左侧栏距：窄屏收到 20px，宽屏最多 132px，内容始终靠左锚定 */
  --gutter: clamp(20px, 7vw, 132px);
  /* 内容列宽 + 左侧栏距 + 右侧留白，整页共用一条右边界 */
  --col: calc(var(--container) + var(--gutter) + 20px);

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
  background: rgba(255, 255, 255, 0.88);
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
  gap: 28px;
  max-width: var(--col);
  height: var(--nav-h);
  margin: 0;
  padding: 0 20px 0 var(--gutter);
}

.logo {
  flex-shrink: 0;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: var(--accent);
}

.nav-search {
  flex: 1;
  min-width: 0;
  max-width: 520px;
}

/* ---------- 结果区 ---------- */
.main {
  flex: 1;
  width: 100%;
  max-width: var(--col);
  margin: 0;
  padding: calc(var(--nav-h) + 24px) 20px 48px var(--gutter);
}

.tip {
  margin-bottom: 8px;
  padding-top: 14px;
  font-size: 13px;
  color: var(--text-faint);
  border-top: 1px solid var(--border);
}

.result-filters {
  margin-bottom: 12px;
}

.no-result {
  padding: 56px 0;
  font-size: 16px;
  color: var(--text-muted);
  word-break: break-word;
}

.kw {
  font-weight: 600;
  color: var(--mark);
}

/* ---------- 结果卡片 ---------- */
.res-card {
  padding: 16px;
  margin: 0 -16px;
  border-radius: var(--radius);
  transition: background 0.18s var(--ease);
}

.res-card:hover {
  background: var(--bg-soft);
}

/* ---------- 文档缩略图 ---------- */
.doc-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 18px 14px;
  padding-top: 8px;
}

.doc-card {
  display: block;
  min-width: 0;
}

.doc-thumb {
  aspect-ratio: 3 / 4;
  overflow: hidden;
  background: var(--bg-soft);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  transition: border-color 0.18s var(--ease), box-shadow 0.18s var(--ease);
}

.doc-card:hover .doc-thumb {
  border-color: var(--accent-ring);
  box-shadow: var(--shadow-2);
}

.doc-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top center;
  transition: transform 0.25s var(--ease);
}

.doc-card:hover .doc-thumb img {
  transform: scale(1.03);
}

/* pdf 没有缩略图，放一个占位块 */
.doc-pdf {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  font-size: 20px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--text-faint);
  background: linear-gradient(160deg, var(--bg-sunken), var(--bg-soft));
}

.doc-title {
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

.doc-card:hover .doc-title {
  color: var(--accent);
}

.title a {
  display: inline-block;
  font-size: 19px;
  font-weight: 500;
  line-height: 1.4;
  color: var(--accent);
  word-break: break-word;
}

.title a:hover {
  text-decoration: underline;
}

.content {
  margin-top: 6px;
  font-size: 14px;
  line-height: 1.75;
  color: var(--text-muted);
  word-break: break-word;
}

/* ---------- 页脚 ---------- */
.foot {
  width: 100%;
  max-width: var(--col);
  margin: 0;
  padding: 8px 20px 28px var(--gutter);
  border-top: 1px solid var(--border);
}

.pager {
  padding: 18px 0;
}

.copyright {
  margin-top: 6px;
  justify-content: flex-start;
}

@media (max-width: 600px) {
  .nav-inner {
    gap: 14px;
  }

  .logo {
    font-size: 18px;
    letter-spacing: 0.02em;
  }

  .res-card {
    padding: 14px 12px;
    margin: 0 -12px;
  }

  .title a {
    font-size: 17px;
  }

  .content {
    font-size: 13px;
  }

  .doc-grid {
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 14px 10px;
  }
}
</style>
