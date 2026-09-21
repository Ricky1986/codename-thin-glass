<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>设备</title>
  <!-- 原来指向 /static/js/qrcanvas.js，该文件不存在(404)，二维码一直是空的；与 qrcode 页统一走 CDN -->
  <script src="//cdn.jsdelivr.net/npm/qrcanvas@3"></script>
  <style>
    /* 与 view/note/index.tp.php 共用一套 token，两页在同一个桌面里观感一致 */
    :root {
      color-scheme: dark;
      --bg: #0d1017;
      --panel: #12161f;
      --panel-2: #171c27;
      --panel-hover: #1c2230;
      --border: rgba(255, 255, 255, .07);
      --border-strong: rgba(255, 255, 255, .13);
      --text: #e8eaf0;
      --muted: #98a1b3;
      --faint: #646e82;
      --accent: #5b8def;
      --danger: #ff8a80;
      --radius: 10px;
      --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
      --mono: ui-monospace, "SF Mono", "Cascadia Code", Consolas, "Menlo", "Courier New", monospace;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      height: 100%;
    }

    body {
      margin: 0;
      padding: 14px;
      display: flex;
      flex-direction: column;
      font-family: var(--font);
      font-size: 14px;
      color: var(--text);
      -webkit-font-smoothing: antialiased;
      /* 由标签面板自己滚动，整页不出滚动条 */
      overflow: hidden;
      background:
        radial-gradient(1100px 600px at 90% -15%, rgba(91, 141, 239, .13), transparent 60%),
        radial-gradient(900px 520px at -10% 115%, rgba(123, 108, 246, .10), transparent 55%),
        var(--bg);
    }

    ::selection {
      background: rgba(91, 141, 239, .35);
    }

    /* ===== 标签栏 ===== */
    .tabs {
      flex: none;
      display: flex;
      gap: 4px;
      margin-bottom: 14px;
      border-bottom: 1px solid var(--border);
    }

    .tab {
      position: relative;
      padding: 8px 16px 11px;
      border: 0;
      border-radius: 8px 8px 0 0;
      background: transparent;
      font-family: inherit;
      font-size: 13px;
      color: var(--muted);
      cursor: pointer;
      transition: color .18s ease, background .18s ease;
    }

    .tab:hover {
      color: var(--text);
      background: var(--panel);
    }

    .tab:focus-visible {
      outline: 2px solid var(--accent);
      outline-offset: -2px;
    }

    .tab.active {
      font-weight: 600;
      color: var(--text);
    }

    /* 选中态下划线压住标签栏底边 */
    .tab.active::after {
      content: '';
      position: absolute;
      left: 12px;
      right: 12px;
      bottom: -1px;
      height: 2px;
      border-radius: 2px 2px 0 0;
      background: var(--accent);
    }

    /* ===== 面板 ===== */
    .panels {
      flex: 1;
      min-height: 0;
      overflow: hidden;
    }

    .panel {
      display: none;
      height: 100%;
      overflow-y: auto;
      padding-right: 2px;
    }

    .panel.active {
      display: block;
    }

    .panel::-webkit-scrollbar {
      width: 8px;
    }

    .panel::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .14);
      border-radius: 8px;
    }

    .panel::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, .24);
    }

    .panel::-webkit-scrollbar-track {
      background: transparent;
    }

    /* 卡片单列铺满，高度按内容走不互相拉平 */
    .grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      align-items: start;
      gap: 14px;
    }

    /* ===== 卡片 ===== */
    .card {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
    }

    .card-head {
      padding: 11px 14px;
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
      background: rgba(255, 255, 255, .02);
      border-bottom: 1px solid var(--border);
    }

    .card-body {
      padding: 12px 14px;
    }

    /* 列表行自带内边距，卡片主体收窄让 hover 块更宽 */
    .card-body.list {
      padding: 6px 8px;
    }

    .empty {
      margin: 0;
      padding: 56px 0;
      font-size: 13px;
      text-align: center;
      color: var(--faint);
    }

    /* ===== 列表行 ===== */
    .rows {
      display: flex;
      flex-direction: column;
    }

    .rows>* {
      padding: 7px 8px;
      font-size: 13px;
      color: var(--muted);
      border-radius: 6px;
      transition: background .18s ease, color .18s ease;
    }

    .rows>*:hover {
      background: var(--panel-hover);
      color: var(--text);
    }

    /* 活跃用户：名字靠左，时间靠右 */
    .user {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .user .name {
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      color: var(--text);
    }

    .user .time {
      flex: none;
      font-family: var(--mono);
      font-size: 12px;
      color: var(--faint);
      font-variant-numeric: tabular-nums;
    }

    /* ===== 键值行（站点与安全） ===== */
    .kv {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 10px;
      padding: 5px 0;
      font-size: 13px;
    }

    .kv>span {
      flex: none;
      color: var(--muted);
    }

    .kv>b {
      font-weight: 500;
      text-align: right;
      color: var(--text);
      font-variant-numeric: tabular-nums;
    }

    .divider {
      height: 1px;
      margin: 9px 0;
      background: var(--border);
    }

    /* ===== 网络（网址 + 二维码合并成一张卡） ===== */
    .net {
      display: flex;
      align-items: center;
      gap: 24px;
    }

    /* 网址占满剩余宽度，二维码保持原始尺寸不被压缩 */
    .net-info {
      flex: 1;
      min-width: 0;
    }

    .net-label {
      margin-bottom: 6px;
      font-size: 12px;
      color: var(--faint);
    }

    .link {
      font-size: 13px;
      color: var(--accent);
      text-decoration: none;
      word-break: break-all;
    }

    .link:hover {
      text-decoration: underline;
    }

    .qr {
      flex: none;
      text-align: center;
    }

    /* qrcanvas 生成的是白色底 canvas，保持白底以免扫不出来 */
    .qr #qrcode canvas {
      display: block;
      margin: 0 auto;
      border-radius: 6px;
    }

    /* ===== 窄屏 ===== */
    /* 卡片本身就是单列，这里只需要处理网络卡内部的并排 */
    @media (max-width: 860px) {
      .net {
        flex-direction: column;
        align-items: stretch;
        gap: 16px;
      }

      .net-info {
        text-align: center;
      }
    }
  </style>
</head>

<body>

  <div class="tabs">
    <button class="tab active" type="button" data-tab="home">首页</button>
    <button class="tab" type="button" data-tab="media">媒体</button>
  </div>

  <div class="panels">

    <div class="panel active" id="panel-home">
      <div class="grid">

        <div class="card">
          <div class="card-head">站点与安全</div>
          <div class="card-body">
            <div class="kv"><span>站点名</span><b>可类云</b></div>
            <div class="kv"><span>用户文件数</span><b>22222</b></div>
            <div class="kv"><span>用户文件占用</span><b>141.3GB</b></div>
            <div class="kv"><span>用户数</span><b>22</b></div>

            <div class="divider"></div>

            <div class="kv"><span>存储</span><b>阿里云(公有云)</b></div>
            <div class="kv"><span>PaaS 环境</span><b>腾讯云(公有云)</b></div>
            <div class="kv"><span>数据库</span><b>腾讯云(公有云)</b></div>
            <div class="kv"><span>交付</span><b>可类云</b></div>

            <div class="divider"></div>

            <div class="kv"><span>形态</span><b>混合私有云</b></div>
            <div class="kv"><span>安全等级</span><b>普通</b></div>
          </div>
        </div>

        <div class="card">
          <div class="card-head">网络</div>
          <div class="card-body">
            <div class="net">
              <div class="net-info">
                <div class="net-label">本站网址</div>
                <a class="link" href="<?php echo htmlspecialchars($siteUrl); ?>" target="_blank" rel="noopener">
                  <?php echo htmlspecialchars($siteUrl); ?>
                </a>
              </div>
              <div class="qr">
                <div id="qrcode"></div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <div class="panel" id="panel-media">
      <div class="grid">

        <div class="card">
          <div class="card-head">热门视频</div>
          <div class="card-body">
            <p class="empty">暂无视频</p>
          </div>
        </div>

        <div class="card">
          <div class="card-head">热门音频</div>
          <div class="card-body list">
            <div class="rows">
              <div>你的爱不离不弃</div>
              <div>如鹰展翅上腾</div>
              <div>一粒麦子</div>
              <div>恩典的记号</div>
              <div>只愿得着你</div>
              <div>活出爱</div>
              <div>抬起我的头</div>
              <div>陪我走过春夏秋冬</div>
              <div>十字架的传达者</div>
              <div>亲眼看见你</div>
              <div>我愿为你去</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-head">热门文档</div>
          <div class="card-body list">
            <div class="rows">
              <div>你的爱不离不弃</div>
              <div>如鹰展翅上腾</div>
              <div>一粒麦子</div>
              <div>恩典的记号</div>
              <div>只愿得着你</div>
              <div>活出爱</div>
              <div>抬起我的头</div>
              <div>陪我走过春夏秋冬</div>
              <div>十字架的传达者</div>
              <div>亲眼看见你</div>
              <div>我愿为你去</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-head">动态</div>
          <div class="card-body">
            <p class="empty">暂无动态</p>
          </div>
        </div>

        <div class="card">
          <div class="card-head">活跃用户</div>
          <div class="card-body list">
            <div class="rows">
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
              <div class="user"><span class="name">张里琦</span><span class="time">19:20:30</span></div>
            </div>
          </div>
        </div>

      </div>
    </div>

  </div>

  <script>
    var canvas = qrcanvas.qrcanvas({
      data: "<?php echo htmlspecialchars($siteUrl); ?>"
    });
    document.getElementById("qrcode").appendChild(canvas);

    // ===== 标签切换 =====
    var tabs = document.querySelectorAll('.tab');

    function selectTab(name) {
      for (var i = 0; i < tabs.length; i++) {
        var on = tabs[i].dataset.tab === name;
        tabs[i].classList.toggle('active', on);
        document.getElementById('panel-' + tabs[i].dataset.tab).classList.toggle('active', on);
      }
      // 桌面里的刷新按钮会重载 iframe，写进 hash 才能回到原来那一页。
      // 桌面的 iframe 带 sandbox，没有 allow-same-origin 时这个调用会抛错，忽略即可。
      try {
        history.replaceState(null, '', '#' + name);
      } catch (e) { }
    }

    for (var i = 0; i < tabs.length; i++) {
      tabs[i].addEventListener('click', function () {
        selectTab(this.dataset.tab);
      });
    }

    var initial = location.hash.slice(1);
    if (initial && document.getElementById('panel-' + initial)) selectTab(initial);
  </script>

</body>

</html>
