<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
</head>

<body>
  <div id="app" style="padding:20px">

    <h2>{{ namo }}</h2>

    <a :href="'/wiki/edit?namo=' + namo" class="layui-btn">编辑</a>

    <article v-html="nl2br(content)">
   
    </article>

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

      nl2br(str) {
        return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1<br>$2');
      },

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
      }
    }

  }).mount('#app')
</script>

</html>