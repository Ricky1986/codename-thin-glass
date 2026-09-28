<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($namo, ENT_QUOTES, 'UTF-8') ?></title>
  <!-- 不引 layui：样式全在下面，理由同 index 页 -->
  <style>
    :root {
      color-scheme: dark;
      --bg: #0d1017;
      --panel: #12161f;
      --panel-2: #171c27;
      --panel-hover: #1c2230;
      --border: rgba(255, 255, 255, .07);
      --border-strong: rgba(255, 255, 255, .13);
      --text: #e8eaf0;
      --muted: #98a1b3;
      --faint: #646e82;
      --accent: #5b8def;
      --danger: #ff8a80;
      --radius: 10px;
      --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: var(--font);
      font-size: 14px;
      color: var(--text);
      -webkit-font-smoothing: antialiased;
      background:
        radial-gradient(1100px 600px at 90% -15%, rgba(91, 141, 239, .13), transparent 60%),
        radial-gradient(900px 520px at -10% 115%, rgba(123, 108, 246, .10), transparent 55%),
        var(--bg);
    }

    ::selection {
      background: rgba(91, 141, 239, .35);
    }

    /* 正文一行别超过 760px：中文长行读到行尾容易串行 */
    .wrap {
      max-width: 760px;
      margin: 0 auto;
      padding: 24px 20px 64px;
    }

    .bar {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
    }

    .back {
      font-size: 13px;
      color: var(--muted);
      text-decoration: none;
      transition: color .15s ease;
    }

    .back:hover {
      color: var(--text);
    }

    .bar .btn {
      margin-left: auto;
    }

    /* ===== 按钮 ===== */
    .btn {
      display: inline-flex;
      align-items: center;
      height: 34px;
      padding: 0 18px;
      font-family: inherit;
      font-size: 13px;
      color: #fff;
      text-decoration: none;
      border: 1px solid transparent;
      border-radius: 8px;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
      cursor: pointer;
      transition: box-shadow .15s ease, filter .15s ease;
    }

    .btn:hover {
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
      filter: brightness(1.07);
    }

    /* ===== 正文 ===== */
    .doc {
      padding: 30px 34px 36px;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--panel);
    }

    .doc-title {
      margin: 0 0 18px;
      padding-bottom: 16px;
      font-size: 24px;
      font-weight: 600;
      letter-spacing: .3px;
      line-height: 1.4;
      border-bottom: 1px solid var(--border);
      word-break: break-word;
    }

    /*
     * 内容按纯文本渲染（原来走 v-html + nl2br，得靠 JS 把换行换成 <br>），
     * 现在交给 pre-wrap 保留换行和连续空格，顺带把 HTML 当字面量显示 —— 少一个 XSS 口子，
     * 也不用担心内容里写个 < 就被浏览器吃掉半个页面。只用到 <br> 的场景两者看起来一样。
     */
    .doc-body {
      font-size: 15px;
      line-height: 1.9;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .empty {
      padding: 48px 0;
      text-align: center;
      color: var(--faint);
      border: 1px dashed var(--border-strong);
      border-radius: var(--radius);
    }
  </style>
</head>

<body>
  <div id="app" class="wrap">
    <div class="bar">
      <a class="back" href="/app/wiki.html">← 知识库</a>
      <!-- 页面不存在时不给编辑入口：点进去也只会得到一张空白页，再存就是新建一个同名页面 -->
      <a class="btn" v-if="loaded && exists" :href="'/wiki/edit?namo=' + encodeURIComponent(namo)">编辑</a>
    </div>

    <!-- 拉回来之前整块都不画：先摆个空壳子，正文没到就先把「还空着」闪出来一下 -->
    <div class="doc" v-if="loaded && exists">
      <h1 class="doc-title">{{ namo }}</h1>
      <!-- 没内容时不留一条空的 <h1> 底下接空白：正文区自己撑开显得像个 bug -->
      <div class="doc-body" v-if="content">{{ content }}</div>
      <div v-else class="empty">这一页还空着，点右上角「编辑」写上第一篇</div>
    </div>

    <div class="empty" v-else-if="loaded">找不到「{{ namo }}」这个页面</div>
  </div>
</body>
<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  const app = Vue.createApp({
    data() {
      return {
        namo: <?= json_encode($namo, JSON_UNESCAPED_UNICODE) ?>,
        content: '',
        // 后端查不到这个 namo 时 data 给的是 null，这时候整页只有一句「找不到」
        exists: true,
        // 请求回来之前什么都不画，免得先闪一下「找不到」
        loaded: false
      }
    },
    mounted() {
      this.getDetail()
    },

    methods: {
      getDetail() {

        let that = this

        $.get('/wiki/getDetail', {
          namo: this.namo
        }, function(res) {
          console.log(res)

          let data = res.data

          that.loaded = true

          if (!data) {
            that.exists = false
            return
          }

          // 名字以库里的为准：链接里可能是 %20 之类编码过的写法
          that.namo = data.namo
          that.content = data.content
        })
      }
    }

  }).mount('#app')
</script>

</html>
