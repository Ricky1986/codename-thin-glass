<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>亚萨网盘 全员</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <style>
    body {
      background: #000;
      color: #fff;
    }

    #left {
      width: calc(100vw - 200px);
    }

    #right {
      width: 200px;
    }


    #panel {
      height: 100vh;
      width: 100vw;
      display: flex;
      flex-direction: row;
    }

    #user-list {
      height: calc(100vh - 20px);
      overflow: auto;
    }

    #user-title {
      height: 20px;
    }

    .user {
      height: 25px;
    }

    #msg-list {
      background: grey;
      height: calc(100vh - 200px);
    }

    #msg-box {
      height: 200px;
      /* padding: 10px; */
    }

    #msg-box-text {
      width: calc(100% - 20px);
      height: 130px;
      margin: 10px;
      background: #000;
      color: #fff;
    }

    #btn-send {
      float: right;
      width: 80px;
      margin-right: 10px;
    }
  </style>
</head>

<body id="app">

  <!-- panel -->
  <div id="panel">
    <div id="left">
      <div id="msg-list">
        1
      </div>
      <div id="msg-box">
        <textarea id="msg-box-text"></textarea>
        <div>
          <button class="layui-btn layui-btn-sm layui-btn-normal" id="btn-send">发送</button>
        </div>
      </div>
    </div>
    <div id="right">
      <div id="user-title">全员 39</div>

      <div id="user-list">
        <div class="user" v-for="(user,k) in users" :key="k">
          {{ user.name }}
        </div>
      </div>


    </div>
  </div>
  <!-- /panel -->


</body>
<script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
<script src="//static.class4ever.com/vuejs/v3.2.38/vue.global.prod.js"></script>
<script>
  const app = Vue.createApp({
    data() {
      return {
        users: [{
            name: '六一班张里琦'
          },
          {
            name: '安稳'
          },
          {
            name: '张超'
          }, {
            name: '安大宝'
          }, {
            name: '白莹'
          }, {
            name: '陈庆瑜'
          }, {
            name: '石毅'
          }, {
            name: '赫拉之女'
          }, {
            name: '几班的孙倩'
          }, {
            name: '空白人生'
          }, {
            name: '六(2)张志超'
          }, {
            name: '六(3)吴冰'
          }, {
            name: '六(1)谢志远'
          }, {
            name: '六(3)班吴腾飞'
          }, {
            name: '六1班郭丹丹'
          }, {
            name: '刘畅'
          }, {
            name: '李宏斌'
          }, {
            name: '郎建超'
          }, {
            name: '六年一班申泽'
          }, {
            name: '六三班池硕'
          }, {
            name: '郎小牛'
          }, {
            name: '卢燕'
          }, {
            name: '六一班高勇'
          }, {
            name: '鲁怡然'
          }, {
            name: '孟爽'
          }, {
            name: '孟伟男'
          }, {
            name: '乔珉'
          }, {
            name: '丘岳'
          }, {
            name: '三班?李晶'
          }, {
            name: '沈文娟'
          }, {
            name: '孙叶'
          }, {
            name: '喋血碟'
          }, {
            name: '天生丽质'
          }, {
            name: '王姿瑾'
          }, {
            name: 'ZD'
          }, {
            name: '张罕奇'
          }, {
            name: '张倩'
          }, {
            name: '张文琪'
          }, {
            name: '小丑鱼~'
          },
        ],
      }
    }
  }).mount('#app')
</script>

</html>