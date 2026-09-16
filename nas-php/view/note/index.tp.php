<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">

  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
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

    ::selection {
      background: rgba(91, 141, 239, .35);
    }

    .pad {
      display: flex;
      gap: 14px;
      height: 100vh;
      padding: 14px;
    }

    /* 左侧列：固定宽度、可滚动 */
    .list {
      flex: 0 0 320px;
      min-height: 0;
      padding: 6px;
      overflow-y: auto;
      overflow-x: hidden;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
    }

    /* 右侧编辑区（占满剩余宽度） */
    .pad>div:last-child {
      flex: 1;
      min-width: 0;
      min-height: 0;
      display: flex;
      flex-direction: column;
    }

    .list::-webkit-scrollbar,
    #content::-webkit-scrollbar {
      width: 8px;
    }

    .list::-webkit-scrollbar-thumb,
    #content::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .14);
      border-radius: 8px;
    }

    .list::-webkit-scrollbar-thumb:hover,
    #content::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, .24);
    }

    .list::-webkit-scrollbar-track,
    #content::-webkit-scrollbar-track {
      background: transparent;
    }

    /* ---- 分组标题（“置顶”折叠按钮） ---- */
    .group {
      margin-bottom: 4px;
    }

    .group-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      padding: 7px 12px 7px 16px;
      border-radius: 8px;
      cursor: pointer;
      user-select: none;
      transition: background .18s ease;
    }

    .group-head:hover {
      background: var(--panel-hover);
    }

    .group-title {
      font-size: 12px;
      font-weight: 600;
      letter-spacing: .5px;
      color: var(--muted);
    }

    .group-right {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .group-count {
      padding: 1px 8px;
      font-size: 11px;
      line-height: 16px;
      border-radius: 999px;
      color: var(--faint);
      background: rgba(255, 255, 255, .06);
      border: 1px solid var(--border);
    }

    .group-arrow {
      width: 12px;
      font-size: 11px;
      line-height: 1;
      text-align: center;
      color: var(--faint);
      transition: color .18s ease;
    }

    .group-head:hover .group-arrow {
      color: var(--text);
    }

    .item {
      position: relative;
      margin-bottom: 8px;
      padding: 9px 12px 9px 16px;
      border: 1px solid transparent;
      border-radius: 8px;
      background: var(--panel-2);
      cursor: pointer;
      overflow: hidden;
      transition: border-color .18s ease, background .18s ease, box-shadow .18s ease;
    }

    /* 只有列表顶层的最后一项去掉下边距；分组内部的 item 保留间距 */
    .list>.item:last-child {
      margin-bottom: 0;
    }

    .item:hover {
      background: var(--panel-hover);
      border-color: var(--border-strong);
      box-shadow: 0 4px 16px rgba(0, 0, 0, .28);
    }

    .item.currentItem {
      border-color: rgba(91, 141, 239, .55);
      background: linear-gradient(180deg, rgba(91, 141, 239, .16), rgba(91, 141, 239, .05));
    }

    .item.currentItem::before {
      content: '';
      position: absolute;
      left: 0;
      top: 16%;
      bottom: 16%;
      width: 3px;
      border-radius: 0 3px 3px 0;
      background: var(--accent);
    }

    .bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      margin-bottom: 4px;
      font-size: 12px;
    }

    .bar>span:first-child {
      color: var(--faint);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* “已置顶”标签 */
    .bar>span+span {
      flex-shrink: 0;
      padding: 0 8px;
      font-size: 11px;
      line-height: 18px;
      border-radius: 999px;
      color: #ffc978;
      background: rgba(255, 186, 92, .12);
      border: 1px solid rgba(255, 186, 92, .3);
    }

    .list-content {
      overflow: hidden;
    }

    .note-line-one {
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      font-size: 14px;
      font-weight: 600;
      line-height: 1.6;
      color: var(--text);
    }

    .note-line-two {
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      margin-top: 1px;
      font-size: 13px;
      line-height: 1.6;
      color: var(--muted);
    }

    /* ---- 右侧工具栏 ---- */
    .right-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 2px 2px 12px;
    }

    .detail-first-line {
      flex: 1;
      min-width: 0;
      margin: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      font-size: 17px;
      font-weight: 600;
      color: var(--text);
    }

    .right-bar-right {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }

    /* layui 按钮统一外观 */
    .right-bar-right .layui-btn {
      height: 34px;
      line-height: 32px;
      padding: 0 18px;
      font-size: 13px;
      border-radius: 8px;
      border: 1px solid transparent;
      transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease;
    }

    /* 保存（主操作）：渐变填充 */
    .right-bar-right .layui-btn {
      color: #fff;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
    }

    .right-bar-right .layui-btn:not(.layui-btn-disabled):hover {
      box-shadow: 0 4px 14px rgba(91, 141, 239, .35);
      filter: brightness(1.07);
    }

    /* 置顶 / 取消置顶：描边幽灵按钮 */
    .right-bar-right .layui-btn-normal {
      color: #93b3ff;
      background: transparent;
      border-color: rgba(147, 179, 255, .4);
    }

    .right-bar-right .layui-btn-normal:hover {
      color: #b6ccff;
      background: rgba(147, 179, 255, .12);
      border-color: rgba(147, 179, 255, .6);
    }

    /* 新建：暖色描边幽灵按钮 */
    .right-bar-right .layui-btn-danger {
      color: var(--danger);
      background: transparent;
      border-color: rgba(255, 138, 128, .4);
    }

    .right-bar-right .layui-btn-danger:hover {
      color: #ffb3ac;
      background: rgba(255, 138, 128, .12);
      border-color: rgba(255, 138, 128, .6);
    }

    /* 禁用态（保存按钮未改动时） */
    .right-bar-right .layui-btn-disabled {
      color: #5c6579 !important;
      background: #262c3a !important;
      border-color: transparent !important;
      box-shadow: none !important;
      filter: none !important;
      cursor: not-allowed;
    }

    /* 编辑区 */
    #content {
      flex: 1;
      min-height: 0;
      width: 100%;
      margin-top: 12px;
      padding: 14px 16px;
      resize: none;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: rgba(9, 12, 18, .55);
      color: var(--text);
      font-family: var(--mono);
      font-size: 14px;
      line-height: 1.7;
      caret-color: var(--accent);
      outline: none;
      tab-size: 6;
      transition: border-color .18s ease, box-shadow .18s ease;
    }

    #content:focus {
      border-color: rgba(91, 141, 239, .55);
      box-shadow: 0 0 0 3px rgba(91, 141, 239, .14);
    }
  </style>
</head>

<body id="app">


  <div class="pad">
    <div class="list">


      <!-- 置顶分组（整组可折叠） -->
      <div v-if="pinnedList.length" class="group">
        <div class="group-head" @click="showPinned = !showPinned">
          <span class="group-title">置顶</span>
          <span class="group-right">
            <span class="group-count">{{ pinnedList.length }}</span>
            <span class="group-arrow">{{ showPinned ? '▾' : '▸' }}</span>
          </span>
        </div>

        <!-- 用 v-show 而非 v-if：折叠只是隐藏，展开时不必重新渲染整组 -->
        <div v-show="showPinned">
          <!-- item 开始 -->
          <div v-for="item in pinnedList" :key="item.note_id" @click="changeCurrent(item)" class="item" :class="{'currentItem' : item.note_id===currentNoteId}">
            <div class="bar">
              <span>{{ date('Y-m-d H:i:s', item.created_time) }}</span>

              <!-- 这一组必然都是置顶，无需再判断 is_pinned -->
              <span>已置顶</span>
            </div>
            <div class="list-content">
              <div class="note-line-one">{{ previewLineOne(item.content) }}</div>
              <div class="note-line-two">{{ previewLineTwo(item.content) }}</div>
            </div>
          </div>
          <!-- item 结束 -->
        </div>
      </div>

      <!-- 其余笔记 -->
      <!-- item 开始 -->
      <div v-for="item in normalList" :key="item.note_id" @click="changeCurrent(item)" class="item" :class="{'currentItem' : item.note_id===currentNoteId}">
        <div class="bar">
          <span>{{ date('Y-m-d H:i:s', item.created_time) }}</span>
        </div>
        <div class="list-content">
          <div class="note-line-one">{{ previewLineOne(item.content) }}</div>
          <div class="note-line-two">{{ previewLineTwo(item.content) }}</div>
        </div>
      </div>
      <!-- item 结束 -->


    </div>

    <div>
      <div class="right-bar">

        <span class="detail-first-line">{{ previewLineOne(currentContent) }}</span>

        <div class="right-bar-right">

          <button @click="create" class="layui-btn layui-btn-danger">新建</button>

          <button v-if="!currentIsPinned" @click="pin" class="layui-btn layui-btn-normal">置顶</button>

          <button v-if="currentIsPinned" @click="unpin" class="layui-btn layui-btn-normal">取消置顶</button>

          <button @click="save" class="layui-btn" :class="{'layui-btn-disabled':!saveAble}">保存</button>
        </div>

      </div>
      <textarea id="content" v-model="currentContent" @keyUp="ifChange" @keydown.tab.prevent="handleTab"></textarea>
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

  const app = Vue.createApp({
    data() {
      return {
        list: [],
        currentNoteId: -1,
        currentContent: '',
        saveAble: false,
        currentIsPinned: false,

        // 置顶分组是否展开（纯前端状态，不落库）
        showPinned: true,
      }
    },

    computed: {
      // is_pinned 可能是数字 1/0，也可能是字符串 "1"/"0"，
      // 用 Number() 归一化，避免 "0" 在 JS 里被当成真值
      pinnedList() {
        return this.list.filter(item => Number(item.is_pinned) === 1)
      },

      normalList() {
        return this.list.filter(item => Number(item.is_pinned) !== 1)
      },
    },

    mounted() {
      this.getList()


      // 自动保存周期(秒)
      let circle = 30

      let that = this
      setInterval(function() {
        that.save()
      }, 1000 * circle)

      // 拦截 Ctrl+S / Cmd+S，等价于点击保存按钮
      document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
          e.preventDefault()
          that.save()
        }
      })
    },

    methods: {
      pin() {
        let note_id = this.currentNoteId
        let that = this

        $.post('/note/op', {
          note_id,
          action: 'pin',
        }, function(res) {
          console.log(res)
          if (res.code === 200) {
            that.currentIsPinned = true
            that.getList()
            layer.msg('已置顶')
          }
        })
      },

      unpin() {
        let note_id = this.currentNoteId
        let that = this

        $.post('/note/op', {
          note_id,
          action: 'unpin',
        }, function(res) {
          console.log(res)
          if (res.code === 200) {
            that.currentIsPinned = false
            that.getList()
            layer.msg('已取消置顶')
          }
        })
      },




      date(format, unixtime) {
        // t = new Date(unixtime * 1000)
        let t = new Date(unixtime)
        let Y = t.getFullYear()
        let m = (t.getMonth() + 1) < 10 ? ('0' + (t.getMonth() + 1)) : (t.getMonth() + 1)
        let d = t.getDate() < 10 ? ('0' + t.getDate()) : t.getDate()
        let H = t.getHours() < 10 ? '0' + t.getHours() : t.getHours()
        let i = t.getMinutes() < 10 ? '0' + t.getMinutes() : t.getMinutes()
        let s = t.getSeconds() < 10 ? '0' + t.getSeconds() : t.getSeconds()

        return format.replace(/Y/g, Y).replace(/m/g, m).replace(/d/g, d).replace(/H/g, H).replace(/i/g, i).replace(/s/g, s)
      },

      previewLineOne(content) {
        return content.split('\n')[0] || ''
      },

      previewLineTwo(content) {
        const lines = content.split('\n')
        for (let i = 1; i < lines.length; i++) {
          if (lines[i].trim()) return lines[i]
        }
        return ''
      },

      create() {
        this.currentNoteId = -1
        this.currentContent = ''
        this.currentIsPinned = false
        this.saveAble = false
      },

      //检测输入区域变化
      ifChange() {
        //不允许保存空内容
        if (this.currentContent.trim() === '') {
          this.saveAble = false
          return
        }

        this.saveAble = true
      },

      //处理 textarea 里的 Tab / Shift+Tab
      //  - Tab（无 Shift）：缩进，见 indentSelected
      //  - Shift+Tab：减少缩进，见 outdentSelected
      handleTab(event) {
        if (event.shiftKey) {
          this.outdentSelected(event.target)
        } else {
          this.indentSelected(event.target)
        }
      },

      //Tab 缩进：
      //  - 没有多行选中：在光标处插入 6 个空格（替换掉当前选中内容）
      //  - 选中多行：给每一行行首增加 6 个空格，并保持整块仍被选中，方便连续缩进
      indentSelected(el) {
        let start = el.selectionStart
        let end = el.selectionEnd
        let spaces = '      ' // 6 个空格

        const value = this.currentContent

        // ---- 单行（含未选中）：沿用原逻辑，光标处插入 6 个空格 ----
        if (value.slice(start, end).indexOf('\n') === -1) {
          this.currentContent = value.slice(0, start) + spaces + value.slice(end)
          this.$nextTick(() => {
            el.selectionStart = el.selectionEnd = start + spaces.length
          })
          this.ifChange()
          return
        }

        // ---- 多行选中：给每一行行首加 6 个空格 ----

        // 选中区域涉及的第一行行首
        let blockStart = value.lastIndexOf('\n', start) + 1

        // 选区结束（不含）。若选区恰好停在换行符之后（即把整行连同换行都选上了），
        // 下一行并不属于选中范围，先回退一格，避免误给下一行也加空格
        let blockEnd = end
        if (blockEnd > 0 && value[blockEnd - 1] === '\n') {
          blockEnd = blockEnd - 1
        }

        // 找到最后一行的行尾换行符位置（该换行符保留在 after 里，不参与缩进）
        let nl = value.indexOf('\n', blockEnd)
        blockEnd = nl === -1 ? value.length : nl

        // 边界保护：极端情况（如只选中了换行符）下按普通 Tab 处理
        if (blockEnd <= blockStart) {
          this.currentContent = value.slice(0, end) + spaces + value.slice(end)
          this.$nextTick(() => {
            el.selectionStart = el.selectionEnd = end + spaces.length
          })
          this.ifChange()
          return
        }

        const before = value.slice(0, blockStart)
        const block = value.slice(blockStart, blockEnd)
        const after = value.slice(blockEnd)

        // 块首、以及块内每个换行符之后各插入 6 个空格
        const indented = spaces + block.replace(/\n/g, '\n' + spaces)

        this.currentContent = before + indented + after

        // 缩进后保持整块仍处于选中状态，方便连续按 Tab 多次缩进
        this.$nextTick(() => {
          el.selectionStart = blockStart
          el.selectionEnd = blockStart + indented.length
        })

        this.ifChange()
      },

      //Shift+Tab 减少缩进：
      //  - 没有多行选中：删除光标所在行行首的空格（最多 6 个，不足 6 个则现有的全删）
      //  - 选中多行：对选中的每一行行首都做同样操作，并保持整块仍被选中
      outdentSelected(el) {
        let start = el.selectionStart
        let end = el.selectionEnd
        const value = this.currentContent

        //统计一行行首可删除的空格数：最多 6 个，不足则取实际数量（只算空格）
        const countLeadingSpaces = str => {
          let n = 0
          while (n < 6 && n < str.length && str[n] === ' ') n++
          return n
        }

        // 是否跨行选中
        const isMultiLine = value.slice(start, end).indexOf('\n') !== -1

        if (!isMultiLine) {
          // ---- 仅当前一行 ----
          const lineStart = value.lastIndexOf('\n', start) + 1
          const nl = value.indexOf('\n', start)
          const lineEnd = nl === -1 ? value.length : nl

          const removeCount = countLeadingSpaces(value.slice(lineStart, lineEnd))
          if (removeCount === 0) return

          //删除行首 removeCount 个空格，其余字符（含剩余空格）位置不变
          this.currentContent = value.slice(0, lineStart) + value.slice(lineStart + removeCount, lineEnd) + value.slice(lineEnd)

          // 光标/选区随删除的前导空格前移，但不越过行首
          const mapPos = p => Math.max(0, p - removeCount)
          this.$nextTick(() => {
            el.selectionStart = lineStart + mapPos(start - lineStart)
            el.selectionEnd = lineStart + mapPos(end - lineStart)
          })
          this.ifChange()
          return
        }

        // ---- 多行：先算对齐到整行的范围（逻辑同缩进） ----
        let blockStart = value.lastIndexOf('\n', start) + 1
        let blockEnd = end
        if (blockEnd > 0 && value[blockEnd - 1] === '\n') {
          blockEnd = blockEnd - 1
        }
        const blockNl = value.indexOf('\n', blockEnd)
        blockEnd = blockNl === -1 ? value.length : blockNl

        // 极端情况（如只选中了换行符）直接忽略
        if (blockEnd <= blockStart) return

        const block = value.slice(blockStart, blockEnd)
        const out = block.split('\n').map(line => line.slice(countLeadingSpaces(line))).join('\n')

        // 没有任何一行有可删空格则不改动
        if (out === block) return

        this.currentContent = value.slice(0, blockStart) + out + value.slice(blockEnd)

        // 保持整块处于选中状态，方便连续按 Shift+Tab 减少缩进
        this.$nextTick(() => {
          el.selectionStart = blockStart
          el.selectionEnd = blockStart + out.length
        })
        this.ifChange()
      },


      // 改为直接收 item：列表已拆成 pinnedList / normalList 两组，
      // 下标不再对应 this.list，按下标取会取错笔记
      changeCurrent(item) {

        console.log(item)

        this.saveAble = false
        this.currentNoteId = item.note_id
        this.currentContent = item.content
        this.currentIsPinned = Number(item.is_pinned) === 1

      },

      getList() {
        let that = this
        $.get('/note/list', {}, function(res) {
          console.log(res)

          that.list = res.data
        })
      },

      save() {

        if (!this.saveAble) return

        let that = this

        $.post('/note/save', {
          note_id: this.currentNoteId,
          content: this.currentContent
        }, function(res) {
          // alert(333)
          console.log(res)
          if (res.code === 200) {
            that.currentNoteId = res.data.note_id
            that.getList()
            that.saveAble = false
            layer.msg('已保存')
          }
        })
      }
    }

  }).mount('#app')
</script>

</html>