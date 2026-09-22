<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <style>
    .link {
      margin: 10px;
    }
  </style>
</head>


<body style="padding:50px">
  <h2>知识库</h2>

  <div>
    <a href="/wiki/edit" class="layui-btn">新建</a>
  </div>

  <div id="app">

    <div>
      <p v-for="(namo,k) in list" :key="k" class="link">
        <a :href="'/wiki/detail?namo=' + namo.name">
          {{ namo.name }}
        </a>
      </p>

    </div>
  </div>
</body>
<script src="//static.class4ever.com/vuejs/v3.0.2/vue.global.prod.js"></script>
<script src="//static.class4ever.com/jquery/jquery-3.6.0.min.js"></script>

<script>
  const app = Vue.createApp({
    data() {
      return {
        list: []
      }
    },
    mounted() {
      this.getList()
    },

    methods: {
      getList() {


        let that = this

        $.get('/wiki/list', {}, function(res) {
          console.log(res)

          that.list = res.data
        })
      }
    }

  }).mount('#app')
</script>

</html>