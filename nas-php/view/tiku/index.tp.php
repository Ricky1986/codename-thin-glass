<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>题库</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
    body {
      padding: 20px;
      font-size: 14px;
    }

    .qb-form,
    .qb-item {
      border: 1px solid #e6e6e6;
      border-radius: 6px;
      padding: 12px;
      margin-bottom: 12px;
    }

    .qb-form label {
      display: block;
      margin-bottom: 6px;
      color: #666;
    }

    .qb-form textarea {
      width: 100%;
      min-height: 72px;
      resize: vertical;
      box-sizing: border-box;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font: inherit;
    }

    .qb-form .qb-actions {
      margin-top: 10px;
      text-align: right;
    }

    .qb-tip {
      float: left;
      color: #999;
      line-height: 30px;
    }

    /* 题目和答案都按原样换行显示：写代码片段或分行的答案时，塌成一行就没法看了 */
    .qb-question,
    .qb-answer {
      white-space: pre-wrap;
      word-break: break-word;
    }

    .qb-answer {
      margin-top: 8px;
      padding-top: 8px;
      border-top: 1px dashed #eee;
      color: #444;
    }

    .qb-empty {
      padding: 48px 0;
      text-align: center;
      color: #999;
      border: 1px dashed #ddd;
      border-radius: 6px;
    }
  </style>
</head>

<body>
  <div id="app">
    <div class="qb-form">
      <label>题目</label>
      <textarea v-model="form.question" placeholder="题目"></textarea>

      <label style="margin-top:10px">答案</label>
      <textarea v-model="form.answer" placeholder="答案"></textarea>

      <div class="qb-actions">
        <span class="qb-tip">Ctrl + Enter 保存</span>
        <button class="layui-btn layui-btn-sm" :class="{'layui-btn-disabled': saving}" @click="save">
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
