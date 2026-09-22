<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>站点管理</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
    :root {
      --bg: #0d1017;
      --panel: #12161f;
      --panel-2: #171c27;
      --border: rgba(255, 255, 255, .07);
      --text: #e8eaf0;
      --muted: #98a1b3;
      --faint: #646e82;
      --accent: #5b8def;
      --danger: #ff8a80;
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

    /* 本页由桌面壳的 iframe 承载，窗口标题栏和关闭按钮都由壳提供，这里不再画导航栏 */
    .page {
      height: 100%;
      overflow: auto;
      padding: 16px;
    }

    .card {
      max-width: 560px;
      margin: 0 auto;
      padding: 18px 18px 16px;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
    }

    .hd {
      margin: 0 0 4px;
      font-size: 15px;
      font-weight: 600;
    }

    .sub {
      margin: 0 0 18px;
      font-size: 12px;
      color: var(--muted);
    }

    .field {
      margin-bottom: 18px;
    }

    .label {
      display: block;
      margin-bottom: 6px;
      font-size: 12px;
      color: var(--muted);
    }

    /* layui 的输入框默认白底深字，暗色页面上必须覆盖，否则是一块刺眼的白 */
    .layui-input {
      height: 38px;
      color: var(--text);
      background: var(--panel-2);
      border: 1px solid var(--border);
      border-radius: 8px;
    }

    .layui-input:focus {
      border-color: var(--accent) !important;
      box-shadow: 0 0 0 2px rgba(91, 141, 239, .18);
    }

    .layui-input::placeholder {
      color: var(--faint);
    }

    .row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }

    .row .grow {
      flex: 1 1 auto;
      min-width: 0;
    }

    .icon-box {
      position: relative;
      flex: 0 0 64px;
      width: 64px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      font-size: 12px;
      color: var(--faint);
      background: var(--panel-2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
    }

    .icon-box img {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .badge {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 2px 4px;
      font-size: 10px;
      line-height: 1.4;
      text-align: center;
      color: var(--muted);
      background: rgba(13, 16, 23, .82);
    }

    .badge.bad {
      color: var(--danger);
    }

    .hint {
      margin-top: 6px;
      font-size: 12px;
      color: var(--faint);
    }

    .hint code {
      font-family: var(--mono);
      color: var(--muted);
    }

    .bar {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 20px;
    }

    .btn-primary {
      height: 38px;
      padding: 0 20px;
      font-family: inherit;
      font-size: 14px;
      color: #fff;
      cursor: pointer;
      border: 0;
      border-radius: 8px;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
    }

    .btn-primary:disabled {
      cursor: not-allowed;
      opacity: .45;
    }

    .notice {
      font-size: 12px;
      color: var(--muted);
    }
  </style>
</head>

<body>
  <div class="page" id="app">
    <div class="card">
      <h1 class="hd">站点管理</h1>
      <p class="sub">仅修改站点名称与站点图标，其它配置不受影响。</p>

      <div class="field">
        <label class="label">站点名称</label>
        <input v-model="name" class="layui-input" maxlength="40" placeholder="例如：亚萨网盘">
      </div>

      <div class="field">
        <label class="label">站点图标</label>
        <div class="row">
          <div class="grow">
            <input v-model="icon" class="layui-input" maxlength="255" placeholder="/favicon.png">
            <div class="hint">
              只能填站内路径，例如 <code>/favicon.png</code>；不写开头的 <code>/</code> 会自动补上，
              留空表示使用默认图标。
            </div>
          </div>

          <div class="icon-box">
            <!-- :key 绑 iconPreview：地址一变就重建 img 元素。同一个 src 重复赋值
                 不会再触发 @load/@error，不重建的话 broken 状态就永远回不来了 -->
            <img v-if="iconPreview" :key="iconPreview" :src="iconPreview" alt=""
              @load="iconState = 'ok'" @error="iconState = 'broken'">
            <span v-else>预览</span>

            <span class="badge" v-if="iconState === 'loading'">加载中</span>
            <span class="badge bad" v-else-if="iconState === 'broken'">加载失败</span>
            <span class="badge bad" v-else-if="iconState === 'invalid'">地址不合法</span>
            <span class="badge bad" v-else-if="iconState === 'external'">不支持外链</span>
          </div>
        </div>
      </div>

      <div class="bar">
        <button class="btn-primary" :disabled="!saveAble" @click="save">
          {{ saving ? '保存中...' : '保存' }}
        </button>
        <!-- layer 是 CDN 资源，加载失败时这行就是兜底提示位。
             刻意不做成 Vue 插值：toast() 直接写它的 textContent，
             交给 Vue 管反而可能被 patch 覆盖 -->
        <span class="notice" id="notice">Ctrl + S 可保存</span>
      </div>
    </div>
  </div>
</body>

<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  // 所有 API 请求统一带登录 token（与 note/index.tp.php 一致，从 localStorage 取）
  $.ajaxSetup({
    beforeSend: function (xhr) {
      var token = localStorage.getItem('access_token')
      if (token) xhr.setRequestHeader('Authorization', 'Bearer ' + token)
    }
  })

  // 这个 iframe 的 sandbox 是 allow-scripts allow-same-origin allow-forms allow-popups，
  // 没有 allow-modals => alert()/confirm() 会被浏览器静默拦掉，一个字都不会显示。
  // layer 又来自 CDN，加载失败时 layer.msg 会抛 ReferenceError 把整个 $.post
  // 回调炸掉，表现是「点了保存什么都没发生」。所以统一走这个兜底函数。
  function toast(msg) {
    if (window.layer && typeof layer.msg === 'function') layer.msg(msg)

    var el = document.getElementById('notice')
    if (!el) return
    el.textContent = msg
    clearTimeout(toast.timer)
    toast.timer = setTimeout(function () {
      if (el.textContent === msg) el.textContent = 'Ctrl + S 可保存'
    }, 3000)
  }

  // 与控制器 Manage::normalizeIcon 保持同一套规则。预览本身也是注入点：
  // 少了这道过滤，用户输入什么都会被塞进 <img src>
  function normalizeIcon(v) {
    var s = (v || '').trim()
    if (!s) return { ok: true, value: '' }
    if (/[\s\u0000-\u001F\u007F]/.test(s) || /[<>'"`\\]/.test(s)) return { ok: false, why: 'invalid' }
    // 协议相对地址也算外链
    if (s.indexOf('//') === 0 || /^https?:\/\//i.test(s)) return { ok: false, why: 'external' }
    if (s.charAt(0) !== '/') s = '/' + s
    return { ok: true, value: s }
  }

  Vue.createApp({
    data() {
      return {
        name: '',
        icon: '',
        // 已落库快照，用来判断有没有真的改动
        snapshot: { name: '', icon: '' },
        // 防抖后真正绑给 <img src> 的值
        iconPreview: '',
        // idle | loading | ok | broken | invalid | external
        iconState: 'idle',
        saving: false,
        timer: null,
      }
    },

    computed: {
      // 用 trim 后的值比对，否则多打一个空格按钮就亮了，保存完还不变回去
      curName() { return (this.name || '').trim() },
      curIcon() { return (this.icon || '').trim() },

      saveAble() {
        return !this.saving &&
          (this.curName !== this.snapshot.name || this.curIcon !== this.snapshot.icon)
      },
    },

    watch: {
      // 每敲一个字就换 src 会打出一串无效请求，所以防抖 300ms
      icon() {
        clearTimeout(this.timer)
        var that = this
        this.timer = setTimeout(function () { that.updatePreview(that.icon) }, 300)
      },
    },

    mounted() {
      this.load()

      var that = this
      document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
          e.preventDefault()
          that.save()
        }
      })
    },

    methods: {
      updatePreview(raw) {
        var r = normalizeIcon(raw)

        if (!r.ok) {
          // 连预览都不给它进 src：外链和不合法字符在这里就被拦住
          this.iconPreview = ''
          this.iconState = r.why
          return
        }
        if (!r.value) {
          this.iconPreview = ''
          this.iconState = 'idle'
          return
        }
        // 地址没变就保持现有状态。无脑置成 loading 的话，
        // :key 没变 => img 不会重建 => @load 不会再触发，
        // 徽标会永远卡在「加载中」
        if (r.value === this.iconPreview) return

        this.iconPreview = r.value
        this.iconState = 'loading'
      },

      load() {
        var that = this
        $.get('/manage/load', function (res) {
          if (res.code === 200) {
            var data = res.data || {}
            that.name = data.instance_name || ''
            that.icon = data.instance_icon || ''
            that.snapshot = { name: that.name, icon: that.icon }
            that.updatePreview(that.icon)
            return
          }
          // die_json 的 401 走的是 HTTP 200，所以会进 success 而不是 error，
          // 必须显式判断 code
          toast(res.code === 401 ? '登录已过期，请重新登录后再打开本页' : (res.msg || '读取失败'))
        }).fail(function () {
          toast('读取失败，请点窗口标题栏的刷新重试')
        })
      },

      save() {
        // 按钮的 disabled 是原生属性，但 saveAble 里还含 saving，
        // 这里再挡一道，防止 Ctrl+S 绕过
        if (!this.saveAble) return

        this.saving = true
        var that = this

        $.post('/manage/save', {
          instance_name: this.curName,
          instance_icon: this.curIcon,
        }, function (res) {
          if (res.code === 200) {
            // 用后端回写的值覆盖输入框：后端会 trim 并归一化图标路径，
            // 不同步的话按钮会一直卡在「有改动」
            var data = res.data || {}
            that.name = data.instance_name || ''
            that.icon = data.instance_icon || ''
            that.snapshot = { name: that.name, icon: that.icon }
            that.updatePreview(that.icon)
            toast('已保存')
            return
          }
          toast(res.code === 401 ? '登录已过期，请重新登录后再试' : (res.msg || '保存失败'))
        }).fail(function () {
          toast('网络错误，保存失败')
        }).always(function () {
          that.saving = false
        })
      },
    },
  }).mount('#app')
</script>

</html>
