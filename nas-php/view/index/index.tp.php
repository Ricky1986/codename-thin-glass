<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="utf-8">
  <title>桌面</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  
<!-- 引入 layui.css -->
<link href="//static.class4ever.com/layui/v2.11.0/css/layui.css" rel="stylesheet">
<!-- 引入 layui.js -->
<script src="//static.class4ever.com/layui/v2.11.0/layui.js"></script>

  <script>
    // 未登录（localStorage 无 access_token）则跳转到登录页。
    // 与控制台 view/index/index.tp.php 同一套判断,同样放在 <body> 之前同步执行,
    // 免得先闪一下桌面再跳走。
    if (!localStorage.getItem('access_token')) {
      window.location.href = '/login';
    }
  </script>

  <style>
    :root {
      --taskbar-h: 48px;
      --accent: #2174ff;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html,
    body {
      height: 100%;
      overflow: hidden;
      font-family: "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
      user-select: none;
      -webkit-user-select: none;
    }

    /* ===== 壁纸 ===== */
    #desktop {
      height: 100%;
      padding-top: var(--taskbar-h);
      background: radial-gradient(1200px 800px at 85% 20%, rgba(124, 77, 255, .55), transparent 60%),
        radial-gradient(1000px 700px at 10% 90%, rgba(0, 150, 255, .45), transparent 60%),
        radial-gradient(900px 600px at 50% 50%, rgba(0, 200, 200, .35), transparent 60%),
        linear-gradient(160deg, #0f1e4d 0%, #122a63 40%, #0b3a5e 100%);
      transition: background 1s ease;
      position: relative;
    }

    /* ===== 桌面图标 ===== */
    .icon-area {
      height: 100%;
      padding: 16px 12px;
      display: flex;
      flex-direction: column;
      flex-wrap: wrap;
      align-content: flex-start;
    }

    .desktop-icon {
      width: 96px;
      height: 96px;
      padding: 8px 4px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 6px;
      border-radius: 6px;
      cursor: pointer;
      outline: none;
    }

    .desktop-icon .icon {
      font-size: 44px;
      line-height: 1;
      filter: drop-shadow(0 2px 3px rgba(0, 0, 0, .4));
      pointer-events: none;
    }

    .desktop-icon .label {
      width: 100%;
      text-align: center;
      color: #fff;
      font-size: 12px;
      line-height: 1.35;
      text-shadow: 0 1px 2px rgba(0, 0, 0, .8);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      pointer-events: none;
    }

    .desktop-icon:hover {
      background: rgba(255, 255, 255, .10);
    }

    .desktop-icon.selected {
      background: rgba(33, 116, 255, .38);
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .25);
    }

    /* ===== 应用窗口 ===== */
    .app-window {
      position: absolute;
      width: 72%;
      height: 74%;
      min-width: 420px;
      min-height: 300px;
      background: #1c1e28;
      border: 1px solid rgba(255, 255, 255, .15);
      border-radius: 10px;
      box-shadow: 0 16px 48px rgba(0, 0, 0, .55);
      display: flex;
      flex-direction: column;
      overflow: hidden;
      z-index: 10;
    }

    .app-window.maximized {
      width: 100% !important;
      height: calc(100% - var(--taskbar-h)) !important;
      left: 0 !important;
      top: var(--taskbar-h) !important;
      border-radius: 0;
      border: 0; /* 铺满时不需要窗口边框,否则四周会留一条 1px 亮边 */
    }

    /* 最大化时标题栏整体隐藏,控制按钮改由任务栏右侧提供 */
    .app-window.maximized .win-title {
      display: none;
    }

    .win-title {
      height: 40px;
      flex: none;
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 0 6px 0 14px;
      background: rgba(255, 255, 255, .06);
      cursor: default;
    }

    .win-icon {
      font-size: 15px;
    }

    .win-name {
      flex: 1;
      color: #fff;
      font-size: 13px;
    }

    .win-btns {
      display: flex;
      gap: 2px;
    }

    .win-btns button {
      width: 44px;
      height: 32px;
      border: 0;
      background: transparent;
      color: #fff;
      font-size: 13px;
      /* button 不继承 body 字体,这里显式指定,确保 ↻ ▢ ⧉ ✕ 有字形可用 */
      font-family: "Segoe UI Symbol", "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
      border-radius: 6px;
      cursor: pointer;
    }

    .win-btns button:hover {
      background: rgba(255, 255, 255, .14);
    }

    .win-btns button.win-close:hover {
      background: #e81123;
    }

    .win-frame {
      flex: 1;
      border: 0;
      background: #fff;
      width: 100%;
    }

    /* ===== 任务栏 ===== */
    #taskbar {
      position: absolute;
      left: 0;
      right: 0;
      top: 0;
      height: var(--taskbar-h);
      display: flex;
      align-items: center;
      padding: 0 12px;
      background: rgba(20, 20, 28, .72);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      z-index: 100;
    }

    .tb-btn {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      cursor: pointer;
      font-size: 20px;
      color: #fff;
      border: 0;
      background: transparent;
    }

    .tb-btn:hover {
      background: rgba(255, 255, 255, .12);
    }

    /* 开始按钮:图标 + 品牌文字合成一个按钮 */
    #btn-start {
      width: auto;
      padding: 0 12px;
      gap: 7px;
    }

    #btn-start .brand-text {
      color: #fff;
      font-size: 14px;
      font-weight: 500;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
      letter-spacing: .5px;
      white-space: nowrap;
      /* 站名最长 40 字（Manage::NAME_MAX），不封顶的话开始按钮会一路顶到搜索框 */
      max-width: 220px;
      overflow: hidden;
      text-overflow: ellipsis;
      /* 站名要等接口回来才知道，先藏着。否则会先闪一下兜底名再换成真名，
         接口慢的时候那一下很显眼。JS 拿到结果（含失败兜底）后加 .ready */
      visibility: hidden;
    }

    #btn-start .brand-text.ready {
      visibility: visible;
    }

    #tb-center {
      flex: 1;
      display: flex;
      justify-content: flex-start;
      gap: 6px;
    }

    /* 任务栏里的窗口按钮 */
    .tb-app {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      cursor: pointer;
      font-size: 18px;
      border: 0;
      background: transparent;
      position: relative;
    }

    .tb-app:hover {
      background: rgba(255, 255, 255, .12);
    }

    .tb-app.active::after {
      content: '';
      position: absolute;
      top: 3px;
      width: 10px;
      height: 3px;
      border-radius: 2px;
      background: var(--accent);
    }

    /* ===== 任务栏搜索框 =====
       从 index.tp.php 顶栏搬过来。那边靠抖音的 client-entry 样式表撑样式,
       这里只把 .QSoEc32i / .zJtEQV6E / .e87TTjIw / .st2xnJtZ / .WZCQdK95 /
       .JMEzcqbO / .btn-title 里实际生效的规则抽出来内联,不引整张抖音样式表,
       免得它的全局 reset 把任务栏和窗口样式冲掉。
       取值统一按暗色分支(:root[dark])——那个页面是 <html dark="true">,桌面页
       同样是深色,两边看起来才一致。抖音那套 var(--color-*) 变量在 index.tp.php
       里也没定义,只靠变量的声明在那边本就是失效回退的,所以这里直接按回退后的
       结果写死(比如输入框背景是透明的,不是 #e4e4e6)。 */
    #tb-search {
      /* 绝对定位到任务栏正中。任务栏是 left:0/right:0 的定位祖先,且没有边框,
         所以它的 padding box 原点就是任务栏左上角,left:50% 即整条任务栏的水平中心。
         右边那组按钮宽窄不一,靠 flex 排不出真正的居中,只能脱离文档流自己定位。 */
      position: absolute;
      left: 50%;
      top: 50%;
      transform: translate(-50%, -50%);
      /* 窗口按钮同层时默认按 DOM 顺序绘制,给个 z-index 保证搜索框压在上面 */
      z-index: 1;
      width: 480px;
      /* 上限跟着放宽,否则窄屏上 30vw 会把这个宽度卡回去 */
      max-width: 46vw;
      /* 外层淡白色药丸 */
      border: 1px solid rgba(255, 255, 255, .16);
      background: rgba(255, 255, 255, .15);
      border-radius: 12px;
    }

    /* 悬停:外层底色和描边收掉,改由内层画白框 */
    #tb-search:hover {
      background: 0 0;
      border: 0 solid transparent;
    }

    #tb-search .zJtEQV6E {
      width: 100%;
      height: 40px;
      display: flex;
      align-items: center;
      background: 0 0;
      border: 1px solid transparent;
      border-radius: 12px;
    }

    #tb-search .zJtEQV6E:hover {
      border: 2px solid rgba(255, 255, 255, .9);
    }

    #tb-search .e87TTjIw {
      height: 100%;
      flex: 1;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
      z-index: 50;
    }

    #tb-search .st2xnJtZ {
      width: 0;
      flex-grow: 1;
      height: 100%;
      margin: 0;
      padding: 0 12px;
      border: none;
      outline: none;
      background: 0 0;
      color: rgba(255, 255, 255, .75);
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
      font-size: 16px;
      font-weight: 500;
      line-height: 22px;
      z-index: 100;
    }

    #tb-search .st2xnJtZ::placeholder {
      color: rgba(255, 255, 255, .34);
      opacity: 1;
    }

    /* 输入框和搜索按钮之间的竖线,悬停时隐藏 */
    #tb-search .WZCQdK95 {
      flex: none;
      width: 1px;
      height: 16px;
      border-left: 1px solid rgba(255, 255, 255, .16);
      position: relative;
      right: -4px;
    }

    #tb-search .zJtEQV6E:hover .WZCQdK95 {
      display: none;
    }

    #tb-search .JMEzcqbO {
      width: 80px;
      height: 100%;
      flex: none;
      display: flex;
      justify-content: center;
      align-items: center;
      border: none;
      border-top-right-radius: 12px;
      border-bottom-right-radius: 12px;
      background: 0 0;
      cursor: pointer;
      position: relative;
      z-index: 50;
    }

    /* 悬停:按钮变白底并右移 2px(原样式如此,用来补边框 1px→2px 的位移) */
    #tb-search .JMEzcqbO:hover {
      background-color: #fff;
      right: -2px;
      transition: background .3s;
    }

    #tb-search .btn-title {
      margin-left: 3px;
      color: #fff;
      font-family: PingFang SC, DFPKingGothicGB-Medium, sans-serif;
      font-size: 16px;
      font-weight: 500;
      line-height: 24px;
      user-select: none;
    }

    #tb-search .JMEzcqbO:hover .btn-title {
      color: rgba(22, 24, 35, .75);
    }

    /* 任务栏右侧:最大化窗口的图标+标题+控制按钮(按钮复用 .win-btns 样式) */
    #tb-winctrls {
      flex: none;
      align-self: flex-end; /* 贴住任务栏下边缘(任务栏默认 align-items:center 会上下各留 6px) */
      align-items: center; /* 不加这条,span 会被 stretch 到 32px,文字顶在上边缘 */
      justify-content: flex-end;
      gap: 8px;
      height: 44px;
      padding: 0 4px 0 10px;
      /* 上/左/右三边描边 + 上方圆角,下方贴任务栏底边所以是直角 */
      border-radius: 8px 8px 0 0;
      background: rgba(255, 255, 255, .16);
      border: 1px solid rgba(255, 255, 255, .22);
      border-bottom: 0;
      /* 少了 1px 下边框,上边框会把里面的内容整体压低 0.5px;
         补 1px 下内边距把这点高度还回去,内容回到正中 */
      padding-bottom: 1px;
      visibility: hidden;
    }

    #tb-winctrls.show {
      visibility: visible;
    }

    #tbw-icon {
      font-size: 15px;
    }

    #tbw-name {
      color: #fff;
      font-size: 13px;
      max-width: 160px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    /* ===== 开始菜单 ===== */
    #start-menu {
      position: absolute;
      left: 10px;
      top: calc(var(--taskbar-h) + 10px);
      width: 320px;
      max-height: 70vh;
      overflow-y: auto;
      padding: 12px;
      background: rgba(28, 30, 40, .92);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border: 1px solid rgba(255, 255, 255, .1);
      border-radius: 12px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, .5);
      display: none;
      z-index: 200;
    }

    #start-menu.open {
      display: block;
    }

    #start-menu .sm-title {
      color: rgba(255, 255, 255, .6);
      font-size: 11px;
      padding: 4px 8px 8px;
    }

    #start-menu .sm-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 9px 10px;
      border-radius: 8px;
      color: #fff;
      font-size: 13px;
      cursor: pointer;
    }

    #start-menu .sm-item:hover {
      background: rgba(255, 255, 255, .1);
    }

    #start-menu .sm-item .icon {
      font-size: 20px;
      width: 24px;
      text-align: center;
    }

    /* 退出项:与上面的应用列表之间用一条分隔线隔开 */
    #start-menu .sm-sep {
      height: 1px;
      margin: 8px 4px;
      background: rgba(255, 255, 255, .12);
    }

    /* 悬停变红,和普通应用区分开(与窗口关闭按钮同一个红) */
    #start-menu .sm-logout:hover {
      background: #e81123;
    }

    /* ===== 提示 ===== */
    #toast {
      position: absolute;
      left: 50%;
      top: calc(var(--taskbar-h) + 20px);
      transform: translateX(-50%);
      padding: 10px 18px;
      background: rgba(20, 20, 28, .85);
      border: 1px solid rgba(255, 255, 255, .12);
      border-radius: 8px;
      color: #fff;
      font-size: 13px;
      opacity: 0;
      pointer-events: none;
      transition: opacity .3s;
      z-index: 400;
    }

    #toast.show {
      opacity: 1;
    }

    /* ===== 确认框 =====
       替代原生 confirm():原生弹窗是浏览器画的白框,和这套深色桌面不是一套皮。
       配色跟 #toast 一致,但它是模态的,所以要遮罩、并且要盖住任务栏。 */
    #confirm {
      position: absolute;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      background: rgba(0, 0, 0, .45);
      z-index: 500; /* 高于 #toast(400),也高于任务栏(100) */
    }

    #confirm.open {
      display: flex;
    }

    #confirm .cf-box {
      min-width: 300px;
      max-width: 80vw;
      padding: 22px 22px 16px;
      border-radius: 12px;
      background: rgba(28, 30, 40, .96);
      border: 1px solid rgba(255, 255, 255, .14);
      box-shadow: 0 20px 50px rgba(0, 0, 0, .55);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      color: #fff;
    }

    #confirm .cf-text {
      padding-bottom: 20px;
      font-size: 14px;
      line-height: 1.5;
      text-align: center;
    }

    #confirm .cf-btns {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    #confirm .cf-btns button {
      min-width: 88px;
      height: 32px;
      border: 1px solid rgba(255, 255, 255, .22);
      border-radius: 6px;
      background: rgba(255, 255, 255, .10);
      color: #fff;
      font-size: 13px;
      /* button 不继承 body 字体,和 .win-btns 一样要显式指定 */
      font-family: inherit;
      cursor: pointer;
    }

    #confirm .cf-btns button:hover {
      background: rgba(255, 255, 255, .18);
    }

    /* 主按钮用主题蓝,与任务栏高亮、开始菜单选中同色 */
    #confirm .cf-btns .cf-ok {
      background: var(--accent);
      border-color: var(--accent);
    }

    #confirm .cf-btns .cf-ok:hover {
      background: #3b86ff;
      border-color: #3b86ff;
    }
  </style>
</head>

<body>

  <div id="desktop">
    <div class="icon-area" id="icon-area"></div>

    <!-- 任务栏 -->
    <div id="taskbar">
      <!-- 站名由 JS 调 /desktop/loadInstanceName 取（见文件末尾），标签先留空 -->
      <button class="tb-btn" id="btn-start" title="开始">🪟<span class="brand-text" id="brand-text"></span></button>
      <!-- 桌面操作(原右键菜单) -->
      <button class="tb-btn" id="tb-refresh" title="刷新桌面">🔄</button>
      <button class="tb-btn" id="tb-wallpaper" title="更换壁纸">🖼️</button>
      <div id="tb-center"></div>
      <!-- 搜索框(与后台控制台顶栏同款,见上面内联的样式) -->
      <div id="tb-search" class="QSoEc32i r93Su0FH">
        <div class="zJtEQV6E sCTX2ddh fiCBehRA MHsbLvCs">
          <div class="e87TTjIw">
            <input class="st2xnJtZ YIde9aUh" type="text" maxlength="100" placeholder="搜索歌谱、音频和视频" value="">
          </div>
          <div class="WZCQdK95"></div>
          <button class="JMEzcqbO Sg1meWK5" type="button">
            <span style="font-size:18px">🔍️</span>
            <span class="btn-title">搜索</span>
          </button>
        </div>
      </div>
      <!-- 最大化窗口的控制按钮(初始隐藏,最大化时显示) -->
      <div id="tb-winctrls" class="win-btns">
        <span id="tbw-icon"></span>
        <span id="tbw-name"></span>
        <div class="win-btns">
          <button id="tbw-refresh" title="刷新">↻</button>
          <button id="tbw-min" title="最小化">—</button>
          <button id="tbw-max" title="还原最大化">⧉</button>
          <button id="tbw-close" class="win-close" title="关闭">✕</button>
        </div>
      </div>
    </div>

    <!-- 开始菜单 -->
    <div id="start-menu"></div>

    <div id="toast"></div>

    <!-- 确认框(替代原生 confirm,默认隐藏,由 askConfirm 打开) -->
    <div id="confirm">
      <div class="cf-box">
        <div class="cf-text"></div>
        <div class="cf-btns">
          <button class="cf-cancel" type="button">取消</button>
          <button class="cf-ok" type="button">确定</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    // ===== 链接清单(与后台控制台左侧导航一致) =====
    var APPS = [
      // width 可省,省了就用 .app-window 的默认 72%。设置页是"左标签 + 右面板"的表单,
      // 用不上默认那点宽度,按 72% 撑开整屏反而散,这里单独收窄。
      // 取 min() 而不是写死 760px:窄屏上仍按 72% 走,不然窗口会顶出屏幕。
      { name: '设置', icon: '⚙️', url: '/device', width: 'min(760px, 72%)' },
      { name: '视频', icon: '📽️', url: '/1.html' },
      { name: '文件管理', icon: '🗄️', url: '/file' },
      { name: '工作空间', icon: '🗂️', url: '/workspace' },
      { name: '笔记', icon: '📒', url: '/note' },
      { name: '可类云SE', icon: '🆑', url: '/se' },
      { name: '贪吃蛇', icon: '🐍', url: '/snake' },
      { name: '二维码', icon: '📱', url: '/qrcode' },
      { name: '个人主页', icon: '👤', url: '/profile' },
      { name: '房间规划', icon: '📐', url: '/plan_your_room' }
    ];

    var WALLPAPERS = [
      'radial-gradient(1200px 800px at 85% 20%, rgba(124,77,255,.55), transparent 60%),' +
      'radial-gradient(1000px 700px at 10% 90%, rgba(0,150,255,.45), transparent 60%),' +
      'radial-gradient(900px 600px at 50% 50%, rgba(0,200,200,.35), transparent 60%),' +
      'linear-gradient(160deg, #0f1e4d 0%, #122a63 40%, #0b3a5e 100%)',
      'radial-gradient(1100px 800px at 80% 10%, rgba(255,105,180,.45), transparent 60%),' +
      'radial-gradient(1000px 700px at 15% 85%, rgba(75,0,130,.5), transparent 60%),' +
      'linear-gradient(160deg, #3a1c71 0%, #a71c63 60%, #d76d77 100%)',
      'radial-gradient(1000px 700px at 20% 15%, rgba(255,200,87,.4), transparent 60%),' +
      'radial-gradient(1000px 700px at 85% 85%, rgba(0,180,255,.5), transparent 60%),' +
      'linear-gradient(160deg, #141e30 0%, #243b55 60%, #2c5364 100%)'
    ];
    var wpIndex = 0;

    var $ = function(id) { return document.getElementById(id); };
    var desktop = $('desktop'),
      iconArea = $('icon-area'),
      startMenu = $('start-menu'),
      toast = $('toast'),
      confirmBox = $('confirm'),
      tbWinCtrls = $('tb-winctrls');

    var selected = null;
    var winZ = 10; // 窗口层叠计数
    var winCount = 0; // 级联偏移计数
    var TASKBAR_H = $('taskbar').offsetHeight || 48; // 任务栏高度(窗口避免被遮挡)

    // ===== 桌面图标 =====
    APPS.forEach(function(app) {
      var div = document.createElement('div');
      div.className = 'desktop-icon';
      div.tabIndex = 0;
      div.title = app.name + ' (' + app.url + ')';
      div.innerHTML = '<div class="icon">' + app.icon + '</div><div class="label">' + app.name + '</div>';
      div.addEventListener('click', function(e) {
        e.stopPropagation();
        selectIcon(div);
        openApp(app);
      });
      div.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { selectIcon(div); openApp(app); }
      });
      iconArea.appendChild(div);
    });

    function selectIcon(el) {
      if (selected) selected.classList.remove('selected');
      selected = el;
      if (el) el.classList.add('selected');
      if (el) el.focus();
    }

    // ===== 任务栏站名 =====
    // 库里没配 instance_name 时的兜底，沿用改版前写死在任务栏上的品牌文字
    var DEFAULT_INSTANCE_NAME = '可类云';
    var brandText = $('brand-text');

    function setInstanceName(v) {
      brandText.textContent = String(v == null ? '' : v).trim() || DEFAULT_INSTANCE_NAME;
      brandText.classList.add('ready'); // 藏着的样式等这一步放出来，见 .brand-text 的 visibility
    }

    // 站名存在 vb_option.instance_name，设置页的「站点管理」tab 改的就是它。
    // 只在页面加载时取一次：它不常变，没必要轮询；改完由设置页那边 postMessage 推过来。
    // 取不到就退回默认名，不弹提示 —— 任务栏少个名字不值得打断整个桌面。
    (function() {
      var headers = {};
      // 和 setting/index.tp.php 的 api() 同一套：token 放 localStorage，走 Authorization 头
      var token = localStorage.getItem('access_token');
      if (token) headers['Authorization'] = 'Bearer ' + token;

      fetch('/desktop/loadInstanceName', { headers: headers })
        // 401 走的是 HTTP 200（见 die_json），fetch 不会 reject，业务码得自己判；
        // body 为空时 .json() 会抛错（json_encode 失败就是这种），一并兜住
        .then(function(res) { return res.json().catch(function() { return null; }); })
        .then(function(res) {
          setInstanceName(res && res.code === 200 && res.data ? res.data.instance_name : '');
        })
        .catch(function() { setInstanceName(''); });
    })();

    // 设置页在 iframe 窗口里改完站名后推过来的（见 setting/index.tp.php 的 save）。
    // 外层桌面页不会因为 iframe 内部的变化重新渲染，不推这一下就得手动刷新才看得到新名字。
    window.addEventListener('message', function(e) {
      // 同源校验：别的窗口/页面也能往这个窗口 postMessage，不加判断等于认了外来数据
      if (e.origin !== location.origin) return;
      if (e.data && e.data.type === 'instance-name') setInstanceName(e.data.value);
    });

    // 首次进入提示
    setTimeout(function() {
      showToast('💡 单击图标,在窗口中打开应用');
    }, 600);

    function showToast(msg) {
      toast.textContent = msg;
      toast.classList.add('show');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(function() { toast.classList.remove('show'); }, 2200);
    }

    // ===== 确认框 =====
    // 替代原生 confirm(),样式跟桌面一套。只有"确定/取消"两态:
    // 确定走 onOk,取消、点遮罩、按 Esc 都只是关掉。
    function askConfirm(msg, onOk) {
      var textEl = confirmBox.querySelector('.cf-text');
      var okBtn = confirmBox.querySelector('.cf-ok');
      var cancelBtn = confirmBox.querySelector('.cf-cancel');

      textEl.textContent = msg;
      confirmBox.classList.add('open');
      okBtn.focus(); // 焦点给确定,回车即确认(浏览器对按钮的原生行为,不用自己监听回车)

      // 监听每次调用现挂现摘。挂一次不摘的话,第二次调用会同时留着上一次的闭包,
      // 点一下"确定"会把两次的 onOk 都跑掉。
      function close() {
        confirmBox.classList.remove('open');
        okBtn.removeEventListener('click', onOkClick);
        cancelBtn.removeEventListener('click', close);
        confirmBox.removeEventListener('click', onShade);
        document.removeEventListener('keydown', onKey);
      }

      function onOkClick() {
        close();
        onOk();
      }

      function onShade(e) {
        // 只有点在遮罩本身才算取消,点在弹框内部不着
        if (e.target === confirmBox) close();
      }

      function onKey(e) {
        if (e.key === 'Escape') close();
      }

      okBtn.addEventListener('click', onOkClick);
      cancelBtn.addEventListener('click', close);
      confirmBox.addEventListener('click', onShade);
      document.addEventListener('keydown', onKey);
    }

    // 点击桌面空白处取消选中
    desktop.addEventListener('mousedown', function(e) {
      if (!e.target.closest('.desktop-icon')) selectIcon(null);
    });

    // ===== 应用窗口(iframe) =====
    var windows = {}; // url -> window DOM

    function openApp(app) {
      var win = windows[app.url];
      if (win && win.isConnected) {
        win.classList.remove('minimized');
        bringToFront(win);
        return;
      }

      win = document.createElement('div');
      win.className = 'app-window';
      win.dataset.url = app.url;
      win.innerHTML =
        '<div class="win-title">' +
        '  <span class="win-icon">' + app.icon + '</span>' +
        '  <span class="win-name">' + app.name + '</span>' +
        '  <div class="win-btns">' +
        '    <button class="win-refresh" title="刷新">↻</button>' +
        '    <button class="win-min" title="最小化">—</button>' +
        '    <button class="win-max" title="最大化">▢</button>' +
        '    <button class="win-close" title="关闭">✕</button>' +
        '  </div>' +
        '</div>' +
        '<iframe class="win-frame" src="' + app.url + '" sandbox="allow-scripts allow-same-origin allow-forms allow-popups"></iframe>';

      // 个别应用自带宽度(如设置),覆盖 .app-window 的默认 72%。
      // 用行内样式,才压得住样式表里的 width;最大化那条 !important 仍能把它盖回去。
      if (app.width) win.style.width = app.width;

      // 初始位置:级联偏移
      var off = (winCount++ % 8) * 28;
      win.style.left = (60 + off) + 'px';
      win.style.top = (TASKBAR_H + 20 + off) + 'px';

      // 标题栏事件(与任务栏右侧那套共用同名函数)
      win.querySelector('.win-refresh').addEventListener('click', function() { refreshWin(win); });
      win.querySelector('.win-close').addEventListener('click', function() { closeWin(win); });
      win.querySelector('.win-min').addEventListener('click', function() { minimizeWin(win); });
      win.querySelector('.win-max').addEventListener('click', function() { toggleMaxWin(win); });
      win.addEventListener('mousedown', function() { bringToFront(win); });

      // 拖动
      var title = win.querySelector('.win-title');
      title.addEventListener('mousedown', function(e) {
        if (e.target.closest('.win-btns') || win.classList.contains('maximized')) return;
        var rect = win.getBoundingClientRect();
        var dx = e.clientX - rect.left,
          dy = e.clientY - rect.top;

        function move(e2) {
          var x = e2.clientX - dx,
            y = e2.clientY - dy;
          x = Math.max(-win.offsetWidth + 80, Math.min(x, window.innerWidth - 80));
          y = Math.max(TASKBAR_H, Math.min(y, window.innerHeight - 40));
          win.style.left = x + 'px';
          win.style.top = y + 'px';
        }

        function up() {
          document.removeEventListener('mousemove', move);
          document.removeEventListener('mouseup', up);
        }
        document.addEventListener('mousemove', move);
        document.addEventListener('mouseup', up);
      });

      desktop.appendChild(win);
      windows[app.url] = win;
      addTaskBtn(app);
      bringToFront(win);
    }

    // ===== 窗口操作(标题栏与任务栏右侧共用) =====
    var ICO_MAX = '▢', // 最大化:U+25A2 白色圆角方块
      ICO_RESTORE = '⧉'; // 还原:U+29C9 两个相连方块(仿 Windows)

    // 最大化的窗口,按钮图标换成"还原"
    function syncMaxIcon(win) {
      win.querySelector('.win-max').textContent =
        win.classList.contains('maximized') ? ICO_RESTORE : ICO_MAX;
    }

    function refreshWin(win) {
      var frame = win.querySelector('.win-frame');
      frame.src = frame.getAttribute('src'); // 重置 src 重新加载
    }

    function minimizeWin(win) {
      win.classList.add('minimized');
      win.style.display = 'none';
      updateWinControls();
    }

    function toggleMaxWin(win) {
      win.classList.toggle('maximized');
      syncMaxIcon(win);
      updateWinControls();
    }

    function closeWin(win) {
      if (!win) return;
      delete windows[win.dataset.url];
      removeTaskBtn(win.dataset.url);
      win.remove();
      updateWinControls();
    }

    function bringToFront(win) {
      win.style.zIndex = ++winZ;
      win.style.display = 'flex';
      // 任务栏高亮
      document.querySelectorAll('.tb-app').forEach(function(b) {
        b.classList.toggle('active', b.dataset.url === win.dataset.url);
      });
      updateWinControls();
    }

    // 最前面的可见窗口(即当前操作的那个)
    function topWin() {
      var top = null,
        z = -1;
      Object.keys(windows).forEach(function(url) {
        var w = windows[url];
        if (!w.isConnected || w.style.display === 'none') return;
        var zi = parseInt(w.style.zIndex, 10) || 0;
        if (zi > z) { z = zi; top = w; }
      });
      return top;
    }

    // 只有当前窗口处于最大化时,任务栏右侧才显示那 4 个按钮
    function updateWinControls() {
      var top = topWin();
      var maxed = !!top && top.classList.contains('maximized');
      tbWinCtrls.classList.toggle('show', maxed);
      // 图标和标题直接取自窗口自己的标题栏,不另存一份状态
      if (top) {
        $('tbw-icon').textContent = top.querySelector('.win-icon').textContent;
        $('tbw-name').textContent = top.querySelector('.win-name').textContent;
      }
      $('tbw-max').textContent = maxed ? ICO_RESTORE : ICO_MAX;
    }

    // ===== 开始菜单 =====
    APPS.forEach(function(app) {
      var item = document.createElement('div');
      item.className = 'sm-item';
      item.innerHTML = '<span class="icon">' + app.icon + '</span><span>' + app.name + '</span>';
      item.addEventListener('click', function() {
        toggleStartMenu(false);
        openApp(app);
      });
      startMenu.appendChild(item);
    });

    // 退出:与后台控制台右上角下拉菜单里的退出同一套做法
    // ——清掉 localStorage 的 access_token 再跳登录页(那边靠它判断是否已登录)
    var sep = document.createElement('div');
    sep.className = 'sm-sep';
    startMenu.appendChild(sep);

    var logoutItem = document.createElement('div');
    logoutItem.className = 'sm-item sm-logout';
    logoutItem.innerHTML = '<span class="icon">🚪</span><span>退出</span>';
    logoutItem.addEventListener('click', function() {
      // 先收起菜单,和上面那些应用项一致;这样点了"取消"也不会把菜单晾在屏幕上
      toggleStartMenu(false);
      askConfirm('您确定要退出登录吗？', function() {
        localStorage.removeItem('access_token');
        location.href = '/login';
      });
    });
    startMenu.appendChild(logoutItem);

    $('btn-start').addEventListener('click', function(e) {
      e.stopPropagation();
      toggleStartMenu();
    });

    function toggleStartMenu(force) {
      var open = typeof force === 'boolean' ? force : !startMenu.classList.contains('open');
      startMenu.classList.toggle('open', open);
    }

    document.addEventListener('click', function(e) {
      if (!e.target.closest('#start-menu') && !e.target.closest('#btn-start')) {
        toggleStartMenu(false);
      }
    });

    // ===== 任务栏:窗口切换按钮(只显示已打开的窗口) =====
    var taskBtns = {}; // url -> 任务栏按钮

    function addTaskBtn(app) {
      var btn = document.createElement('button');
      btn.className = 'tb-app';
      btn.dataset.url = app.url;
      btn.title = app.name;
      btn.textContent = app.icon;
      btn.addEventListener('click', function() {
        var win = windows[app.url];
        if (!win || !win.isConnected) { removeTaskBtn(app.url); return; }
        if (win.classList.contains('minimized')) {
          win.classList.remove('minimized');
          bringToFront(win);
        } else if (win.style.zIndex === String(winZ)) {
          // 再次点击当前激活窗口 → 最小化
          minimizeWin(win);
        } else {
          bringToFront(win);
        }
      });
      taskBtns[app.url] = btn;
      $('tb-center').appendChild(btn);
    }

    function removeTaskBtn(url) {
      var btn = taskBtns[url];
      if (!btn) return;
      btn.remove();
      delete taskBtns[url];
    }

    // 任务栏右侧的控制按钮 → 作用于当前最前面的窗口
    [['tbw-refresh', refreshWin], ['tbw-min', minimizeWin],
     ['tbw-max', toggleMaxWin], ['tbw-close', closeWin]].forEach(function(pair) {
      $(pair[0]).addEventListener('click', function() {
        var win = topWin();
        if (win) pair[1](win);
      });
    });

    // ===== 桌面操作(原来在右键菜单里) =====
    $('tb-refresh').addEventListener('click', function() {
      location.reload();
    });

    $('tb-wallpaper').addEventListener('click', function() {
      wpIndex = (wpIndex + 1) % WALLPAPERS.length;
      desktop.style.background = WALLPAPERS[wpIndex];
    });
  </script>
</body>

</html>
