<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>题库</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
    /* 配色跟笔记页(view/note)是同一套 token，两个页面切换时不该像换了个应用 */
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
      margin: 0;
      min-height: 100%;
    }

    body {
      padding: 20px;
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

    /* 跟笔记页同款的细滚动条 */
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

    .qb-form,
    .qb-item {
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 14px;
      margin-bottom: 12px;
    }

    .qb-form {
      background: var(--panel);
    }

    .qb-form label {
      display: block;
      margin-bottom: 6px;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      color: var(--muted);
    }

    .qb-form textarea {
      width: 100%;
      min-height: 76px;
      resize: vertical;
      padding: 10px;
      border: 1px solid var(--border);
      border-radius: 8px;
      background: var(--panel-2);
      color: var(--text);
      font: inherit;
      line-height: 1.6;
      transition: border-color .15s ease, background .15s ease;
    }

    .qb-form textarea::placeholder {
      color: var(--faint);
    }

    .qb-form textarea:focus {
      outline: none;
      border-color: rgba(91, 141, 239, .55);
      background: var(--panel-hover);
    }

    .qb-form .qb-field+.qb-field {
      margin-top: 12px;
    }

    .qb-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 12px;
    }

    .qb-tip {
      margin-right: auto;
      font-size: 12px;
      color: var(--faint);
    }

    /* layui 按钮在暗色底上要重画一遍，默认那套浅色主题是给白底用的 */
    .qb-actions .layui-btn {
      height: 34px;
      line-height: 32px;
      padding: 0 18px;
      font-size: 13px;
      border: 1px solid transparent;
      border-radius: 8px;
      color: #fff;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
      transition: box-shadow .15s ease, filter .15s ease;
    }

    .qb-actions .layui-btn:not(.layui-btn-disabled):hover {
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
      filter: brightness(1.07);
    }

    .qb-actions .layui-btn-disabled {
      color: #5c6579 !important;
      background: #262c3a !important;
      box-shadow: none !important;
      filter: none !important;
      cursor: not-allowed;
    }

    .qb-item {
      background: var(--panel-2);
      transition: border-color .18s ease, background .18s ease, box-shadow .18s ease;
    }

    .qb-item:hover {
      background: var(--panel-hover);
      border-color: var(--border-strong);
      box-shadow: 0 4px 16px rgba(0, 0, 0, .28);
    }

    /* 题目和答案都按原样换行显示：写代码片段或分行的答案时，塌成一行就没法看了 */
    .qb-question,
    .qb-answer {
      white-space: pre-wrap;
      word-break: break-word;
      line-height: 1.6;
    }

    .qb-answer {
      margin-top: 10px;
      padding-top: 10px;
      border-top: 1px dashed var(--border-strong);
      color: var(--muted);
    }

    .qb-empty {
      padding: 48px 0;
      text-align: center;
      color: var(--faint);
      border: 1px dashed var(--border-strong);
      border-radius: var(--radius);
    }
  </style>
</head>

<body>
  <div id="app">
    <div class="qb-form">
      <div class="qb-field">
        <label>题目</label>
        <textarea v-model="form.question" placeholder="题目"></textarea>
      </div>

      <div class="qb-field">
        <label>答案</label>
        <textarea v-model="form.answer" placeholder="答案"></textarea>
      </div>

      <div class="qb-actions">
        <span class="qb-tip">Ctrl + Enter 保存</span>
        <button class="layui-btn" :class="{'layui-btn-disabled': saving}" @click="save">
          {{ saving ? '保存中…' : '保存' }}
        </button>
      </div>
    </div>

    <div v-if="!list.length" class="qb-empty">暂无题目</div>

    <div v-for="item in list" :key="item.id" class="qb-item">
      <div class="qb-question">{{ item.question }}</div>
      <div class="qb-answer">{{ item.answer }}</div>
    </div>
  </div>
</body>

<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  // 所有 API 请求统一携带登录 token（从 localStorage 读取，放进 Authorization 头）
  $.ajaxSetup({
    beforeSend: function(xhr) {
      var token = localStorage.getItem('access_token')
      if (token) {
        xhr.setRequestHeader('Authorization', 'Bearer ' + token)
      }
    }
  })

  // CDN 上这个 layui 是 all-in-one 构建(modules/layer.js 是 404)，不能写
  // layui.use(['layer'], ...) —— 会静默全挂。无参形式才是让 layui 把内置模块交出来。
  var layer = null
  if (window.layui) {
    layui.use(function() {
      layer = layui.layer
    })
  }

  Vue.createApp({
    data() {
      return {
        form: { question: '', answer: '' },
        list: [],
        saving: false,
      }
    },

    mounted() {
      this.getList()

      // Ctrl+Enter 保存：答案里要能正常打回车换行，所以不用裸 Enter 提交
      var that = this
      document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
          e.preventDefault()
          that.save()
        }
      })
    },

    methods: {
      toast(msg) {
        // layer 没加载出来时静默降级，别让整页报错
        if (layer) layer.msg(msg)
        else console.log(msg)
      },

      getList() {
        var that = this
        $.get('/tiku/list', function(res) {
          if (res.code === 401) {
            window.location.href = '/login'
            return
          }
          if (res.code !== 200) {
            that.toast(res.msg)
            return
          }
          that.list = res.data || []
        }).fail(function(xhr) {
          // 服务端炸了(比如表还没建)回的是 HTML，不是 die_json 的 JSON，
          // 拿不到 msg，就说清楚状态码，别让列表默默空着像「没数据」
          that.toast('加载失败 (HTTP ' + xhr.status + ')')
        })
      },

      save() {
        if (this.saving) return

        // 先 trim 再提交，跟后端 save() 的判空口径保持一致：
        // 纯空白的题目存进去，列表里就是一行看不见的东西
        var question = this.form.question.trim()
        var answer = this.form.answer.trim()

        if (!question) return this.toast('题目不能为空')
        if (!answer) return this.toast('答案不能为空')

        var that = this
        this.saving = true

        $.post('/tiku/save', {
            question: question,
            answer: answer,
          },
          function(res) {
            that.saving = false

            if (res.code === 401) {
              window.location.href = '/login'
              return
            }
            if (res.code !== 200) {
              that.toast(res.msg)
              return
            }

            that.form.question = ''
            that.form.answer = ''
            that.toast('已保存')
            that.getList()
          }
        ).fail(function() {
          that.saving = false
          that.toast('保存失败')
        })
      },
    },
  }).mount('#app')
</script>

</html>
