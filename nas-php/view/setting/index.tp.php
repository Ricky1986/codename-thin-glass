<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>设置</title>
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
      /* 标签由顶部横排改为左侧竖排，主轴跟着从纵向变横向 */
      flex-direction: row;
      gap: 14px;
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

    /* ===== 标签栏（左侧竖排） ===== */
    .tabs {
      flex: none;
      width: 140px;
      display: flex;
      flex-direction: column;
      gap: 4px;
      /* 选中指示条要压在这条分隔线上，改这个值记得同步 .tab.active::after 的 right */
      padding-right: 14px;
      border-right: 1px solid var(--border);
    }

    .tab {
      position: relative;
      padding: 9px 12px;
      border: 0;
      border-radius: 8px;
      background: transparent;
      font-family: inherit;
      font-size: 13px;
      text-align: left;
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

    /* 选中态指示条：竖排后由下划线变竖线，压在标签栏右侧的分隔线上 */
    .tab.active::after {
      content: '';
      position: absolute;
      top: 7px;
      bottom: 7px;
      /* 负的 padding-right 再加 1px，正好盖住分隔线本身 */
      right: -15px;
      width: 2px;
      border-radius: 2px;
      background: var(--accent);
    }

    /* ===== 面板 ===== */
    .panels {
      flex: 1;
      /* 横排后主轴是横向，不给 0 的话宽内容会把标签栏挤扁 */
      min-width: 0;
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
      /* 标签和地址排成一行。两边字号不同（12/13px），baseline 才对得齐 */
      display: flex;
      align-items: baseline;
      gap: 6px;
    }

    .net-label {
      /* 不许被地址挤窄换行，要换行的是地址那一侧 */
      flex: none;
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

    /* 二维码外框。内边距留在白底上而不是卡片底色上：这段白边同时充当扫码
       需要的静默区，边框也不会贴着码点 */
    .qr #qrcode {
      /* 窄屏下 .net 变成纵向 stretch，块级 div 会被拉满整行，白底就成了白条 */
      width: fit-content;
      margin: 0 auto;
      padding: 8px;
      background: #fff;
      border: 1px solid var(--border-strong);
      border-radius: 8px;
    }

    /* qrcanvas 生成的是白色底 canvas，保持白底以免扫不出来 */
    .qr #qrcode canvas {
      display: block;
      margin: 0 auto;
      border-radius: 4px;
    }

    /* 说明文字放在白框外面：白框的内边距要留作扫码静默区，塞进去会把底部
       那圈留白吃掉。居中由 .qr 的 text-align 继承下来 */
    .qr-hint {
      margin: 8px 0 0;
      font-size: 12px;
      color: var(--faint);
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
        /* .net-info 现在是 flex 容器，光靠 text-align 居中不了这一行，
           得再加 justify-content —— text-align 只作用于每项内部的文字 */
        justify-content: center;
        text-align: center;
      }
    }

    /* 桌面窗口最小可拉到 420px，那个宽度下左侧标签栏会把内容挤没，
       退回顶部横排（即本次改版前的样子） */
    @media (max-width: 640px) {
      body {
        flex-direction: column;
        gap: 0;
      }

      .tabs {
        flex-direction: row;
        width: auto;
        padding-right: 0;
        margin-bottom: 14px;
        border-right: 0;
        border-bottom: 1px solid var(--border);
      }

      .tab {
        padding: 8px 16px 11px;
        border-radius: 8px 8px 0 0;
        text-align: center;
      }

      .tab.active::after {
        top: auto;
        bottom: -1px;
        left: 12px;
        right: 12px;
        width: auto;
        height: 2px;
        border-radius: 2px 2px 0 0;
      }
    }

    /* ===== 站点管理表单 ===== */
    .field {
      margin-bottom: 16px;
    }

    .field:last-child {
      margin-bottom: 0;
    }

    .label {
      display: block;
      margin-bottom: 6px;
      font-size: 12px;
      color: var(--muted);
    }

    .ctl {
      width: 100%;
      height: 38px;
      padding: 0 12px;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      background: var(--panel-2);
      border: 1px solid var(--border);
      border-radius: 8px;
    }

    .ctl:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 2px rgba(91, 141, 239, .18);
    }

    .ctl::placeholder {
      color: var(--faint);
    }

    .form-row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }

    .form-row .grow {
      flex: 1 1 auto;
      min-width: 0;
    }

    .icon-box {
      position: relative;
      flex: 0 0 64px;
      width: 64px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      font-size: 12px;
      color: var(--faint);
      background: var(--panel-2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
    }

    .icon-box img {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .badge {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 2px 4px;
      font-size: 10px;
      line-height: 1.4;
      text-align: center;
      color: var(--muted);
      background: rgba(13, 16, 23, .82);
    }

    .badge.bad {
      color: var(--danger);
    }

    .hint {
      margin-top: 6px;
      font-size: 12px;
      color: var(--faint);
    }

    .hint code {
      font-family: var(--mono);
      color: var(--muted);
    }

    .bar {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 20px;
    }

    .btn-primary {
      height: 38px;
      padding: 0 20px;
      font-family: inherit;
      font-size: 14px;
      color: #fff;
      cursor: pointer;
      border: 0;
      border-radius: 8px;
      background: linear-gradient(135deg, #5b8def, #7b6cf6);
    }

    .btn-primary:disabled {
      cursor: not-allowed;
      opacity: .45;
    }

    .btn-ghost {
      flex: none;
      padding: 0;
      font-family: inherit;
      font-size: 12px;
      color: var(--accent);
      cursor: pointer;
      background: none;
      border: 0;
    }

    .btn-ghost:hover {
      text-decoration: underline;
    }

    /* 要显式写：UA 的 [hidden] 是 display:none，但本类若将来加了 display
       就会把它压掉，这里先钉死 */
    .btn-ghost[hidden] {
      display: none;
    }

    .notice {
      font-size: 12px;
      color: var(--muted);
    }

    /* 失败提示（读取失败 / 保存失败 / 登录过期）用红色，跟「已保存」区分开 */
    .notice.bad {
      color: var(--danger);
    }
  </style>
</head>

<body>

  <div class="tabs">
    <!-- 默认停在这一页：active 同时标在按钮和 #panel-manage 上，
         两处必须一起改，否则会出现按钮和面板对不上的状态 -->
    <button class="tab active" type="button" data-tab="manage">实例和网络</button>
    <!-- 标签文字改成「设备」，data-tab 仍是 home：它同时是 #home 这个 hash
         和 panel-home 这个 id 的来源，动它要连着 JS 一起改 -->
    <button class="tab" type="button" data-tab="home">设备信息</button>
    <button class="tab" type="button" data-tab="media">媒体</button>
  </div>

  <div class="panels">

    <div class="panel" id="panel-home">
      <div class="grid">

        <div class="card">
          <div class="card-head">设备信息</div>
          <div class="card-body">
            <div class="kv"><span>实例名</span><b>可类云</b></div>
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

    <div class="panel active" id="panel-manage">
      <div class="grid">

        <div class="card">
          <div class="card-head">实例管理</div>
          <div class="card-body">

            <div class="field">
              <label class="label" for="site-name">实例名称</label>
              <input id="site-name" class="ctl" maxlength="40" placeholder="例如：亚萨网盘">
            </div>

            <div class="field">
              <label class="label" for="site-icon">实例图标</label>
              <div class="form-row">
                <div class="grow">
                  <input id="site-icon" class="ctl" maxlength="255" placeholder="/favicon.png">
                  <div class="hint">
                    只能填站内路径，例如 <code>/favicon.png</code>；不写开头的 <code>/</code> 会自动补上，
                    留空表示使用默认图标。
                  </div>
                </div>

                <!-- 内容由 JS 动态生成（图片和状态徽标），这里只留容器 -->
                <div class="icon-box" id="site-icon-box"></div>
              </div>
            </div>

            <div class="bar">
              <button class="btn-primary" type="button" id="site-save" disabled>保存</button>
              <!-- 读取失败时才出现。桌面标题栏那个刷新按钮走的是
                   frame.getAttribute('src')，会把窗口甩回「设备」tab，不能当重试用 -->
              <button class="btn-ghost" type="button" id="site-retry" hidden>重试</button>
              <!-- 这个 iframe 的 sandbox 没有 allow-modals，alert() 会被静默拦掉，
                   所以提示统一走这一行文字 -->
              <span class="notice" id="site-notice">Ctrl + S 可保存</span>
            </div>

          </div>
        </div>

        <div class="card">
          <div class="card-head">网络</div>
          <div class="card-body">
            <div class="net">
              <div class="net-info">
                <span class="net-label">本实例地址</span>
                <a class="link" href="<?php echo htmlspecialchars($siteUrl); ?>" target="_blank" rel="noopener">
                  <?php echo htmlspecialchars($siteUrl); ?>
                </a>
              </div>
              <div class="qr">
                <div id="qrcode"></div>
                <p class="qr-hint">使用“可类云”app扫码以添加本实例</p>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

  </div>

  <script>
    // qrcanvas 来自 CDN，加载失败时它是 undefined。不做判断的话这里抛的
    // ReferenceError 会把同一块 <script> 里下面那段标签切换逻辑一起带走，
    // 表现是全部 tab 都点不动
    if (typeof qrcanvas !== 'undefined') {
      var canvas = qrcanvas.qrcanvas({
        data: "<?php echo htmlspecialchars($siteUrl); ?>"
      });
      document.getElementById("qrcode").appendChild(canvas);
    }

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

      // 站点管理面板第一次显示时才去请求，避免每次开设备页都白打一个请求。
      // 用 typeof 判断是因为带 hash 直达时这块 <script> 会先跑完，
      // 那时下面那块 <script> 还没解析，manageTabShown 还不存在
      if (name === 'manage' && typeof manageTabShown === 'function') manageTabShown();
    }

    for (var i = 0; i < tabs.length; i++) {
      tabs[i].addEventListener('click', function () {
        selectTab(this.dataset.tab);
      });
    }

    var initial = location.hash.slice(1);
    if (initial && document.getElementById('panel-' + initial)) selectTab(initial);
  </script>

  <!-- 站点管理。刻意独立成一块：上面那块里有 qrcanvas 这个 CDN 依赖，
       分开才能保证这里的逻辑不受它加载失败的影响 -->
  <script>
    (function () {
      var IDLE_TEXT = 'Ctrl + S 可保存'
      var DEBOUNCE_MS = 300
      // src 已经赋了值但 load/error 迟迟不来时，靠它把徽标从「加载中」里捞出来。
      // 这两个事件都不是必然发生的（服务端接了连接不回包就不会有）
      var WATCHDOG_MS = 8000

      // 与控制器 Manage::normalizeIcon 保持同一套规则。预览本身也是注入点：
      // 少了这道过滤，用户输入什么都会被塞进 <img src>
      function normalizeIcon(v) {
        var s = (v || '').trim()
        if (!s) return { ok: true, value: '' }
        if (/[\s\u0000-\u001F\u007F]/.test(s) || /[<>'"`\\]/.test(s)) return { ok: false, why: 'invalid' }
        // 协议相对地址也算外链
        if (s.indexOf('//') === 0 || /^https?:\/\//i.test(s)) return { ok: false, why: 'external' }
        if (s.charAt(0) !== '/') s = '/' + s
        return { ok: true, value: s }
      }

      var panel = document.getElementById('panel-manage')
      var box = document.getElementById('site-icon-box')
      var elName = document.getElementById('site-name')
      var elIcon = document.getElementById('site-icon')
      var elSave = document.getElementById('site-save')
      var elRetry = document.getElementById('site-retry')
      var elNotice = document.getElementById('site-notice')

      // 已落库快照，用来判断有没有真的改动
      var snapshot = { name: '', icon: '' }
      // 防抖后真正绑给 <img src> 的值
      var preview = ''
      // idle | loading | ok | broken | invalid | external
      var iconState = 'idle'
      var saving = false
      var loading = false
      // 取数成功过没有。saveAble 必须拿它当闸门，见 refreshSaveAble 的注释
      var ready = false
      var timer = null
      var watchdog = null
      var seq = 0

      // 这个 iframe 的 sandbox 没有 allow-modals，alert()/confirm() 会被静默
      // 拦掉，一个字都不会显示，提示只能靠这行文字
      // bad=true 的提示不自动消失：401/读取失败这类信息 3 秒就没了等于没提示，
      // 而「已保存」这种确认信息留着反而占地方
      function notice(msg, bad) {
        elNotice.textContent = msg
        elNotice.classList.toggle('bad', !!bad)
        clearTimeout(notice.timer)
        if (bad) return
        notice.timer = setTimeout(function () {
          if (elNotice.textContent === msg) {
            elNotice.textContent = IDLE_TEXT
            elNotice.classList.remove('bad')
          }
        }, 3000)
      }

      // 用 trim 后的值比对，否则多打一个空格按钮就亮了，保存完还不变回去
      function curName() { return (elName.value || '').trim() }
      function curIcon() { return (elIcon.value || '').trim() }

      function refreshSaveAble() {
        // ready 这道闸门不能省：load 没成功时 snapshot 是 {name:'',icon:''}，
        // 用户随便填个名字就能点保存，而 /manage/save 是「两个 key 一起写」，
        // 提交上去等于把站点图标刷成空值 —— 静默的破坏性操作
        elSave.disabled = !ready || saving || loading ||
          (curName() === snapshot.name && curIcon() === snapshot.icon)
      }

      function isActive() {
        return panel.classList.contains('active')
      }

      function clearWatchdog() {
        if (watchdog) { clearTimeout(watchdog); watchdog = null }
      }

      function renderBox() {
        clearWatchdog()
        // 每重建一次就换一个序号。被替换掉的旧 <img> 的 load/error 仍可能
        // 迟到，靠它把那些回调丢掉，否则会把新状态盖回旧结果
        seq++
        var mine = seq

        box.textContent = ''

        if (preview) {
          // 每次都新建 <img>：同一个 src 重复赋值不会再触发 load/error，
          // 复用元素的话 broken 状态就永远回不来了
          // （等价于原 Vue 版的 :key="iconPreview"）
          var img = document.createElement('img')
          img.alt = ''
          // 先挂监听再赋 src：命中缓存时 load 可能在本轮任务里就派发
          img.addEventListener('load', function () {
            if (mine !== seq) return
            clearWatchdog()
            iconState = 'ok'
            renderBadge()
          })
          img.addEventListener('error', function () {
            if (mine !== seq) return
            clearWatchdog()
            iconState = 'broken'
            renderBadge()
          })
          box.appendChild(img)
          img.src = preview

          // 看门狗：两个事件都不来也不能让徽标永远停在「加载中」
          watchdog = setTimeout(function () {
            if (mine !== seq) return
            watchdog = null
            iconState = 'broken'
            renderBadge()
          }, WATCHDOG_MS)
        } else if (iconState === 'idle') {
          box.appendChild(document.createTextNode('预览'))
        }

        renderBadge()
      }

      function renderBadge() {
        var old = box.querySelector('.badge')
        if (old) old.remove()

        var text = ''
        var bad = true
        if (iconState === 'loading') { text = '加载中'; bad = false }
        else if (iconState === 'broken') { text = '加载失败' }
        else if (iconState === 'invalid') { text = '地址不合法' }
        else if (iconState === 'external') { text = '不支持外链' }
        if (!text) return

        var badge = document.createElement('span')
        badge.className = bad ? 'badge bad' : 'badge'
        badge.textContent = text
        box.appendChild(badge)
      }

      function updatePreview(raw) {
        var r = normalizeIcon(raw)

        if (!r.ok) {
          // 连预览都不给它进 src：外链和不合法字符在这里就被拦住
          preview = ''
          iconState = r.why
          renderBox()
          return
        }
        if (!r.value) {
          preview = ''
          iconState = 'idle'
          renderBox()
          return
        }
        // 地址没变就保持现状。无脑置成 loading 的话，img 不会重建，
        // load 也不会再触发，徽标会永远卡在「加载中」
        if (r.value === preview) return

        preview = r.value
        iconState = 'loading'
        renderBox()
      }

      // 统一带登录 token，与 note/index.tp.php 的做法一致（从 localStorage 取）
      function api(url, options) {
        var opt = options || {}
        var headers = {}
        var token = localStorage.getItem('access_token')
        if (token) headers['Authorization'] = 'Bearer ' + token
        if (opt.body) headers['Content-Type'] = 'application/x-www-form-urlencoded'
        opt.headers = headers
        return fetch(url, opt)
      }

      // die_json 的 401 走的是 HTTP 200，fetch 不会 reject，业务码只能自己判。
      // body 为空时 .json() 会抛错（json_encode 失败就是这种情况），一并兜住
      function readJson(res) {
        return res.json().catch(function () { return null })
      }

      // 失败时给出面板内可点的重试，而不是让用户去点桌面标题栏的刷新 ——
      // 那个按钮走的是 frame.getAttribute('src')，会把窗口甩回「设备」tab
      function fail(msg) {
        notice(msg + '，请点「重试」', true)
        elRetry.hidden = false
      }

      function load() {
        if (loading || ready) return

        loading = true
        elRetry.hidden = true
        refreshSaveAble()

        api('/manage/load').then(readJson).then(function (res) {
          if (!res) { fail('读取失败'); return }
          if (res.code === 200) {
            var data = res.data || {}
            elName.value = data.instance_name || ''
            elIcon.value = data.instance_icon || ''
            snapshot = { name: elName.value, icon: elIcon.value }
            updatePreview(elIcon.value)
            ready = true
            // 清掉上一次的错误提示（盖掉它就不会自己回退了）
            notice(IDLE_TEXT)
            return
          }
          // 服务端把「没带 token」和「token 无效」分成了两句 msg，用它自己的更准
          if (res.code === 401) {
            notice(res.msg || '登录已过期，请重新登录后再试', true)
            return
          }
          fail(res.msg || '读取失败')
        }).catch(function () {
          fail('读取失败')
        }).then(function () {
          loading = false
          refreshSaveAble()
        })
      }

      function save() {
        // 直接拿按钮状态当唯一判据：Ctrl+S 能绕过点击，而 elSave.disabled
        // 已经把 !ready / saving / loading / 无改动都算进去了，
        // 在这里重写一遍条件迟早会和 refreshSaveAble 漂移
        if (elSave.disabled) return

        saving = true
        refreshSaveAble()
        elSave.textContent = '保存中...'

        api('/manage/save', {
          method: 'POST',
          // 发 form-urlencoded 而不是 JSON body：和已经验证过的 curl 请求
          // 是同一个 wire 格式，不用再验 ThinkPHP 对 JSON body 的解析
          body: new URLSearchParams({
            instance_name: curName(),
            instance_icon: curIcon(),
          }),
        }).then(readJson).then(function (res) {
          if (!res) { notice('网络错误，保存失败', true); return }
          if (res.code === 200) {
            // 用后端回写的值覆盖输入框：后端会 trim 并归一化图标路径，
            // 不同步的话按钮会一直卡在「有改动」
            var data = res.data || {}
            elName.value = data.instance_name || ''
            elIcon.value = data.instance_icon || ''
            snapshot = { name: elName.value, icon: elIcon.value }
            updatePreview(elIcon.value)
            notice('已保存')
            // 这一页通常开在桌面的 iframe 窗口里，任务栏那个站名在外层页面上，
            // 改完不通知它就得手动刷新才看得到。不在 iframe 里时 parent 就是自己，
            // 发过去没人接，也无副作用
            window.parent.postMessage({ type: 'instance-name', value: elName.value }, location.origin)
            return
          }
          notice(res.code === 401 ? '登录已过期，请重新登录后再试' : (res.msg || '保存失败'), true)
        }).catch(function () {
          notice('网络错误，保存失败', true)
        }).then(function () {
          saving = false
          elSave.textContent = '保存'
          refreshSaveAble()
        })
      }

      // ===== 事件 =====
      elName.addEventListener('input', refreshSaveAble)

      elIcon.addEventListener('input', function () {
        refreshSaveAble()
        // 每敲一个字就换 src 会打出一串无效请求，所以防抖 300ms
        clearTimeout(timer)
        timer = setTimeout(function () { updatePreview(elIcon.value) }, 300)
      })

      elSave.addEventListener('click', save)
      elRetry.addEventListener('click', load)

      document.addEventListener('keydown', function (e) {
        // 只在站点管理这页响应，别在设备/媒体页抢走 Ctrl+S
        if (!isActive()) return
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
          e.preventDefault()
          save()
        }
      })

      // 懒加载 + 重试：ready 之前每次切进来都再试一次（读取失败后切走再切回
      // 本身就是一次自然的重试），成功过就不再打扰
      window.manageTabShown = function () {
        if (ready || loading) return
        load()
      }

      // 补一次首屏加载。两种情况下上面那块 <script> 里的 selectTab 都指望不上：
      // 1) 无 hash 进页面（含从 /manage 重定向过来）—— 走的是 HTML 上写死的
      //    active，压根没调 selectTab
      // 2) 带 #manage 直达 —— selectTab 确实跑了，但那会儿这个钩子还没定义，
      //    钩子那次是空转的
      if (isActive()) window.manageTabShown()
    })()
  </script>

</body>

</html>
