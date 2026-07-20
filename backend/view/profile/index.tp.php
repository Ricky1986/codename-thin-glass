<!DOCTYPE html>
<html lang="zh-CN" dark="true">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile</title>
  <link href="//static.class4ever.com/layui/v2.11.0/css/layui.css" rel="stylesheet">
  
  <style>
    html {
      background: grey;
    }

    /* body {
      --font-family-sans: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Ubuntu, Oxygen, Cantarell, "Fira Sans", "Droid Sans", "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
      --font-family-display: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Ubuntu, Oxygen, Cantarell, "Fira Sans", "Droid Sans", "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
      --font-family-code: ui-monospace, "SF Mono", Menlo, "Cascadia Mono", "Segoe UI Mono", "Roboto Mono", "Ubuntu Monospace", "Oxygen Mono", "Source Code Pro", "Fira Mono", "Droid Sans Mono", Monaco, "Courier New", monospace;
    } */


    body {
      font-family: none;
    }

    #dist-id {
      position: absolute;
      right: 5px;
      top: 5px;
      color: rgba(0, 0, 0, .4);
    }
  </style>
  <script src="//static.class4ever.com/layui/v2.11.0/layui.js"></script>

</head>

<body>


  <div>


    <div class="layui-panel layui-col-md9" style="margin:10px">
      <div id="dist-id">
        <span class="layui-badge layui-bg-black">分布式ID: 9428658@qq.com</span>
      </div>

      <div style="padding: 15px 0 15px 32px;">
        <span style="font-size:30px;font-weight: 500;">张里琦</span>
      </div>
      <div style="margin:0 30px 10px">
        业务拓展专员

        可类云
      </div>
      <div class="id">
        <span class="layui-badge layui-bg-black">40岁</span>
        <span class="layui-badge layui-bg-black">北京城市学院</span>
        <span class="layui-badge layui-bg-black">获赞: 222</span>
      </div>

      <div class="id">
        <!-- 做汉堡，送餐，做咖啡，写代码，装软件 -->
      </div>


    </div>



    <div id="demoTabs2"></div>


    <!-- 工作经历 -->
    <div class="layui-col-md6" style="padding:10px;">


      <div class="layui-card">
        <div class="layui-card-body">
          <p>
          <p>
            <span>张里琦</span>
            <span style="color:grey;">(9428658@qq.com)</span>
          </p>
          <p>2024-1-30 13:28</p>
          <p>这是啥呀, 这也太香了</p>
          </p>
        </div>
      </div>



    </div>


    <div class="layui-col-md3" style="margin:10px;">




      <div class="layui-card">
        <div class="layui-card-header">主要工作经历</div>
        <div class="layui-card-body">
          <div class="job">
            <div class="title">业务拓展专员</div>
            <!-- <div class="title">Business Development Specialist</div> -->
            <div>可类云</div>
            <div>2025年1月 至今 · 1年7个月</div>
            <div>
                - BD和杂务, 核心业务落地, 契约研究 
                <!-- 设计产品规则(architect), 交付 -->
            </div>
          </div>

          <div class="job">
            <div class="title">软件交付工程师</div>
            <div>北京南天软件有限公司</div>
            <div>2021年11月 - 2024年12月 · 3年2个月</div>
            <div>
              - 安装软件<br>
              - 编写后台页面
            </div>
          </div>

          <div class="job">
            <div class="title">技术员</div>
            <div>北京灵通经济咨询有限公司</div>
            <div>2020年9月 - 2021年8月 · 1年</div>
            <div>
              - 做网站<br>
              - 运维网站
            </div>
          </div>

          <div class="job">
            <div class="title">PHP程序员</div>
            <div>北京梦创义科技有限公司</div>
            <div>2019年9月 - 2020年5月 · 9个月</div>
            <div>
              - 做网站, 这是外包公司
            </div>
          </div>

          <div class="job">
            <div class="title">机票操作员</div>
            <div>北京言信航空服务有限公司</div>
            <div>2018年4月 - 2018年12月 · 9个月</div>
            <div>
              - 预订机票
            </div>
          </div>

          <div class="job">
            <div class="title">Shift Supervisor</div>
            <div>星巴克</div>
            <div>2016年7月 - 2017年9月 · 1年3个月</div>
            <div>
              - 点单、做咖啡
            </div>
          </div>

          <div class="job">
            <div class="title">Senior Barista</div>
            <div>Costa Coffee</div>
            <div>2015年4月 - 2016年5月 · 1年2个月</div>
            <div>
              - 做咖啡
            </div>
          </div>

          <div class="job">
            <div class="title">外勤</div>
            <div>江河国际旅行社有限公司</div>
            <div>2012年7月 - 2014年11月 · 2年5个月</div>
            <div>
              - 送票、订机票
            </div>
          </div>

          <div class="job">
            <div class="title">星级训练员</div>
            <div>肯德基</div>
            <div>2007年12月 - 2012年3月 · 4年4个月</div>
            <div>
              - 做饮料、送餐
            </div>
          </div>
        </div>
      </div>

      <div class="layui-card">
        <div class="layui-card-header">教育经历</div>
        <div class="layui-card-body">
          <div class="edu">
            <div class="school">北京城市学院</div>
            <div>软件工程 本科</div>
            <div>2004年 - 2009年</div>
          </div>
          <div class="edu">
            <div class="school">延庆县第一中学</div>
            <div>高中</div>
            <div>2001年 - 2004年</div>
          </div>
          <div class="edu">
            <div class="school">延庆县第二中学</div>
            <div>初中</div>
            <div>1998年 - 2001年</div>
          </div>
          <div class="edu">
            <div class="school">延庆县第三小学</div>
            <div>小学</div>
            <div>1992年 - 1998年</div>
          </div>
        </div>
      </div>

      <div class="layui-card">
        <div class="layui-card-header">居住历史</div>
        <div class="layui-card-body">
          <div class="edu">
            <div class="school">西三旗街道·北京</div>
            <div>2004年 至今·22年</div>
          </div>
          <div class="edu">
            <div class="school">延庆镇·北京</div>
            <div>1986年 - 2004年·18年</div>
          </div>

        </div>
      </div>


      <div class="layui-card">
        <div class="layui-card-header">7天听歌榜</div>
        <div class="layui-card-body">
          22首
        </div>
      </div>

      <div class="layui-card">
        <div class="layui-card-header">累计听歌榜</div>
        <div class="layui-card-body">
          2222首
        </div>
      </div>

      <div class="layui-card">
        <div class="layui-card-header">喜欢的歌</div>
        <div class="layui-card-body">
          22首
        </div>
      </div>
    </div>



  </div>




</body>
<style>
  .title,
  .school {
    font-weight: 900;
  }

  .job,
  .edu {
    margin: 20px;
  }

  .id {
    margin: 10px 10px 10px 30px;
  }
</style>

<script>
  layui.use(function() {
    var tabs = layui.tabs;
    // 方法渲染
    tabs.render({
      elem: '#demoTabs2',
      header: [{
          title: '动态 19'
        },
        {
          title: '喜欢 2802'
        },
        {
          title: '听歌 0'
        },
        {
          title: '资料'
        },
      ],
      body: [{
          content: 'Tab content 1'
        },
        {
          content: 'Tab content 2'
        },
        {
          content: 'Tab content 3'
        }
      ],
      // index: 1, // 初始选中项
      // className: 'layui-tabs-card',
      // closable: true
    });
  });
</script>

</html>