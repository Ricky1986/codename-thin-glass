<!DOCTYPE html>
<html lang="zh-CN" dark="true">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile</title>

  <style>
    :root {
      color-scheme: dark;

      --bg: #000;
      --card: #121214;
      --raise: #232329;
      --line: #26262b;
      --line-2: #34343c;

      --ink: #ededf0;
      --ink-2: #a6a6af;
      --ink-3: #8a8a93;

      --accent: #2174ff;
      --accent-ink: #6aa8ff;
      --accent-soft: rgba(33, 116, 255, .22);
    }

    html {
      background: var(--bg);
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue",
        Arial, "PingFang SC", "Microsoft YaHei", sans-serif;
      font-size: 14px;
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }

    ::selection {
      background: var(--accent-soft);
    }

    .wrap {
      max-width: 900px;
      margin: 0 auto;
      padding: 10px;
    }

    /* ---------- 卡片 ---------- */
    .panel {
      position: relative;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 6px;
      box-shadow: 0 1px 2px rgba(0, 0, 0, .6);
    }

    .panel + .panel,
    .panel + .tabs {
      margin-top: 10px;
    }

    .card + .card {
      margin-top: 10px;
    }

    .card-hd {
      padding: 12px 16px;
      border-bottom: 1px solid var(--line);
      font-weight: 600;
      color: var(--ink);
    }

    .card-bd {
      padding: 16px;
    }

    /* ---------- 资料头 ---------- */
    .profile {
      padding: 15px 32px;
    }

    .dist-id {
      position: absolute;
      right: 8px;
      top: 8px;
      color: var(--ink-3);
      font-size: 13px;
    }

    .name {
      font-size: 30px;
      font-weight: 500;
      line-height: 1.3;
      color: var(--ink);
    }

    .headline {
      margin-bottom: 10px;
      color: var(--ink-2);
    }

    .headline .org {
      margin-left: 8px;
    }

    .tags {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    .tag {
      padding: 1px 9px;
      border: 1px solid var(--line-2);
      border-radius: 999px;
      background: var(--raise);
      color: #c9c9d1;
      font-size: 12px;
      line-height: 18px;
    }

    /* ---------- tabs ---------- */
    .tabs-nav {
      display: flex;
      overflow-x: auto;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 6px;
      margin: 0;
      padding: 0 8px;
      scrollbar-width: thin;
    }

    .tab {
      flex: 0 0 auto;
      padding: 12px 18px;
      border: 0;
      border-bottom: 2px solid transparent;
      background: none;
      color: var(--ink-2);
      font: inherit;
      cursor: pointer;
      white-space: nowrap;
      transition: color .15s ease;
    }

    .tab:hover {
      color: var(--ink);
    }

    .tab[aria-selected="true"] {
      border-bottom-color: var(--accent);
      color: var(--ink);
    }

    .tab em {
      margin-left: 4px;
      color: var(--ink-3);
      font-style: normal;
      font-size: 12px;
    }

    .tab[aria-selected="true"] em {
      color: var(--accent-ink);
    }

    .tabs-body {
      margin-top: 10px;
    }

    .tab-panel[hidden] {
      display: none;
    }

    .tab-panel:focus-visible {
      outline: 2px solid var(--accent-ink);
      outline-offset: 2px;
    }

    /* ---------- 列表类内容 ---------- */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 10px;
      align-items: start;
    }

    .grid > .span-all {
      grid-column: 1 / -1;
    }

    /* 栅格内的卡片由 gap 控制间距，抵消 .card + .card 的 margin */
    .grid > .card {
      margin-top: 0;
    }

    .feed {
      max-width: 560px;
    }

    .post-meta {
      margin: 0 0 4px;
    }

    .post-meta .mail {
      color: var(--ink-3);
    }

    .post-time {
      color: var(--ink-3);
      margin: 0 0 8px;
    }

    .post-text {
      margin: 0;
      color: var(--ink);
    }

    .entry {
      margin-bottom: 20px;
    }

    .entry:last-child {
      margin-bottom: 0;
    }

    .entry .title,
    .entry .school {
      font-weight: 900;
      color: var(--ink);
    }

    .entry .sub {
      color: var(--ink-2);
    }

    .entry .desc {
      margin-top: 2px;
    }

    .count {
      font-size: 20px;
      font-weight: 600;
      color: var(--accent-ink);
    }
  </style>
</head>

<body>

  <div class="wrap">

    <!-- 资料头 -->
    <section class="panel profile">
      <div class="dist-id">分布式ID: 9428658@qq.com</div>

      <div class="name">张里琦</div>
      <div class="headline">
        业务拓展专员
        <span class="org">可类云</span>
      </div>
      <div class="tags">
        <span class="tag">40岁</span>
        <span class="tag">北京城市学院</span>
        <span class="tag">获赞: 222</span>
      </div>

      <!-- 做汉堡，送餐，做咖啡，写代码，装软件 -->
    </section>

    <!-- tabs -->
    <div class="tabs" id="profile-tabs">
      <div class="tabs-nav" role="tablist" aria-label="个人主页">
        <button class="tab" role="tab" id="tab-btn-info" aria-controls="tab-info" aria-selected="true">资料</button>
        <button class="tab" role="tab" id="tab-btn-feed" aria-controls="tab-feed" aria-selected="false" tabindex="-1">动态 <em>19</em></button>
        <button class="tab" role="tab" id="tab-btn-liked" aria-controls="tab-liked" aria-selected="false" tabindex="-1">喜欢 <em>2802</em></button>
        <button class="tab" role="tab" id="tab-btn-music" aria-controls="tab-music" aria-selected="false" tabindex="-1">听歌 <em>0</em></button>
      </div>

      <div class="tabs-body">

        <!-- 资料 -->
        <section class="tab-panel" id="tab-info" role="tabpanel" aria-labelledby="tab-btn-info" tabindex="0">
          <div class="grid">

            <div class="card panel span-all">
              <div class="card-hd">主要工作经历</div>
              <div class="card-bd">

                <div class="entry">
                  <div class="title">业务拓展专员</div>
                  <!-- <div class="title">Business Development Specialist</div> -->
                  <div class="sub">可类云</div>
                  <div class="sub">2025年1月 至今 · 1年9个月</div>
                  <div class="desc">
                    - 观察员, 行政与核心业务, 契约研究
                    <!-- 设计产品规则(architect), 交付 -->
                  </div>
                </div>

                <div class="entry">
                  <div class="title">软件交付工程师</div>
                  <div class="sub">北京南天软件有限公司</div>
                  <div class="sub">2021年11月 - 2024年12月 · 3年2个月</div>
                  <div class="desc">
                    - 安装软件<br>
                    - 编写后台页面
                  </div>
                </div>

                <div class="entry">
                  <div class="title">技术员</div>
                  <div class="sub">北京灵通经济咨询有限公司</div>
                  <div class="sub">2020年9月 - 2021年8月 · 1年</div>
                  <div class="desc">
                    - 做网站<br>
                    - 运维网站
                  </div>
                </div>

                <div class="entry">
                  <div class="title">PHP程序员</div>
                  <div class="sub">北京梦创义科技有限公司</div>
                  <div class="sub">2019年9月 - 2020年5月 · 9个月</div>
                  <div class="desc">
                    - 做网站, 这是外包公司
                  </div>
                </div>

                <div class="entry">
                  <div class="title">机票操作员</div>
                  <div class="sub">北京言信航空服务有限公司</div>
                  <div class="sub">2018年4月 - 2018年12月 · 9个月</div>
                  <div class="desc">
                    - 预订机票
                  </div>
                </div>

                <div class="entry">
                  <div class="title">Shift Supervisor</div>
                  <div class="sub">星巴克</div>
                  <div class="sub">2016年7月 - 2017年9月 · 1年3个月</div>
                  <div class="desc">
                    - 点单、做咖啡
                  </div>
                </div>

                <div class="entry">
                  <div class="title">Senior Barista</div>
                  <div class="sub">Costa Coffee</div>
                  <div class="sub">2015年4月 - 2016年5月 · 1年2个月</div>
                  <div class="desc">
                    - 做咖啡
                  </div>
                </div>

                <div class="entry">
                  <div class="title">外勤</div>
                  <div class="sub">江河国际旅行社有限公司</div>
                  <div class="sub">2012年7月 - 2014年11月 · 2年5个月</div>
                  <div class="desc">
                    - 送票、订机票
                  </div>
                </div>

                <div class="entry">
                  <div class="title">星级训练员</div>
                  <div class="sub">肯德基</div>
                  <div class="sub">2007年12月 - 2012年3月 · 4年4个月</div>
                  <div class="desc">
                    - 做饮料、送餐
                  </div>
                </div>

              </div>
            </div>

            <div class="card panel">
              <div class="card-hd">教育经历</div>
              <div class="card-bd">
                <div class="entry">
                  <div class="school">北京城市学院</div>
                  <div class="sub">软件工程 本科</div>
                  <div class="sub">2004年 - 2009年</div>
                </div>
                <div class="entry">
                  <div class="school">延庆县第一中学</div>
                  <div class="sub">高中</div>
                  <div class="sub">2001年 - 2004年</div>
                </div>
                <div class="entry">
                  <div class="school">延庆县第二中学</div>
                  <div class="sub">初中</div>
                  <div class="sub">1998年 - 2001年</div>
                </div>
                <div class="entry">
                  <div class="school">延庆县第三小学</div>
                  <div class="sub">小学</div>
                  <div class="sub">1992年 - 1998年</div>
                </div>
              </div>
            </div>

            <div class="card panel">
              <div class="card-hd">居住历史</div>
              <div class="card-bd">
                <div class="entry">
                  <div class="school">西三旗街道·北京</div>
                  <div class="sub">2004年 至今 · 22年</div>
                </div>
                <div class="entry">
                  <div class="school">延庆镇·北京</div>
                  <div class="sub">1986年 - 2004年 · 18年</div>
                </div>
              </div>
            </div>

          </div>
        </section>

        <!-- 动态 -->
        <section class="tab-panel" id="tab-feed" role="tabpanel" aria-labelledby="tab-btn-feed" tabindex="0" hidden>
          <div class="feed">
            <div class="card panel">
              <div class="card-bd">
                <p class="post-meta">
                  <span>张里琦</span>
                  <span class="mail">(9428658@qq.com)</span>
                </p>
                <p class="post-time">2024-1-30 13:28</p>
                <p class="post-text">这是啥呀, 这也太香了</p>
              </div>
            </div>
          </div>
        </section>

        <!-- 喜欢 -->
        <section class="tab-panel" id="tab-liked" role="tabpanel" aria-labelledby="tab-btn-liked" tabindex="0" hidden>
          <div class="card panel">
            <div class="card-hd">喜欢的歌</div>
            <div class="card-bd">
              <span class="count">22</span> 首
            </div>
          </div>
        </section>

        <!-- 听歌 -->
        <section class="tab-panel" id="tab-music" role="tabpanel" aria-labelledby="tab-btn-music" tabindex="0" hidden>
          <div class="grid">
            <div class="card panel">
              <div class="card-hd">7天听歌榜</div>
              <div class="card-bd">
                <span class="count">22</span> 首
              </div>
            </div>

            <div class="card panel">
              <div class="card-hd">累计听歌榜</div>
              <div class="card-bd">
                <span class="count">2222</span> 首
              </div>
            </div>
          </div>
        </section>

      </div>
    </div>

  </div>

  <script>
    (function() {
      var root = document.getElementById('profile-tabs');
      if (!root) return;

      var tabs = Array.prototype.slice.call(root.querySelectorAll('.tab'));

      function select(tab) {
        tabs.forEach(function(item) {
          var on = item === tab;
          item.setAttribute('aria-selected', on ? 'true' : 'false');
          item.tabIndex = on ? 0 : -1;

          var panel = document.getElementById(item.getAttribute('aria-controls'));
          if (panel) panel.hidden = !on;
        });
      }

      root.querySelector('.tabs-nav').addEventListener('click', function(e) {
        var tab = e.target.closest('.tab');
        if (tab) select(tab);
      });

      // 左右方向键切换
      root.querySelector('.tabs-nav').addEventListener('keydown', function(e) {
        var step = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!step) return;

        var i = tabs.indexOf(document.activeElement);
        if (i < 0) return;
        e.preventDefault();

        var next = tabs[(i + step + tabs.length) % tabs.length];
        select(next);
        next.focus();
      });
    })();
  </script>

</body>

</html>
