<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
</head>

<body>
  <div id="app" style="padding:20px;">

    <input v-model="namo" class="layui-input"></input>

    <div>
      <button @click="save" class="layui-btn">保存</button>
      <button @click="xdelete" class="layui-btn layui-btn-danger">删除</button>
    </div>

    <textarea style="width:100%;height:500px" v-model="content"></textarea>

  </div>

</body>
<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  const app = Vue.createApp({
    data() {
      return {
        namo: '',
        content: '',
      }
    },
    mounted() {
      this.getDetail()
    },

    methods: {
      getDetail() {

        let that = this

        $.get('/wiki/getDetail', {
          namo: '<?= $namo ?>'
        }, function(res) {
          console.log(res)

          let data = res.data

          console.log(data)

          that.namo = data.namo
          that.content = data.content
        })
      },

      //保存
      save() {
        let that = this

        $.post('/wiki/save', {
          namo: this.namo,
          content: this.content,
        }, function(res) {
          console.log(res)

          if (res.code === 200) {
            window.location.href = '/wiki/detail?namo=' + that.namo

          } else {
            layer.msg(res.msg)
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
            window.location.href = '/wiki'
          } else {
            layer.msg(res.msg)
          }

        })
      }
    }

  }).mount('#app')
</script>

</html>