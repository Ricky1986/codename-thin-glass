<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>编辑 - 知识库</title>
  <!-- 不引 layui：样式和提示都自己写。原来的提示走 layer.msg，CDN 上那个 v2.6.4 里
       它是坏的（不报错也不弹），保存失败时页面上一点动静都没有，只能干看着 -->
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

    html,
    body {
      height: 100%;
    }

    body {
      margin: 0;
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

    ::-webkit-scrollbar {
      width: 8px;
    }

    ::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .14);
      border-radius: 8px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, .24);
    }

    ::-webkit-scrollbar-track {
      background: transparent;
    }

    /* 整屏两行：顶栏 + 正文框。正文框吃掉剩下的高度，写长文时不用在小框里滚 */
    .wrap {
      display: flex;
      flex-direction: column;
      gap: 14px;
      height: 100%;
      max-width: 1000px;
      margin: 0 auto;
      padding: 20px;
    }

    .bar {
      display: flex;
      align-items: center;
      gap: 12px;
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

    .bar-title {
      font-size: 14px;
      font-weight: 600;
    }

    /* 按钮整组推到右边。用个容器兜着而不是给每个按钮写 margin-left:auto ——
       那样两边的 auto 会平分空隙，删除和保存中间裂开一道 */
    .bar-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-left: auto;
    }

    /* ===== 按钮 ===== */
    .btn {
      height: 34px;
      padding: 0 18px;
      font-family: inherit;
      font-size: 13px;
      color: #fff;
      border: 1px solid transparent;
      border-radius: 8px;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
      cursor: pointer;
      transition: box-shadow .15s ease, filter .15s ease, background .15s ease, color .15s ease, border-color .15s ease;
    }

    .btn:hover {
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
      filter: brightness(1.07);
    }

    /* 删除走描边，hover 才染红：常驻的红色按钮在编辑页太抢眼，跟保存抢注意力 */
    .btn-danger {
      color: var(--muted);
      background: transparent;
      border-color: var(--border-strong);
    }

    .btn-danger:hover {
      color: var(--danger);
      background: rgba(255, 138, 128, .12);
      border-color: rgba(255, 138, 128, .45);
      box-shadow: none;
      filter: none;
    }

    /* ===== 表单 ===== */
    .field {
      display: flex;
      flex-direction: column;
      gap: 7px;
    }

    /* 内容那一格撑满剩下的高度。min-height:0 是必须的：flex 子项默认不肯缩到内容以下，
       不写的话写了长文 textarea 会把整页顶长，顶栏跟着滚上去 */
    .field-grow {
      flex: 1;
      min-height: 0;
    }

    .field-label {
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      color: var(--faint);
    }

    .input,
    .textarea {
      width: 100%;
      padding: 10px 12px;
      font-family: inherit;
      font-size: 14px;
      color: var(--text);
      border: 1px solid var(--border-strong);
      border-radius: 8px;
      background: var(--panel-2);
      transition: border-color .15s ease, background .15s ease;
    }

    .input::placeholder,
    .textarea::placeholder {
      color: var(--faint);
    }

    .input:focus,
    .textarea:focus {
      outline: none;
      border-color: rgba(91, 141, 239, .55);
      background: var(--panel-hover);
    }

    /* 标题占一行就够，别跟着正文一起长高 */
    .input {
      height: 38px;
      padding: 0 12px;
    }

    .textarea {
      flex: 1;
      min-height: 0;
      /* 框已经撑满整屏了，再让拖拽改大小只会把布局弄乱 */
      resize: none;
      line-height: 1.8;
    }

    /* ===== 轻提示（原来用 layer.msg） ===== */
    .toast {
      position: fixed;
      left: 50%;
      bottom: 40px;
      z-index: 1100;
      transform: translateX(-50%);
      padding: 9px 16px;
      font-size: 13px;
      color: var(--text);
      border: 1px solid var(--border-strong);
      border-radius: 8px;
      background: var(--panel-hover);
      box-shadow: 0 8px 24px rgba(0, 0, 0, .45);
      pointer-events: none;
    }

    /* 提示条本身没设 display，[hidden] 的 display:none 就能正常生效，不用额外顶回来 */
  </style>
</head>

<body>
  <div id="app" class="wrap">
    <div class="bar">
      <a class="back" href="/app/wiki.html">← 知识库</a>
      <span class="bar-title">{{ isNew ? '新建页面' : '编辑页面' }}</span>

      <!-- 新建时不给删除：这时候后端还没有这个 namo，点了只会报「不存在项目」 -->
      <div class="bar-actions">
        <button v-if="!isNew" @click="xdelete" class="btn btn-danger">删除</button>
        <button @click="save" class="btn">保存</button>
      </div>
    </div>

    <label class="field">
      <span class="field-label">标题</span>
      <input class="input" v-model="namo" placeholder="页面名称">
    </label>

    <label class="field field-grow">
      <span class="field-label">内容</span>
      <textarea class="textarea" v-model="content" placeholder="想到什么写什么，换行会原样保留"></textarea>
    </label>
  </div>

  <div id="toast" class="toast" hidden></div>
</body>
<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  // 提示：同一时刻只留一条，后一条把前一条的计时器顶掉
  let toastTimer = 0

  function toast(msg) {
    let el = document.getElementById('toast')

    el.textContent = msg
    el.hidden = false

    clearTimeout(toastTimer)

    toastTimer = setTimeout(function() {
      el.hidden = true
    }, 2000)
  }

  const app = Vue.createApp({
    data() {
      // 不带 namo 打开编辑页时后端给的是 _new 这个占位符。它不是页面名，直接摆在标题框里
      // 会让人以为要把页面叫 _new，所以清空（框里留着 placeholder），只拿它判断是不是新建
      const raw = <?= json_encode($namo, JSON_UNESCAPED_UNICODE) ?>

      return {
        namo: raw === '_new' ? '' : raw,
        isNew: raw === '_new',
        content: ''
      }
    },

    mounted() {
      // 新建的页面库里没有，去查会拿回 data=null（后端那边是 $data 取不到下标），白跑一趟
      if (!this.isNew) {
        this.getDetail()
      }
    },

    methods: {
      getDetail() {

        let that = this

        $.get('/wiki/getDetail', {
          namo: this.namo
        }, function(res) {
          console.log(res)

          let data = res.data

          if (!data) {
            return
          }

          // 名字以库里的为准（URL 里那个可能是编码过的写法），存的时候也按这个存
          that.namo = data.namo
          that.content = data.content
        })
      },

      //保存
      save() {
        let that = this

        // 后端不校验标题：空着提交会真的建出一个没有名字的页面，列表里多一条看不见的空条目
        if (!this.namo.trim()) {
          return toast('页面名称不能为空')
        }

        $.post('/wiki/save', {
          namo: this.namo,
          content: this.content,
        }, function(res) {
          console.log(res)

          if (res.code === 200) {
            window.location.href = '/wiki/detail?namo=' + encodeURIComponent(that.namo)

          } else {
            // 内容跟上一版一样时后端回的就是「没有变化」，正常提示，不跳走
            toast(res.msg)
          }

        })
      },

      xdelete() {
        let that = this

        $.post('/wiki/delete', {
          namo: this.namo,
        }, function(res) {
          console.log(res)

          if (res.code === 200) {
            window.location.href = '/app/wiki.html'
          } else {
            // 后端在「查到了但 is_deleted 本来就是 1」这条路上什么都不回，res 会是空串，
            // 直接取 res.msg 就弹个 undefined 出来，这里兜一句人话
            toast(res && res.msg ? res.msg : '删除失败')
          }

        })
      }
    }

  }).mount('#app')
</script>

</html>
