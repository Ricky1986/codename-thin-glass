<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.11.0/css/layui.css"></script>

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
      <textarea id="content" v-model="currentContent" @keyUp="ifChange" @keydown.tab.prevent="insertTab"></textarea>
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

      //按下 Tab 键时在光标处插入 6 个空格
      insertTab(event) {
        let el = event.target
        let start = el.selectionStart
        let end = el.selectionEnd
        let spaces = '      ' // 6 个空格

        this.currentContent = this.currentContent.substring(0, start) + spaces + this.currentContent.substring(end)

        this.$nextTick(() => {
          el.selectionStart = el.selectionEnd = start + spaces.length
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