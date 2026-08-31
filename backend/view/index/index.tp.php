<!DOCTYPE html>
<html dark="true">

<head>
  <meta charset="utf-8">
  <script>
    // 未登录（localStorage 无 access_token）则跳转到登录页
    if (!localStorage.getItem('access_token')) {
      window.location.href = '/login';
    }
  </script>
  <title>可类云 控制台</title>
  <meta name="renderer" content="webkit">
  <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.11.0/css/layui.css">

  <style>
    :root {
      --sitebar_width: 160px;
      --bg-color: #000;
      --headerx-height: 56px;
    }


    .layui-body,
    .layui-side {
      top: var(--headerx-height) !important;
    }

    .title-22 {
      color: grey
    }

    #xxx {
      width: calc(100vw - var(--sitebar_width));
      height: calc(100vh - var(--headerx-height));
      border: 0;
    }

    .layui-layout-admin .layui-side,
    .layui-layout-admin .layui-logo {
      width: var(--sitebar_width);
      font-size: 20px;
      font-weight: 500;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
    }

    .layui-body,
    .layui-layout-left {
      left: var(--sitebar_width);
    }

    body {
      overflow: hidden;
    }


    .layui-nav .layui-nav-item a,
    .aaa {
      text-align: left;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
      font-size: 16px !important;
      padding-left: 10px;
    }

    .layui-nav .layui-nav-item a .icon {
      font-size: 20px;
      margin-right: 10px;
      /* margin-left: 5px; */
    }

    .layui-bg-black {
      background-color: var(--bg-color) !important;
    }


    .layui-header {
      background-color: var(--bg-color) !important;
      height: var(--headerx-height);
    }

    .layui-this>a,
    .layui-this>a:hover {
      background-color: #2174ff !important;
    }

    .aaa {
      display: flex;
      flex-direction: row;
      align-items: center;
      margin-top: 10px;
      display: flex;
      border: 0px solid red;
      width: 100px;
      color: rgba(255, 255, 255, .9);
      line-height: 25px;
      text-wrap: nowrap;
    }

    .layui-nav-left {
      /* border: 1px solid red; */
      width: calc(var(--sitebar_width) - 6px) !important;
    }

    .btn-upload {
      display: flex;
      /* border: 1px solid red; */
      flex-direction: column;
      height: var(--headerx-height);
      align-items: center;
      justify-content: start;
      margin-right: 15px;
      cursor: pointer;
      color: rgba(255, 255, 255, .7);
    }

    .btn-upload:hover {
      color: #fff;
    }

    .btn-upload i {
      font-size: 20px;
      line-height: 25px;
      margin-top: 8px;
    }

    .btn-upload span {
      margin-top: -3px;
      line-height: 20px;
      font-size: 10px;
    }

    .layui-layout-right .layui-nav-bar {
      display: none;
    }
  </style>
  <link rel="stylesheet" href="https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/client-entry~6.a07058c2.css">
  <link rel="stylesheet" href="//static.class4ever.com/font-awesome/v5.15.2/css/all.min.css">


</head>

<body>
  <div class="layui-layout layui-layout-admin">
    <header class="layui-header">

      <!-- logo -->
      <div class="layui-logo layui-hide-xs layui-bg-black">
        可类云
        <!-- ClayCMS -->
        <!-- 亚萨网盘 -->
      </div>

      <!-- /logo -->


      <div class="layui-nav layui-layout-left" style="height:100%;padding:7px;width:calc(100% - 600px);border:0px solid red;display:flex;">

        <a class="aaa" href="#">
          <i class="fas fa-bars" style="font-size:17px;margin-right:13px"></i>
          控制台
        </a>

        <!-- 搜索框 -->
        <div style="margin:0 auto;border:0px solid yellow;width:600px;padding-left:200px">
          <div class="QSoEc32i r93Su0FH">
            <div class="zJtEQV6E sCTX2ddh fiCBehRA MHsbLvCs">
              <div class="e87TTjIw">
                <input class="st2xnJtZ YIde9aUh" data-e2e="searchbar-input" type="text" maxlength="100" placeholder="搜索歌谱、音频和视频" value="">
              </div>
              <div class="WZCQdK95"></div>
              <button class="JMEzcqbO Sg1meWK5" data-e2e="searchbar-button" type="button">
                <span style="font-size:18px">🔍️</span>
                <span class="btn-title">搜索</span>
              </button>
            </div>
          </div>
        </div>


      </div>


      <ul class="layui-nav layui-layout-right">
        <li class="layui-nav-item layui-hide layui-show-sm-inline-block">
          <!-- <button class="layui-btn layui-btn-sm">上传文件</button> -->


          <div class="btn-upload">
            <i class="layui-icon layui-icon-upload-drag"></i>
            <span>上传文件</span>
          </div>
          <!-- <button class="layui-btn layui-btn-sm layui-btn-danger">上传</button> -->

          <!-- <button class="layui-btn layui-btn-sm layui-btn-normal">全员</button> -->
          <!-- <button class="layui-btn layui-btn-sm">通知</button> -->

          <!-- <button class="layui-btn layui-btn-sm">站内信</button> -->
        </li>
        <li class="layui-nav-item layui-hide layui-show-sm-inline-block">
          <a href="javascript:;">

            <!-- Ricky C. -->
            张里琦
          </a>
          <dl class="layui-nav-child">
            <dd><a href="javascript:;" lay-on="test-more-stack">个人主页</a></dd>
            <dd><a href="javascript:;" onclick="localStorage.removeItem('access_token'); location.href='/login'">退出</a></dd>
          </dl>
        </li>
      </ul>

    </header>















    <div class="layui-side layui-bg-black">
      <div class="layui-side-scroll">
        <!-- 左侧导航区域（可配合layui已有的垂直导航） -->
        <ul class="layui-nav layui-nav-tree layui-bg-black layui-nav-left" lay-filter="test">
          <li class="layui-nav-item layui-this">
            <a href="/home" target="xxx">
              <span class="icon">🏠️</span>首页
            </a>
          </li>
          <li class="layui-nav-item">
            <a href="/1.html" target="xxx"><span class="icon">📽️</span>视频</a>
          </li>
          <li class="layui-nav-item">
            <a href="/file.html" target="xxx"><span class="icon">🗄️</span>文件管理</a>
          </li>




          <li class="layui-nav-item">
            <a href="http://localhost:3000" target="xxx"><span class="icon">🏪</span>NFT 市场</a>
          </li>
          <li class="layui-nav-item">
            <a href="http://localhost:4000" target="xxx"><span class="icon">🚀</span>LaunchPad</a>
          </li>
          <li class="layui-nav-item">
            <a href="/workspace" target="xxx"><span class="icon">🗂️</span>工作空间</a>
          </li>
          <li class="layui-nav-item">
            <a href="http://localhost:5010" target="xxx"><span class="icon">👨‍💼</span>投票吧</a>
          </li>
          <li class="layui-nav-item">
            <a href="/manage" target="xxx"><span class="icon">💻️</span>站点管理</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">📒</span>笔记</a>
          </li>

          <li class="layui-nav-item">
            <a href="/se" target="xxx"><span class="icon">🆑</span>可类云SE</a>
          </li>
          <li class="layui-nav-item">
            <a href="/snake" target="xxx"><span class="icon">🐍</span>贪吃蛇</a>
          </li>
          <li class="layui-nav-item">
            <a href="/qrcode" target="xxx"><span class="icon">📱</span>二维码</a>
          </li>
          <li class="layui-nav-item">
            <a href="/pccolor" target="xxx"><span class="icon">🎨</span>电脑变色</a>
          </li>


          <!-- 
          暂不提供的功能


        

          

            <li class="layui-nav-item">
            <a href="http://web3.dev.class4ever.com/" target="xxx"><span class="icon">⭐️</span>我的收藏</a>
          </li>
          
          <li class="layui-nav-item">
            <a href="/adworkspacemin" target="xxx"><span class="icon">🗂️</span>工作空间</a>
          </li>

          <li class="layui-nav-item">
            <a href="/wiki" target="xxx"><span class="icon">📖</span>知识库</a>
          </li>


       

          <li class="layui-nav-item">
            <a href="/audio" target="xxx"><span class="icon">🎼</span>音频</a>
          </li>

          <li class="layui-nav-item">
            <a href="/docs" target="xxx"><span class="icon">📄</span>文档</a>
          </li>

          <li class="layui-nav-item">
            <a href="/photos" target="xxx"><span class="icon">🖼️</span>相册</a>
          </li> 
          -->



        </ul>


      </div>
    </div>
    <div class="layui-body" style="background:#000;">
      <iframe src="/home" id="xxx" name="xxx" style="border-radius: 0px;"></iframe>
    </div>

  </div>

  <script src="//static.class4ever.com/layui/v2.11.0/layui.js"></script>
  <script>
    //JS 
    layui.use(['element', 'layer', 'util'], function() {
      var element = layui.element;
      var layer = layui.layer;
      var util = layui.util;
      var $ = layui.$;

      //头部事件
      util.event('lay-header-event', {
        menuLeft: function(othis) { // 左侧菜单事件
          layer.msg('展开左侧菜单的操作', {
            icon: 0
          });
        },
        menuRight: function() { // 右侧菜单事件
          layer.open({
            type: 1,
            title: '更多',
            content: '<div style="padding: 15px;">处理右侧面板的操作</div>',
            area: ['260px', '100%'],
            offset: 'rt', // 右上角
            anim: 'slideLeft', // 从右侧抽屉滑出
            shadeClose: true,
            scrollbar: false
          });
        }
      });
    });
  </script>


  <script>
    layui.use(function() {
      var layer = layui.layer;
      var util = layui.util;
      var form = layui.form;
      var $ = layui.$;
      // 事件
      util.on('lay-on', {

        'test-more-stack': function() {
          var that = this;
          // 多窗口模式 + 层叠置顶 + Esc 关闭
          layer.open({
            type: 2,
            title: '张里琦',
            area: ['600px', '800px'],
            shade: 0,
            maxmin: true,
            offset: [ // 为了便于演示，此处采用随机坐标
              // Math.random() * ($(window).height() - 30),
              // Math.random() * ($(window).width() - 39)
              100, 500
            ],
            content: '/profile',
            yes: function() {
              $(that).click();
            },
            btn2: function() {
              layer.closeAll();
            },
            zIndex: layer.zIndex, // 重点 1 --- 初始设置当前最高层叠顺序，
            success: function(layero, index) {
              layer.setTop(layero); // 重点 2 --- 保持选中窗口置顶

              // 记录索引，以便按 esc 键关闭。事件见代码最末尾处。
              layer.escIndex = layer.escIndex || [];
              layer.escIndex.unshift(index);
              // 选中当前层时，将当前层索引放置在首位
              layero.on('mousedown', function() {
                var _index = layer.escIndex.indexOf(index);
                if (_index !== -1) {
                  layer.escIndex.splice(_index, 1); //删除原有索引
                }
                layer.escIndex.unshift(index); //将索引插入到数组首位
              });
            },
            end: function() {
              //更新索引
              if (typeof layer.escIndex === 'object') {
                layer.escIndex.splice(0, 1);
              }
            }
          });
        }
      });
    });
  </script>
</body>


</html>