<script setup>
import { onMounted, ref } from 'vue'
import SearchBox from '../components/SearchBox.vue'
import Footer from '../components/Footer.vue'
import config from '../config'

// 当前筛选类型，跟着搜索框里的筛选条走；热门词链接带上它
const type = ref('audio')

// 热门搜索词，点一下直接搜
const hotWords = [
  '你的爱不离不弃',
  '如鹰展翅上腾',
  '一粒麦子',
  '恩典的记号',
  '只愿得着你',
  '活出爱',
  '抬起我的头',
  '陪我走过春夏秋冬',
  '十字架的传达者',
  '亲眼看见你',
  '我愿为你去',
]

onMounted(() => {
  document.title = config.siteName
})
</script>

<template>
  <!-- 首页：移动端从上往下排，品牌 → 搜索 → 热门词 -->
  <div class="home">
    <main class="home-main">
      <header class="brand">
        <h1 class="logo">泥土搜索</h1>
        <p class="slogan">赞美诗搜索引擎</p>
      </header>

      <SearchBox class="home-search" @update:type="type = $event" />

      <section class="hot">
        <h2 class="hot-title">热门搜索</h2>
        <ul class="hot-list">
          <li v-for="(word, k) in hotWords" :key="k">
            <router-link class="hot-item" :to="{ path: '/s', query: { q: word, type } }">
              {{ word }}
            </router-link>
          </li>
        </ul>
      </section>
    </main>

    <footer class="home-footer">
      <Footer />
    </footer>
  </div>
</template>

<style scoped>
.home {
  flex: 1;
  display: flex;
  flex-direction: column;
}

/* 内容列：移动端铺满，宽屏也保持手机宽度居中 */
.home-main {
  flex: 1;
  width: 100%;
  max-width: var(--content-max);
  margin: 0 auto;
  padding: 52px var(--page-pad) 32px;
  padding-top: calc(env(safe-area-inset-top, 0px) + 52px);
}

.brand {
  text-align: center;
}

.logo {
  margin: 0;
  font-size: 34px;
  font-weight: 700;
  line-height: 1.2;
  letter-spacing: 0.08em;
  color: var(--accent);
}

.slogan {
  margin: 10px 0 0;
  font-size: 13px;
  letter-spacing: 0.06em;
  color: var(--text-faint);
}

.home-search {
  margin-top: 28px;
}

/* ---------- 热门搜索词 ---------- */
.hot {
  margin-top: 40px;
}

.hot-title {
  margin: 0 0 14px;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.04em;
  color: var(--text-muted);
}

/* 胶囊标签，比一行行文字链更好点 */
.hot-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.hot-item {
  display: inline-block;
  padding: 8px 14px;
  font-size: 13px;
  line-height: 20px;
  color: var(--text-muted);
  background: var(--bg-soft);
  border-radius: var(--radius-pill);
  transition: color 0.15s var(--ease), background 0.15s var(--ease);
}

.hot-item:active {
  color: var(--accent);
  background: var(--accent-soft);
}

.home-footer {
  padding: 0 var(--page-pad) 18px;
  padding-bottom: calc(18px + env(safe-area-inset-bottom, 0px));
}
</style>
