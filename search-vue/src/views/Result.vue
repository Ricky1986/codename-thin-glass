<template>
  <!-- 搜索结果页 -->

  <div class="result">

    <nav class="nav">
      <div class="nav-inner">
        <router-link to="/" class="logo">
          泥土搜索
        </router-link>

        <search-box class="nav-search" :keywordBackend="keyword.join(' ')" />
      </div>
    </nav>

    <main class="main" v-if="!pending">

      <!-- 翻页或再次搜索时，在旧结果上盖一层转圈 -->
      <loading v-if="loading" overlay />

      <template v-if="total">

        <div class="tip">
          为您找到相关结果 {{ total }} 个
        </div>

        <div v-for="(v, k) in list" :key="k" class="res-card">
          <div class="title">

            <a v-html="highLight(v.title)" :href="'https://page.claycms.com/' + v.id + '.html'" target="_blank"></a>
          </div>

          <div class="lyric" v-html="highLight(v.lyric)"></div>
        </div>

      </template>

      <template v-else>
        <div class="no-result">
          <template v-if="failed">
            搜索出错了，请稍后重试。
          </template>

          <template v-else>
            没有找到与“<span class="kw">{{ keyword.join(' ') }}</span>”相关的歌曲。
          </template>
        </div>
      </template>

    </main>

    <!-- 首次进入结果页，还没有任何内容可显示 -->
    <loading v-else />

    <footer class="foot" v-if="!pending">
      <!-- 分页器 -->
      <Pager v-if="total" class="pager" :total="total" :pageSize="pageSize" :currentPage="currentPage" :btnNum="10"
        :showTotal="true" callback="goto" />
      <!-- /分页器 -->

      <Footer class="copyright" />
    </footer>

  </div>

</template>

<script>
import SearchBox from '../components/SearchBox'
import Pager from '../components/Pager'
import Footer from '../components/Footer'
import Loading from '../components/Loading'
import $ from 'jquery'
import NProgress from 'nprogress'
import 'nprogress/nprogress.css'

//Nprogress初始化
NProgress.configure({
  easing: 'ease', // 动画方式
  speed: 1, // 递增进度条的速度
  showSpinner: false, // 是否显示加载ico
  trickleSpeed: 2, // 自动递增间隔
  minimum: 0.3, // 初始化时的最小百分比
})

/**
 * 转义正则元字符
 *
 * 关键字来自 URL，可能含 a/b、C++、( 这类字符，不转义会把拼出来的正则弄坏
 *
 * @param {string} str
 */
function escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

export default {
  components: { SearchBox, Pager, Footer, Loading },
  data() {
    return {
      list: [],
      total: 0,
      pageSize: 10,
      currentPage: 1,
      keyword: [],
      pending: true, //首次加载中（页面上还什么都没有）
      loading: false, //翻页/再次搜索中（旧结果还在，盖一层转圈）
      failed: false, //请求失败
    }
  },

  mounted() {
    this.getList()

    /**监听滚动条高度显示导航 */
    $(window).scroll(function () {
      if ($(document).scrollTop() > 110) {
        $('nav').addClass('shadow')
      } else {
        $('nav').removeClass('shadow')
      }
    })
  },

  methods: {
    goto(page) {
      //建立请求对象
      let query = {}
      query.q = this.keyword.join(' ')

      //补充页码
      if (page !== 1) query.page = page

      //跳转
      this.$router.push({
        path: '/s',
        query,
      })
    },

    getList() {
      NProgress.start()

      //显示转圈等待
      this.loading = true
      this.failed = false

      let query = this.$route.query,
        formData = {}

      if (query.q) {
        formData.q = query.q
      }

      if (query.page) {
        formData.page = query.page
      }

      var that = this
      this.api({
        uri: 'song/search',
        data: formData,
        success(res) {
          console.log(res)
          if (res.code === 200) {
            let data = res.data

            that.set_title(data.keyword.join(' ') + ' - 泥土搜索')

            that.keyword = data.keyword
            that.list = data.list
            that.currentPage = data.current_page
            that.total = data.total
            that.pending = false
            that.loading = false

            //回到顶部
            window.scroll(0, 0)

            //停止显示进度条
            NProgress.done()
          } else {
            //后端返回了非200的业务码，同样别让转圈一直转下去
            that.pending = false
            that.loading = false
            that.failed = true
            NProgress.done()
          }
        },
        error() {
          //别让转圈一直转下去
          that.pending = false
          that.loading = false
          that.failed = true
          NProgress.done()
        },
      })
    },

    highLight(str) {
      //关键字为空时原样返回；str 兜底，歌词为 null 时 .replace 会炸
      if (!str) return ''

      let keyword = this.keyword.filter(Boolean)

      if (keyword.length === 0) return str

      //用 new RegExp 构造，别用 eval —— 关键字来自 URL，eval 等于把 URL 当代码执行
      let patt = new RegExp('(' + keyword.map(escapeRegExp).join('|') + ')', 'gi')

      //实操替换并返回（.hl 定义在全局主题里，见 assets/styles/theme.css）
      return str.replace(patt, function ($) {
        return '<span class="hl">' + $ + '</span>'
      })
    },
  },

  watch: {
    $route(to) {
      if (to.name === 'Result') {
        this.getList()
      }
    },
  },
}
</script>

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

/* 滚动后由 jquery 挂上 shadow（见 mounted） */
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

.lyric {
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

  .lyric {
    font-size: 13px;
  }
}
</style>