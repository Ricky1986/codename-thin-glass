<!DOCTYPE html>
<html lang="zh-CN" dark="true">

<head dark="true">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link rel="stylesheet" href="//static.class4ever.com/layui/v2.6.4/css/layui.css">
  <script src="//static.class4ever.com/layui/v2.6.4/layui.js"></script>
  <script src="/static/js/qrcanvas.js"></script>
  <style>
    .layui-card {
      /* margin: 10px; */
      font-size: 15px;
    }

    .layui-card-header {
      font-size: 15px;
    }

    .as>div {
      border: 0px solid red;
      padding: 8px;
      height: calc(100vh - 16px);
      overflow: auto;
    }

    .x1 {
      border: 1px solid red;
    }

    .news-title {
      color: #fff;
      font-size: 14px;
      padding-bottom: 10px;
    }
  </style>

</head>

<body style="background: #000;padding:10px">


  <div class="as">
    <div class="layui-col-md4">

      <div class="layui-card">
        <div class="layui-card-header">
          动态
        </div>
        <div class="layui-card-body">

        </div>
      </div>

    </div>
    <div class="layui-col-md4">

      <div class="layui-card">
        <div class="layui-card-header">
          热门视频
        </div>
        <div class="layui-card-body">

        </div>
      </div>

    </div>
    <div class="layui-col-md2">

      <div class="layui-card">
        <div class="layui-card-header">
          热门音频
        </div>
        <div class="layui-card-body">
          <p>
            你的爱不离不弃
          </p>

          <p>
            如鹰展翅上腾
          </p>

          <p>
            一粒麦子
          </p>

          <p>
            恩典的记号
          </p>

          <p>
            只愿得着你
          </p>

          <p>
            活出爱
          </p>

          <p>
            抬起我的头
          </p>

          <p>
            陪我走过春夏秋冬
          </p>

          <p>
            十字架的传达者
          </p>

          <p>
            亲眼看见你
          </p>

          <p>
            我愿为你去
          </p>
        </div>
      </div>


      <div class="layui-card">
        <div class="layui-card-header">
          热门文档
        </div>
        <div class="layui-card-body">
          <p>
            你的爱不离不弃
          </p>

          <p>
            如鹰展翅上腾
          </p>

          <p>
            一粒麦子
          </p>

          <p>
            恩典的记号
          </p>

          <p>
            只愿得着你
          </p>

          <p>
            活出爱
          </p>

          <p>
            抬起我的头
          </p>

          <p>
            陪我走过春夏秋冬
          </p>

          <p>
            十字架的传达者
          </p>

          <p>
            亲眼看见你
          </p>

          <p>
            我愿为你去
          </p>
        </div>
      </div>

    </div>

    <div class="layui-col-md2">


      <div class="layui-card">
        <div class="layui-card-header">
          站点与安全
        </div>
        <div class="layui-card-body">
          <p>
            站点名: ClayCMS
          </p>
          <p>
            用户文件数: 22222
          </p>
          <p>
            用户文件占用: 141.3GB
          </p>
          <p>
            用户数: 22
          </p>
          <hr>


          <p>
            存储: 阿里云(公有云)
          </p>

          <p>
            PaaS 环境: 腾讯云(公有云)
          </p>

          <p>
            数据库: 腾讯云(公有云)
          </p>
          <p>
            交付: 可类云
          </p>
          <hr>
          <p>
            形态: 混合私有云
          </p>
          <p>
            安全等级: 普通
          </p>
        </div>
      </div>




      <div class="layui-card">
        <div class="layui-card-header">
          本站网址
        </div>
        <div class="layui-card-body">
          <p>
            <a href="<?php echo htmlspecialchars($siteUrl); ?>" target="_blank" style="color: #5fb878;">
              <?php echo htmlspecialchars($siteUrl); ?>
            </a>
          </p>
        </div>
      </div>


      <div class="layui-card">
        <div class="layui-card-header">
          本站二维码
        </div>
        <div class="layui-card-body" style="text-align: center;">
          <div id="qrcode" style="display: inline-block;"></div>
          <p style="margin-top: 8px;">
            <?php echo htmlspecialchars($siteUrl); ?>
          </p>
        </div>
      </div>





      <div class="layui-card">
        <div class="layui-card-header">
          活跃用户
        </div>
        <div class="layui-card-body">
          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>

          <p>
            张里琦 19:20:30
          </p>
        </div>
      </div>



    </div>



  </div>















  <script>
    var canvas = qrcanvas.qrcanvas({
      data: "<?php echo htmlspecialchars($siteUrl); ?>"
    });
    document.getElementById("qrcode").appendChild(canvas);
  </script>
</body>

</html>