<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>知识库</title>
  <!-- 不引 layui：这页的样式全在下面写死，它的 reset 只会来捣乱 -->
  <style>
    /* 配色跟笔记页(public/app/note.html)、题库(public/app/tiku.html)同一套 token，几个页面切换时不该像换了个应用 */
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

    /* 列表不铺满整屏：条目排到 860px 就到头，再宽眼睛要在两栏之间来回扫 */
    .wrap {
      max-width: 860px;
      margin: 0 auto;
      padding: 28px 20px 64px;
    }

    .head {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 22px;
    }

    .head h1 {
      margin: 0;
      font-size: 20px;
      font-weight: 600;
      letter-spacing: .3px;
    }

    .count {
      font-size: 13px;
      color: var(--faint);
      /* 等宽数字，条数变化时标题不会跟着挪 */
      font-variant-numeric: tabular-nums;
    }

    /* 「新建」靠右：主操作固定在一个位置，不用每次找 */
    .head .btn {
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

    /* ===== 条目 ===== */
    .list {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 14px 16px;
      color: var(--text);
      text-decoration: none;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--panel);
      transition: background .15s ease, border-color .15s ease, box-shadow .15s ease;
    }

    .item:hover {
      border-color: var(--border-strong);
      background: var(--panel-hover);
      box-shadow: 0 6px 20px rgba(0, 0, 0, .3);
    }

    /* 名字可能很长（varchar(100) 装得下 50 个汉字），撑破一行就把整页顶歪了。
       min-width:0 是让 flex 子项肯收窄，否则 ellipsis 不生效 */
    .item-name {
      min-width: 0;
      font-size: 15px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* 箭头推到行尾，hover 时亮起来往右挪一点，给个「点得动」的信号 */
    .item-arrow {
      flex: none;
      margin-left: auto;
      font-size: 16px;
      line-height: 1;
      color: var(--faint);
      transition: color .15s ease, transform .15s ease;
    }

    .item:hover .item-arrow {
      color: var(--accent);
      transform: translateX(2px);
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
    <div class="head">
      <h1>知识库</h1>
      <span class="count" v-if="loaded">共 {{ list.length }} 篇</span>
      <a class="btn" href="/wiki/edit">＋ 新建</a>
    </div>

    <div class="list">
      <!-- 名字里可能有空格、&、#，不编码这些字符会把 ?namo= 截断成另一个页面 -->
      <a class="item" v-for="item in list" :key="item.id" :href="'/wiki/detail?namo=' + encodeURIComponent(item.name)">
        <span class="item-name">{{ item.name }}</span>
        <span class="item-arrow">›</span>
      </a>
    </div>

    <!-- 拉回来之前不显示：空状态先冒出来再被列表盖掉，会闪一下 -->
    <div class="empty" v-if="loaded && !list.length">还没有内容，点右上角「新建」写第一篇</div>
  </div>
</body>
<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  const app = Vue.createApp({
    data() {
      return {
        list: [],
        loaded: false
      }
    },
    mounted() {
      this.getList()
    },

    methods: {
      getList() {

        let that = this

        $.get('/wiki/list', {}, function(res) {
          console.log(res)

          that.list = res.data
          that.loaded = true
        })
      }
    }

  }).mount('#app')
</script>

</html>
