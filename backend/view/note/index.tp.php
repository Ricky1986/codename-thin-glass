<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">

  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
    body {
      background: #000;
      color: #fff;
    }

    .pad {
      display: flex;
    }

    .list {
      /* height: 400px; */
      height: calc(100vh - 30px);
      overflow-y: auto;
      overflow-x: hidden;
      text-overflow: ellipsis;
    }

    .item {
      border: 1px solid grey;
      height: 90px;
      width: 300px;
      border-radius: 5px;
      padding: 5px;
      cursor: pointer;
      margin: 5px;
    }

    .bar {
      font-size: 12px;
      color: grey;
      display: flex;
      flex-direction: row;
      justify-content: space-between;
    }

    .list-content {
      overflow: hidden;
      width: 100%;
    }

    .note-line-one {
      font-size: 16px;
      font-weight: 600;
      color: #fff;
      line-height: 1.6;
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .note-line-two {
      font-size: 14px;
      color: #888;
      line-height: 1.6;
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .test {
      width: 20px;
      height: 20px;
      overflow: hidden;
    }

    #content {
      width: calc(100vw - 400px);
      height: calc(100vh - 80px);
      background: #000;
      color: #fff;
      font-size: 14px;
      line-height: 1.8;
      padding: 15px;
    }

    .currentItem {
      background: rgba(255, 255, 255, .3);
    }

    .right-bar {
      display: flex;
      flex-direction: row;
      justify-content: space-between;
    }

    .right-bar-right {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .detail-first-line {
      color: #fff;
      font-size: 16px;
      font-weight: 600;
      margin-left: 16px;
      max-width: 400px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  </style>
</head>

<body id="app">


  <div class="pad">
    <div class="list">


      <!-- item 开始 -->
      <div v-for="(item,k) in list" :key="k" @click="changeCurrent(k)" class="item" :class="{'currentItem' : item.note_id===currentNoteId}">
        <div class="bar">
          <span>
            {{ date('Y-m-d H:i:s', item.created_time) }}
          </span>

          <span v-if="item.is_pinned">
            已置顶
          </span>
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
      }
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
        currentIsPinned = false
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


      changeCurrent(key) {
        let currentItem = this.list[key]

        console.log(currentItem)

        this.saveAble = false
        this.currentNoteId = currentItem.note_id
        this.currentContent = currentItem.content
        this.currentIsPinned = currentItem.is_pinned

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