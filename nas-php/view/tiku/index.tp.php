<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>题库</title>
  <!-- 这页不引 layui：弹窗和提示都自己写。CDN 上那个 v2.6.4 的 layui.js 里 layer 是坏的
       (layer.msg() 不报错也不生成元素，浏览器里实测过)，而 v2.11.0 又跟别的页面不同版，
       与其绕，不如这页不依赖它。 -->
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

    html {
      height: 100%;
    }

    /* 撑满视口，好让下面的翻页条能被 margin-top:auto 推到页面底部（见 .qb-pager） */
    body {
      display: flex;
      flex-direction: column;
      min-height: 100%;
      margin: 0;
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

    /* 左边模块栏，右边题目 */
    #app {
      display: flex;
      flex: 1;
      gap: 20px;
    }

    .qb-side {
      flex: none;
      /* 不跟着 #app 一起拉高：模块就几个，撑到整屏高就是一个空框子。
         max-height 顶着容器高度，模块多了还是在栏里滚，不会把页面顶长 */
      align-self: flex-start;
      max-height: 100%;
      width: 190px;
      padding: 12px 8px;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--panel);
      overflow-y: auto;
    }

    .qb-side-title {
      padding: 0 10px;
      margin-bottom: 8px;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      color: var(--faint);
    }

    /* 用 button 而不是 div：能 Tab 到、回车能触发，原生 select 的键盘操作不至于丢掉 */
    .qb-side-item {
      display: block;
      width: 100%;
      padding: 8px 10px;
      font-family: inherit;
      font-size: 14px;
      text-align: left;
      color: var(--muted);
      border: 0;
      border-radius: 8px;
      background: transparent;
      cursor: pointer;
      /* 模块名可能很长，撑破 190px 的栏就把整页挤歪了 */
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      transition: background .15s ease, color .15s ease;
    }

    .qb-side-item:hover {
      color: var(--text);
      background: var(--panel-hover);
    }

    .qb-side-item.active {
      color: #cfe0ff;
      background: rgba(91, 141, 239, .16);
    }

    .qb-side-empty {
      padding: 6px 10px;
      font-size: 13px;
      color: var(--faint);
    }

    /* 右侧：顶栏 + 卡片 + 翻页，翻页还是靠 margin-top:auto 压到底 */
    .qb-main {
      display: flex;
      flex-direction: column;
      flex: 1;
      min-width: 0;
    }

    /* 窄屏时左栏横过来变成一排可横向滑的按钮，不然 190px 会把题目挤没 */
    @media (max-width: 640px) {
      #app {
        flex-direction: column;
        gap: 12px;
      }

      .qb-side {
        display: flex;
        gap: 6px;
        width: auto;
        padding: 8px;
        /* 横过来之后必须撑满整行：上面那条 align-self: flex-start 是给竖栏用的，
           留着的话这一条会缩成内容宽，长模块名直接把整页顶出横向滚动条 */
        align-self: stretch;
        overflow-x: auto;
        overflow-y: hidden;
      }

      .qb-side-title {
        display: none;
      }

      .qb-side-item {
        width: auto;
        flex: none;
      }
    }

    /* ===== 顶栏 ===== */
    .qb-toolbar {
      display: flex;
      justify-content: flex-end;
      margin-bottom: 12px;
    }

    /* ===== 底部翻页条 ===== */
    .qb-pager {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      /* 题目短时把翻页条压到页面底部，长了就自然跟在卡片后面往下走 */
      margin-top: auto;
      padding-top: 20px;
    }

    /* 翻页按钮比“新建题目”大一圈：这道页面上它才是主要操作 */
    .qb-pager .qb-btn {
      height: 46px;
      padding: 0 30px;
      font-size: 15px;
      border-radius: 10px;
    }

    /* 到头的那个：留描边、只把字压暗，比整块填灰更轻，46px 的方块填实了太扎眼 */
    .qb-pager .qb-btn:disabled {
      color: #5c6579;
      background: transparent;
      border-color: var(--border);
    }

    .qb-pager .qb-btn-ghost {
      color: var(--text);
      border-color: rgba(255, 255, 255, .16);
    }

    .qb-count {
      min-width: 80px;
      text-align: center;
      font-size: 15px;
      color: var(--muted);
      /* 等宽数字：翻页时 "9 / 12" 到 "10 / 12" 不会因为位数变化把按钮挤得抖一下 */
      font-variant-numeric: tabular-nums;
    }

    /* ===== 按钮 ===== */
    .qb-btn {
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

    .qb-btn:not(:disabled):hover {
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
      filter: brightness(1.07);
    }

    .qb-btn:disabled {
      color: #5c6579;
      background: #262c3a;
      cursor: not-allowed;
    }

    /* 描边幽灵按钮（取消） */
    .qb-btn-ghost {
      color: var(--muted);
      background: transparent;
      border-color: var(--border-strong);
    }

    .qb-btn-ghost:not(:disabled):hover {
      color: var(--text);
      background: var(--panel-hover);
      box-shadow: none;
      filter: none;
    }

    /* ===== 题目卡片（每页一张） ===== */
    .qb-item {
      min-height: 180px;
      padding: 14px;
      margin-bottom: 12px;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--panel-2);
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

    /* “看答案”跟在题目下面：看完题目眼睛就在那，不用再往下找
       尺寸比底部的翻页按钮小一档，免得跟主操作抢 */
    .qb-reveal {
      margin-top: 14px;
    }

    .qb-reveal .qb-btn {
      height: 38px;
      padding: 0 24px;
      font-size: 14px;
    }

    .qb-empty {
      padding: 48px 0;
      text-align: center;
      color: var(--faint);
      border: 1px dashed var(--border-strong);
      border-radius: var(--radius);
    }

    /* ===== 新建题目弹窗 ===== */
    .qb-mask {
      position: fixed;
      inset: 0;
      z-index: 1000;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: rgba(0, 0, 0, .55);
    }

    .qb-dialog {
      width: 680px;
      max-width: 100%;
      max-height: 100%;
      display: flex;
      flex-direction: column;
      border: 1px solid var(--border-strong);
      border-radius: var(--radius);
      background: var(--panel);
      box-shadow: 0 18px 50px rgba(0, 0, 0, .55);
    }

    .qb-dialog-head {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 0 16px;
      height: 46px;
      border-bottom: 1px solid var(--border);
      font-weight: 600;
    }

    .qb-dialog-head span {
      flex: 1;
    }

    .qb-close {
      width: 26px;
      height: 26px;
      padding: 0;
      font-family: inherit;
      font-size: 15px;
      line-height: 1;
      color: var(--muted);
      border: 0;
      border-radius: 6px;
      background: transparent;
      cursor: pointer;
      transition: color .15s ease, background .15s ease;
    }

    .qb-close:hover {
      color: var(--text);
      background: var(--panel-hover);
    }

    .qb-dialog-body {
      padding: 16px;
      overflow-y: auto;
    }

    .qb-dialog-foot {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px 14px;
      border-top: 1px solid var(--border);
    }

    .qb-tip {
      margin-right: auto;
      font-size: 12px;
      color: var(--faint);
    }

    .qb-field+.qb-field {
      margin-top: 12px;
    }

    .qb-field label {
      display: block;
      margin-bottom: 6px;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      color: var(--muted);
    }

    .qb-textarea {
      width: 100%;
      min-height: 88px;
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

    .qb-textarea::placeholder {
      color: var(--faint);
    }

    .qb-textarea:focus {
      outline: none;
      border-color: rgba(91, 141, 239, .55);
      background: var(--panel-hover);
    }

    /* ===== 下拉 / 单行输入 ===== */
    .qb-select,
    .qb-input {
      height: 34px;
      padding: 0 10px;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      border: 1px solid var(--border-strong);
      border-radius: 8px;
      background: var(--panel-2);
      transition: border-color .15s ease, background .15s ease;
    }

    .qb-select:focus,
    .qb-input:focus {
      outline: none;
      border-color: rgba(91, 141, 239, .55);
      background: var(--panel-hover);
    }

    /* 原生下拉的弹出层是系统画的，暗色下默认白底黑字，这两条让能跟随的地方跟随 */
    .qb-select option {
      color: var(--text);
      background: var(--panel-2);
    }

    /* 弹窗里的模块行：下拉占满，右边跟一个“新建模块” */
    .qb-module-row {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .qb-module-row .qb-select {
      flex: 1;
      min-width: 0;
    }

    .qb-module-add {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 8px;
    }

    .qb-module-add .qb-input {
      flex: 1;
      min-width: 0;
    }

    /* 小号按钮：给“＋ 新建模块”“确定/取消”这种行内操作用，
       用默认尺寸会把那一行撑得比上面两个 textarea 还重 */
    .qb-btn-sm {
      height: 30px;
      padding: 0 12px;
      font-size: 13px;
      border-radius: 7px;
    }

    /* ===== 轻提示（原来用 layer.msg） ===== */
    .qb-toast {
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
  </style>
</head>

<body>
  <div id="app">
    <!-- 模块筛选。点一下只影响取数：重新拉列表，翻页范围跟着变成该模块内的题 -->
    <aside class="qb-side">
      <div class="qb-side-title">模块</div>
      <button class="qb-side-item" :class="{ active: filterModuleId === 0 }" @click="pickModule(0)">
        全部模块
      </button>
      <button
        v-for="m in modules"
        :key="m.id"
        class="qb-side-item"
        :class="{ active: filterModuleId === m.id }"
        :title="m.name"
        @click="pickModule(m.id)">
        {{ m.name }}
      </button>
      <div v-if="!modules.length" class="qb-side-empty">还没有模块</div>
    </aside>

    <main class="qb-main">
      <div class="qb-toolbar">
        <button class="qb-btn" @click="openCreate">新建题目</button>
      </div>

      <div v-if="!current" class="qb-empty">暂无题目</div>

      <div v-else class="qb-item">
        <div class="qb-question">{{ current.question }}</div>

        <!-- 答案默认遮着，先自己想。翻开后按钮变成“收起答案”，想重来一遍不用翻走再翻回来 -->
        <div v-if="showAnswer" class="qb-answer">{{ current.answer }}</div>

        <div class="qb-reveal">
          <button class="qb-btn qb-btn-ghost" @click="showAnswer = !showAnswer">
            {{ showAnswer ? '收起答案' : '看答案' }}
          </button>
        </div>
      </div>

      <!-- 翻页在最下面。一道题都没有时不显示，省得两个禁用的按钮杵在那 -->
      <div v-if="total" class="qb-pager">
        <button class="qb-btn qb-btn-ghost" :disabled="index <= 0" @click="prev">上一题</button>
        <span class="qb-count">{{ index + 1 }} / {{ total }}</span>
        <button class="qb-btn qb-btn-ghost" :disabled="index >= total - 1" @click="next">下一题</button>
      </div>
    </main>

    <!-- 新建题目弹窗：点遮罩不关，手滑一下就丢掉输入不值当，只能按取消或 ✕ -->
    <div v-if="showModal" class="qb-mask">
      <div class="qb-dialog" role="dialog" aria-modal="true" aria-label="新建题目">
        <div class="qb-dialog-head">
          <span>新建题目</span>
          <button class="qb-close" title="关闭" @click="closeCreate">✕</button>
        </div>

        <div class="qb-dialog-body">
          <div class="qb-field">
            <label>题目</label>
            <textarea ref="q" v-model="form.question" class="qb-textarea" placeholder="题目"></textarea>
          </div>
          <div class="qb-field">
            <label>答案</label>
            <textarea v-model="form.answer" class="qb-textarea" placeholder="答案"></textarea>
          </div>

          <div class="qb-field">
            <label>模块</label>
            <div class="qb-module-row">
              <select v-model="form.moduleId" class="qb-select">
                <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.name }}</option>
                <option v-if="!modules.length" :value="0" disabled>还没有模块，先建一个</option>
              </select>
              <button class="qb-btn qb-btn-ghost qb-btn-sm" @click="showModuleAdd = !showModuleAdd">
                ＋ 新建模块
              </button>
            </div>

            <!-- 就地加模块：一个模块都没有的时候，不下拉里先造一个出来就没法存题 -->
            <div v-if="showModuleAdd" class="qb-module-add">
              <input
                v-model="newModuleName"
                class="qb-input"
                placeholder="模块名"
                @keydown.enter.prevent="addModule">
              <button class="qb-btn qb-btn-sm" @click="addModule">确定</button>
              <button class="qb-btn qb-btn-ghost qb-btn-sm" @click="cancelAddModule">取消</button>
            </div>
          </div>
        </div>

        <div class="qb-dialog-foot">
          <span class="qb-tip">Ctrl + Enter 保存</span>
          <button class="qb-btn qb-btn-ghost" @click="closeCreate">取消</button>
          <button class="qb-btn" :disabled="saving" @click="save">
            {{ saving ? '保存中…' : '保存' }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="toastMsg" class="qb-toast">{{ toastMsg }}</div>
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

  Vue.createApp({
    data() {
      return {
        list: [],
        // 当前翻到第几题（下标从 0 起）。一次只显示一道，靠它选。
        index: 0,
        // 答案默认藏着
        showAnswer: false,

        // 模块。modules 是清单，filterModuleId 是顶部筛选（0 = 全部模块）
        modules: [],
        filterModuleId: 0,

        showModal: false,
        saving: false,
        // 每次开弹窗都重置，免得上次没存进去的内容又冒出来
        form: { question: '', answer: '', moduleId: 0 },
        // 弹窗里“＋ 新建模块”那一行
        showModuleAdd: false,
        newModuleName: '',

        toastMsg: '',
      }
    },

    computed: {
      // 每页就一道题，list 只当数据源用
      current() {
        return this.list[this.index] || null
      },

      total() {
        return this.list.length
      },
    },

    watch: {
      // 换题就把答案收回去，否则翻到下一题答案直接摊在那，等于没遮。
      // 放在 watch 里而不是 prev()/next() 里：刷新后夹下标、保存后跳回第一题，也都走这条
      index() {
        this.showAnswer = false
      },
    },

    mounted() {
      // 两个请求互不依赖，一起发，别串着等
      this.getModules()
      this.getList()

      var that = this
      document.addEventListener('keydown', function(e) {
        // 弹窗没开时，左右方向键翻题。弹窗开着就不抢，否则在 textarea 里按方向键会跳页
        if (!that.showModal) {
          if (e.key === 'ArrowLeft') that.prev()
          if (e.key === 'ArrowRight') that.next()
          return
        }

        // Ctrl/Cmd + Enter 保存：答案里要能正常打回车换行，所以不用裸 Enter 提交
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
          e.preventDefault()
          that.save()
          return
        }

        if (e.key === 'Escape') {
          // 正在加模块就先收起那一行，别把整个弹窗关了、连填了一半的题目一起丢
          if (that.showModuleAdd) {
            that.cancelAddModule()
            return
          }
          that.closeCreate()
        }
      })
    },

    methods: {
      // 到头的按钮是 disabled 的，这里再兜一次：键盘触发时点不到 disabled 状态
      prev() {
        if (this.index > 0) this.index--
      },

      next() {
        if (this.index < this.total - 1) this.index++
      },

      toast(msg) {
        var that = this
        this.toastMsg = msg
        clearTimeout(this._toastTimer)
        this._toastTimer = setTimeout(function() {
          that.toastMsg = ''
        }, 2000)
      },

      getModules() {
        var that = this
        $.get('/tiku/modules', function(res) {
          if (res.code === 401) {
            window.location.href = '/login'
            return
          }
          if (res.code !== 200) {
            that.toast(res.msg)
            return
          }
          that.modules = res.data || []
        }).fail(function(xhr) {
          that.toast('模块加载失败 (HTTP ' + xhr.status + ')')
        })
      },

      // 换筛选：回到第一题并重新取数。翻页和计数都跟着新列表走，因为 list 本身就是筛过的
      pickModule(id) {
        // 点当前这个不用重取，省一次请求
        if (this.filterModuleId === id) return
        this.filterModuleId = id
        this.index = 0
        this.showAnswer = false
        this.getList()
      },

      addModule() {
        var name = this.newModuleName.trim()
        if (!name) {
          this.toast('模块名不能为空')
          return
        }

        var that = this
        $.post('/tiku/saveModule', { name: name }, function(res) {
          if (res.code === 401) {
            window.location.href = '/login'
            return
          }
          if (res.code !== 200) {
            that.toast(res.msg)
            return
          }

          // 建完直接选中，不用再回下拉里找一遍
          that.modules.push({ id: res.data.id, name: res.data.name })
          that.form.moduleId = res.data.id
          that.showModuleAdd = false
          that.newModuleName = ''
          that.toast('模块已创建')
        }).fail(function() {
          that.toast('创建模块失败')
        })
      },

      cancelAddModule() {
        this.showModuleAdd = false
        this.newModuleName = ''
      },

      getList() {
        var that = this
        $.get('/tiku/list', { module_id: this.filterModuleId }, function(res) {
          if (res.code === 401) {
            window.location.href = '/login'
            return
          }
          if (res.code !== 200) {
            that.toast(res.msg)
            return
          }
          that.list = res.data || []

          // 下拉刷新后下标得夹回有效范围：题少了以后原来停的那页可能已经不存在
          if (that.index > that.list.length - 1) that.index = that.list.length - 1
          if (that.index < 0) that.index = 0
        }).fail(function(xhr) {
          // 服务端炸了(比如表还没建)回的是 HTML，不是 die_json 的 JSON，
          // 拿不到 msg，就说清楚状态码，别让列表默默空着像「没数据」
          that.toast('加载失败 (HTTP ' + xhr.status + ')')
        })
      },

      openCreate() {
        this.form.question = ''
        this.form.answer = ''
        // 默认选中正在筛的那个模块；看「全部」时退回第一个。
        // 一个模块都没有就留 0，select 里那条提示会显示出来，逼着先建一个
        this.form.moduleId = this.filterModuleId || (this.modules[0] ? this.modules[0].id : 0)
        this.cancelAddModule()
        this.showModal = true

        // 等 v-if 把 textarea 渲出来再聚焦
        var that = this
        this.$nextTick(function() {
          if (that.$refs.q) that.$refs.q.focus()
        })
      },

      closeCreate() {
        // 正在提交就先别关，不然响应回来时找不到该刷新的界面
        if (this.saving) return
        this.showModal = false
      },

      save() {
        if (this.saving) return

        // 先 trim 再提交，跟后端 save() 的判空口径保持一致：
        // 纯空白的题目存进去，列表里就是一行看不见的东西
        var question = this.form.question.trim()
        var answer = this.form.answer.trim()

        // 校验不过就停在弹窗里，输入留着让人补
        if (!question) return this.toast('题目不能为空')
        if (!answer) return this.toast('答案不能为空')
        if (!this.form.moduleId) return this.toast('请选择模块')

        var that = this
        this.saving = true

        $.post('/tiku/save', {
            question: question,
            answer: answer,
            module_id: this.form.moduleId,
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

            that.showModal = false
            that.toast('已保存')

            // 存到别的模块去了就把筛选跟过去：不然刚存的那道在当前筛选下压根不出现，
            // 看着像没存上。「全部模块」下不用管，新题本来就排在第一个
            if (that.filterModuleId !== 0 && that.filterModuleId !== that.form.moduleId) {
              that.filterModuleId = that.form.moduleId
            }

            // 新题排在最前（list 按 id 倒序），翻回第一页让刚存的那道直接露出来。
            // showAnswer 得手动清：本来就停在第 1 题的话 index 没变，watch 不会触发
            that.index = 0
            that.showAnswer = false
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
