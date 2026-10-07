<template>
  <div class="home">

    <main class="home-main">
      <h1 class="logo">泥土搜索</h1>
      <p class="slogan">赞美诗搜索引擎</p>

      <search-box class="home-search" />

      <!-- 热门搜索词，点一下直接搜 -->
      <ul class="hot-list">
        <li v-for="(word, k) in hot_words" :key="k">
          <router-link class="hot-item" :to="{ path: '/s', query: { q: word } }">
            {{ word }}
          </router-link>
        </li>
      </ul>
    </main>

    <footer class="home-footer">
      <Footer />
    </footer>

  </div>
</template>

<script>
import SearchBox from '../components/SearchBox'
import Footer from '../components/Footer'

export default {
  components: { SearchBox, Footer },

  data() {
    return {
      //热门搜索词
      hot_words: [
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
      ],
    }
  },

  mounted() {
    this.set_title('泥土搜索')
  },
}
</script>

<style scoped>
/* 整屏铺满，页脚压到底部 */
.home {
  flex: 1;
  display: flex;
  flex-direction: column;
}

/* 搜索台居中，底部多留一截，让搜索框落在偏上的视觉重心 */
.home-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px 16vh;
}

.logo {
  margin: 0;
  font-size: 46px;
  font-weight: 700;
  line-height: 1.2;
  letter-spacing: 0.08em;
  color: var(--accent);
}

.slogan {
  margin: 12px 0 0;
  font-size: 14px;
  letter-spacing: 0.04em;
  color: var(--text-faint);
}

/* 搜索框 */
.home-search {
  width: 100%;
  max-width: 584px;
  margin-top: 34px;
}

/* ---------- 热门搜索词 ---------- */
.hot-list {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px 20px;
  width: 100%;
  max-width: 584px;
  margin-top: 24px;
}

/* 文字链：平时灰字，悬停转强调色并加下划线 */
.hot-item {
  font-size: 13px;
  line-height: 20px;
  color: var(--text-muted);
  transition: color 0.18s var(--ease);
}

.hot-item:hover {
  color: var(--accent);
  text-decoration: underline;
}

.home-footer {
  padding: 0 20px 26px;
}

@media (max-width: 600px) {
  .home-main {
    padding: 32px 20px 10vh;
  }

  .logo {
    font-size: 34px;
  }

  .home-search {
    margin-top: 26px;
  }

  .hot-list {
    gap: 8px 16px;
    margin-top: 20px;
  }

  .hot-item {
    font-size: 12px;
  }
}
</style>
