<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>文件管理</title>
  <link href="//cdn.staticfile.net/layui/2.11.0/css/layui.css" rel="stylesheet">
  <style> 
    /* 配色与 public/app/note.html 同一套变量，两个页面看起来才像同一个系统 */
    :root {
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
      --radius: 10px;
      --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
      --mono: ui-monospace, "SF Mono", "Cascadia Code", Consolas, "Menlo", "Courier New", monospace;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      margin: 0;
      height: 100%;
    }

    body {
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

    .pad {
      display: flex;
      height: 100vh;
      padding: 14px;
    }

    /* 整页就一块面板：标题栏 + 可滚动的表格 + 底部分页 */
    .panel {
      flex: 1;
      min-width: 0;
      min-height: 0;
      display: flex;
      flex-direction: column;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
    }

    .head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 14px 18px;
    }

    .title {
      margin: 0;
      font-size: 16px;
      font-weight: 600;
      letter-spacing: .3px;
      color: var(--text);
    }

    /* ---- 表格 ---- */

    /* 加载图标的定位参照：只罩住表格区，标题栏和分页条保持可见 */
    .table-area {
      position: relative;
      flex: 1;
      min-height: 0;
      display: flex;
      flex-direction: column;
    }

    /* 表头 sticky、行数多时只滚这一块，分页条始终留在底部 */
    .table-wrap {
      flex: 1;
      min-height: 0;
      overflow: auto;
      border-top: 1px solid var(--border);
    }

    /* ---- 加载中 ---- */

    /* 延迟 180ms 才淡入：接口在本机/局域网往往 100ms 内就回来，
       不延迟的话图标一闪而过，比不显示还晃眼。
       用 v-if 而不是 v-show，元素每次重新插入动画才会重新计时 */
    .loading {
      position: absolute;
      inset: 0;
      z-index: 2;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 12px;
      color: var(--muted);
      background: rgba(13, 16, 23, .55);
      animation: fade-in .2s ease .18s both;
    }

    @keyframes fade-in {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }

    .spinner {
      width: 26px;
      height: 26px;
      border: 2px solid rgba(255, 255, 255, .12);
      border-top-color: var(--accent);
      border-radius: 50%;
      animation: spin .7s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    .loading-text {
      font-size: 12px;
      letter-spacing: .5px;
    }

    /* 转圈是进度指示，不能整个关掉，放慢即可 */
    @media (prefers-reduced-motion: reduce) {
      .loading {
        animation: none;
      }

      .spinner {
        animation-duration: 1.6s;
      }
    }

    .table-wrap::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    .table-wrap::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .14);
      border-radius: 8px;
    }

    .table-wrap::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, .24);
    }

    .table-wrap::-webkit-scrollbar-track {
      background: transparent;
    }

    .tbl {
      width: 100%;
      /* 窄屏（桌面端把窗口拖小）下横向滚动，不把列挤成一团 */
      min-width: 680px;
      table-layout: fixed;
      border-collapse: separate;
      border-spacing: 0;
    }

    .tbl thead th {
      position: sticky;
      top: 0;
      z-index: 1;
      padding: 12px 14px;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      text-align: left;
      white-space: nowrap;
      color: var(--muted);
      background: var(--panel);
      border-bottom: 1px solid var(--border);
    }

    .tbl tbody td {
      padding: 11px 14px;
      font-size: 13px;
      color: var(--text);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      border-bottom: 1px solid var(--border);
    }

    .tbl tbody tr {
      transition: background .15s ease;
    }

    .tbl tbody tr:hover {
      background: var(--panel-hover);
    }

    .tbl tbody tr:last-child td {
      border-bottom: 0;
    }

    /* 列宽：文件名那列吃掉剩余宽度，其余定宽，数字列右对齐 */
    .tbl th:nth-child(1),
    .tbl td:nth-child(1) {
      width: 96px;
      text-align: right;
    }

    .tbl th:nth-child(3),
    .tbl td:nth-child(3) {
      width: 88px;
    }

    .tbl th:nth-child(4),
    .tbl td:nth-child(4) {
      width: 104px;
      text-align: right;
    }

    .tbl th:nth-child(5),
    .tbl td:nth-child(5) {
      width: 168px;
      text-align: right;
    }

    .tbl td:nth-child(1) {
      font-family: var(--mono);
      font-size: 12px;
      color: var(--faint);
    }

    .tbl td:nth-child(4),
    .tbl td:nth-child(5) {
      font-family: var(--mono);
      font-size: 12px;
      font-variant-numeric: tabular-nums;
      color: var(--muted);
    }

    .filename {
      color: var(--text);
      text-decoration: none;
      transition: color .15s ease;
    }

    .filename:hover {
      color: #93b3ff;
      text-decoration: underline;
      text-underline-offset: 3px;
    }

    /* 类型胶囊，与笔记页“置顶”标签同一款式，只换成主色 */
    .badge {
      display: inline-block;
      padding: 0 8px;
      font-size: 11px;
      line-height: 18px;
      color: #93b3ff;
      background: rgba(91, 141, 239, .12);
      border: 1px solid rgba(91, 141, 239, .3);
      border-radius: 999px;
    }

    /* ---- 分页 ---- */

    #pager {
      flex-shrink: 0;
      /* 等到首次加载完成 ul 才出现，定高免得表格区跟着跳一下 */
      min-height: 58px;
      padding: 12px 14px;
      border-top: 1px solid var(--border);
    }

    #pager ul {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
      margin: 0;
      padding: 0;
      list-style: none;
    }

    #pager li {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 34px;
      height: 34px;
      padding: 0 10px;
      font-size: 13px;
      font-variant-numeric: tabular-nums;
      color: var(--muted);
      background: var(--panel-2);
      border: 1px solid var(--border);
      border-radius: 8px;
      transition: background .15s ease, border-color .15s ease, color .15s ease;
    }

    /* 总条数靠左，页码按钮靠右 */
    #pager .count {
      margin-right: auto;
      padding: 0;
      font-size: 12px;
      color: var(--faint);
      background: none;
      border: 0;
    }

    #pager .pc,
    #pager .n:not(.hide) {
      cursor: pointer;
    }

    #pager li.pc:hover,
    #pager li.n:hover {
      color: var(--text);
      background: var(--panel-hover);
      border-color: var(--border-strong);
    }

    /* 当前页：渐变填充，与笔记页“保存”按钮同款 */
    #pager .current_page {
      color: #fff;
      font-weight: 600;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
      border-color: transparent;
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
    }

    #pager .etc {
      min-width: 0;
      padding: 0 4px;
      color: var(--faint);
      background: none;
      border-color: transparent;
    }

    /* 原样式把“上一页”涂成白底白字来藏，深色下会露出来，改成直接隐藏但保留占位 */
    #pager .hide {
      visibility: hidden;
    }
  </style>
</head>

<body>
  <div id="app" class="pad">
    <section class="panel">
      <header class="head">
        <h1 class="title">文件管理</h1>
      </header>

      <div class="table-area">
        <div class="table-wrap">
          <table class="tbl">
            <thead>
              <tr>
                <th>ID</th>
                <th>文件名</th>
                <th>类型</th>
                <th>大小</th>
                <th>上传时间</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item,k) in list" :key="k">
                <td>{{ item.id }} </td>
                <td>
                  <a :href="item.uri" target="_blank" class="filename">
                    {{ item.filename }}
                  </a>
                </td>
                <td><span class="badge">图片</span></td>
                <td>{{ betterLength(item.length) }} </td>
                <td>{{ date('Y-m-d H:i:s',item.create_at) }} </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="loading" class="loading">
          <span class="spinner"></span>
          <span class="loading-text">加载中</span>
        </div>
      </div>

      <footer id="pager">
        <!-- 首次加载完成前先不显示：否则会拿 data 里的默认 total 先渲染一版假页码 -->
        <ul v-show="loaded" onselectstart="return false">
          <!-- 总条数 -->
          <li v-show="show_total" class="count">共{{total}}条记录</li>

          <!-- 按钮: 上一页 -->
          <li @click="if(current_page>1) set_page('prev')" class="n" :class="{'hide' : current_page == 1}">&lt; 上一页</li>

          <!-- 按钮:第1页 -->
          <li @click="set_page(1)" :class="1 == current_page ? 'current_page' : 'pc'">1</li>

          <!-- 省略号 -->
          <!-- mark -->
          <li v-show="pager_middle.length && (pager_middle[0] != 2)" class="etc">...</li>

          <!-- 按钮: 中间页 -->
          <li @click="set_page(v)" v-for="(v,k) in pager_middle" :class="v == current_page ? 'current_page' : 'pc'">{{v}}
          </li>

          <!-- 省略号 -->
          <li v-show="pager_middle.length && (pager_middle[pager_middle.length - 1] != max_page - 1)" class="etc">...</li>

          <!-- 按钮: 最后1页 -->
          <li @click="set_page(max_page)" v-show="max_page != 1"
            :class="max_page == current_page ? 'current_page' : 'pc'">
            {{max_page}}</li>

          <!-- 按钮: 下一页 -->
          <li @click="set_page('next')" v-show="current_page < max_page" class="n">下一页 &gt;</li>
        </ul>
      </footer>
    </section>
  </div>
</body>
<script src="//cdn.staticfile.net/layui/2.11.0/layui.js"></script>
<script src="//static.class4ever.com/vuejs/v2.7.10/vue.min.js"></script>
<script>
  const $ = layui.$
  const app = new Vue({
    el: '#app',
    data: {
      list: [],
      //总条数
      total: 65536,
      //每页条数
      per_page: 10,
      //当前页
      current_page: 1,
      //数字按钮最多个数, 通常不可小于4
      btn_num: 10,
      //是否显示总条数
      show_total: true,
      //请求进行中(含翻页), 控制加载图标
      loading: true,
      //首次加载是否已完成, 控制分页条何时出现
      loaded: false,
    },
    mounted() {
      this.getList()
    },
    computed: {
      //计算总共有多少页
      max_page: function () {
        return parseInt((this.total - 1) / this.per_page + 1);
      },

      /**中间有哪些数字 */
      pager_middle: function () {
        //初始化数组
        var arr = []

        //中间按钮个数
        var btn_mid = this.btn_num - 2

        //得到一些参数
        if (btn_mid % 2) {
          var half = Math.floor(btn_mid / 2)
          var left = half
        } else {
          var half = btn_mid / 2
          var left = half - 1
        }

        //初步生成数组
        for (let i = this.current_page - left; i < this.current_page + half + 1; i++)
          if (i > 1 && i < this.max_page)
            arr.push(i)

        //补齐
        if (arr.length < btn_mid) {
          //补齐右边
          if (arr[0] === 2) {
            //记录数组长度
            var length = arr.length
            for (var i = 2 + length; i < 2 + btn_mid; i++)
              if (i < this.max_page)
                arr.push(i)
          }

          //补齐左边
          else {
            //记录第1个小孩
            let firstChild = arr[0]
            //记录需要补充几个
            var need = btn_mid - arr.length + 1
            for (var i = firstChild - 1; i > firstChild - need; i--)
              if (i > 1)
                arr.unshift(i)
          }
        }

        return arr
      }
    },
    methods: {

      /**页面跳转 */
      set_page(param) {
        //将要去的页码
        var page
        switch (param) {
          case 'prev':
            page = this.current_page - 1
            break
          case 'next':
            page = this.current_page + 1
            break
          default:
            page = param
        }

        if (this.getList(page))
          this.current_page = page
      },

      getList(page) {
        let that = this

        // 翻页也要转圈，所以放在请求之前而不是 mounted 里
        this.loading = true

        $.get('/file/list', { page }, function (res) {
          console.log(res)
          if (res.code === 200) {
            console.log('succ')


            let data = res.data
            that.list = data.list
            that.per_page = data.per_page
            that.current_page = data.current_page
            that.total = data.total
            that.loaded = true
          }
        }).always(function () {
          // 用 always 不用 success：接口 401 或挂掉时也要收掉图标，
          // 否则 spinner 会一直转下去
          that.loading = false
        })

      },

      betterLength(length, fixed = 2) {
        const units = ['B', 'KB', 'MB', 'GB', 'TB', 'EB'];
        let index = 0;

        while (length >= 1024 && index < units.length - 1) {
          length /= 1024;
          index++;
        }

        length = length.toFixed(fixed); // 保留 n 位小数
        const unitName = units[index];

        return `${length} ${unitName}`;
      },
      date(format, unixtime) {
        let t = new Date(unixtime * 1000)
        let Y = t.getFullYear()
        let m = (t.getMonth() + 1) < 10 ? ('0' + (t.getMonth() + 1)) : (t.getMonth() + 1)
        let d = t.getDate() < 10 ? ('0' + t.getDate()) : t.getDate()
        let H = t.getHours() < 10 ? '0' + t.getHours() : t.getHours()
        let i = t.getMinutes() < 10 ? '0' + t.getMinutes() : t.getMinutes()
        let s = t.getSeconds() < 10 ? '0' + t.getSeconds() : t.getSeconds()

        return format.replace(/Y/g, Y).replace(/m/g, m).replace(/d/g, d).replace(/H/g, H).replace(/i/g, i).replace(/s/g, s)
      }


    }
  })
</script>

</html>
