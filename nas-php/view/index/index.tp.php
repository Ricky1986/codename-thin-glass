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
      --win-max-top-border: 1px solid rgba(200, 200, 200,.1);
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
      /* 桌面页的底。真实壁纸是 JS 从 vb_option 取回来刷在 #desktop 上的(见文件
         末尾),在那之前、以及首屏整个藏着的这段时间(见 #desktop 的 visibility),
         露出来的就是这一层。给深色而不是留给浏览器默认的白 —— 那会白一下 */
      background: #14161c;
    }

    /* ===== 首屏 =====
       启动那几个接口还没齐的时候,屏幕上只有这一块(bootReady 一放行就把它摘掉,
       见 JS 里的「首屏闸门」)。钉在视口正中,不参与 #desktop 那套布局 —— body 上就它和
       #desktop 两个兄弟,留在流里会把桌面顶下去。 */
    #boot-loading {
      position: fixed;
      left: 50%;
      top: 50%;
      transform: translate(-50%, -50%);
      /* 图标和文字排成一行,间距交给 gap(flex 下这块的宽度是算出来的,上面
         translate 那个 -50% 自然把它算进去了) */
      display: flex;
      align-items: center;
      gap: 10px;
      color: rgba(255, 255, 255, .55);
      font-size: 22px;
      letter-spacing: 2px;
    }

    /* 转圈的是 layui 自带的那个图标(标记见 body),转起来靠它的 .layui-anim-rotate
       ——图标的字体和动画都归 layui.css 管,这边只补一条字号:.layui-icon 自己写着
       16px,摆在 22px 的「加载中」旁边会小一圈。
       颜色不用管(继承上面那层),display 也不用:.layui-anim.layui-icon 给了
       inline-block —— 转圈走的是 transform,行内元素转不起来。 */
    #boot-loading .layui-icon {
      font-size: 22px;
    }

    /* ===== 壁纸 =====
       这里不写任何一张具体的壁纸:真实那张由 JS 从 vb_option.wallpaper_index
       取回来才刷(见文件末尾)。写死一张的话每次进桌面都先把那张铺上、等接口
       回来再换成用户存的那张,一眼就能看见换了。
       在它刷上之前不显示任何东西:启动那几个接口都回来了才由 bootReady 放出来
       (见 JS 里的「首屏闸门」),这一段露的是 html/body 那层底色,不是某张壁纸。
       transition 也不在这儿 —— 刷首张和点按钮换壁纸共用同一个 background 赋值,
       写进来首张那次也会被带上,而首张必须立即生效(见文件末尾换壁纸那段)。 */
    #desktop {
      height: 100%;
      padding-top: var(--taskbar-h);
      position: relative;
      /* 用 visibility 而不是 display:none:藏着的时候布局照算,
         TASKBAR_H 那个 offsetHeight(以及开窗时的初始坐标)指着它 —— display:none
         下量出来是 0,窗口会顶到任务栏底下 */
      visibility: hidden;
    }

    #desktop.ready {
      visibility: visible;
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

    /* ===== 应用窗口(layui layer) =====
       layui.css 是个 all-in-one 构建,规则基本都是单类选择器;这里的覆盖统一写成
       「.layui-layer + 皮肤类」两级(特异性 0,2,0),既压得住它自带的
       .layui-layer-border 之类的附加类,也不依赖它在 <head> 里的位置。 */
    .layui-layer.app-layer {
      background: #1c1e28;
      border: 1px solid rgba(255, 255, 255, .15);
      border-radius: 10px;
      box-shadow: 0 16px 48px rgba(0, 0, 0, .55);
      /* layer 给 type 2 的容器额外加了 .layui-layer-border;不兜住的话
         iframe 的直角会从 10px 圆角里露出来 */
      overflow: hidden;
    }

    /* 最大化:尺寸由这几条 !important 定,inline 的宽高原地留着不动 ——
       最大化前的值就是还原时要写回去的值。
       顶上比任务栏下沿再高 40px(正好一个标题栏),让标题栏压住任务栏那一条;
       顶上去多少高度就补回多少,下沿照旧停在视口底。 */
    .layui-layer.app-layer.is-max {
      top: calc(var(--taskbar-h) - 40px) !important;
      left: 0 !important;
      width: 100% !important;
      height: calc(100% - var(--taskbar-h) + 40px) !important;
      border-radius: 0;
      /* 左右和下边不要边框(铺满时那会各留一条 1px 亮边,而且贴着屏幕边),
         但顶上这条留着 —— 少了它标题栏和桌面就粘成一片。border-box 下这 1px
         从内容高里扣,layer 量 e.height() 算出来的 iframe 高度跟着少 1px,
         不会溢出去。 */
      border: 0;
      /* 这一条要的是暗的分隔,不是白的描边:画成白色亮线看着像窗口没贴到边、
         露了道缝,深色才是"上下两层叠着"。
         整条 border 抽到 --win-max-top-border,粗细和颜色在一个地方改 */
      border-top: var(--win-max-top-border);
    }

    /* 最大化时不给拉伸:拉伸改的是 inline 宽高,而那正是还原时要回填的值 */
    .layui-layer.app-layer.is-max .layui-layer-resize {
      display: none;
    }

    /* 最大化时标题栏留着(标题就是那一行),只收掉上面那 4 个按钮
       (刷新/最小化/最大化/关闭)—— 任务栏右侧已经有一份,而最大化后尺寸被上面
       那几条 !important 钉死、本来也拖不动,留着是重复的。
       收 setwin 而不是 title:setwin 不是 title 的子元素,它是 layer 容器的兄弟
       节点(layer.js 生成的标记里排在 content 后面),靠 position:absolute 定位到
       标题栏位置上浮着。
       标题栏占的 40px 照旧由 layer 从 iframe 高度里扣,不用另外补。 */
    .layui-layer.app-layer.is-max .layui-layer-setwin {
      display: none;
    }

    /* 最大化时标题栏整格透掉,桌面从那一格透上来。
       得透两层,少一层都看不见效果:
         1) 容器在标题那一格的底色 —— 窗口那层 #1c1e28 是画在整个容器上的,
            只透下面那条标题自身的话,露出来的还是同一个 #1c1e28,等于没动;
         2) 标题自己那层 6% 的白底(下面那条),它是给"窗口浮在桌面上"用的,
            留在这儿会在这格上再糊一层淡白,也不是全透。
       这一格正好整个藏在任务栏后面(位置见上面 is-max 那条),透掉之后任务栏
       后面就是壁纸而不是一块窗口底色 —— 否则任务栏上下是两截:顶上 8px 透着
       壁纸,往下 40px 压着一块深色。
       渐变的 40px 从窗口边框的外沿量起(background-origin: border-box)。默认
       是从边框内侧量,整条会往下错 1px,于是标题栏最底下那一行成了透的,在
       任务栏下沿底下露出一条 1px 的亮线。这条渐变里的 #1c1e28 要跟 .app-layer
       的 background 保持一致。 */
    .layui-layer.app-layer.is-max {
      background: linear-gradient(to bottom, transparent 0 40px, #1c1e28 40px);
      background-origin: border-box;
    }

    /* 标题那条自己的白底。选择器和上面那条基础规则差一个 .is-max(0,4,0 对
       0,3,0),压得住它。40px 的高度照旧留着 —— 它不参与外观,是 layer 从
       iframe 高度里扣的那一格。 */
    .layui-layer.app-layer.is-max .layui-layer-title {
      background: transparent;
    }

    /* 标题栏:压到 40px */
    .layui-layer.app-layer .layui-layer-title {
      height: 40px;
      line-height: 40px;
      /* 右上角一共 4 个按钮(刷新 最小化 最大化 关闭),右边留够 */
      padding: 0 122px 0 14px;
      background: rgba(255, 255, 255, .06);
      border-bottom: 0;
      border-radius: 0;
      color: #fff;
      font-size: 13px;
    }

    /* 右上角按钮组:layer 默认的 top:16px 是按 50px 标题栏算的,跟着收 */
    .layui-layer.app-layer .layui-layer-setwin {
      top: 12px;
      right: 12px;
    }

    .layui-layer.app-layer .layui-layer-setwin span {
      color: #fff;
      border-radius: 4px;
    }

    .layui-layer.app-layer .layui-layer-setwin span:hover {
      background: rgba(255, 255, 255, .14);
    }

    /* 最小化的一横、最大化的方块原本是深色描边,换成白的,悬停用主题蓝 */
    .layui-layer.app-layer .layui-layer-setwin .layui-layer-min:before {
      border-bottom-color: #fff;
    }

    .layui-layer.app-layer .layui-layer-setwin .layui-layer-min:hover:before {
      background-color: var(--accent);
    }

    .layui-layer.app-layer .layui-layer-setwin .layui-layer-max:before,
    .layui-layer.app-layer .layui-layer-setwin .layui-layer-max:after {
      border-color: #fff;
    }

    .layui-layer.app-layer .layui-layer-setwin .layui-layer-max:hover:before,
    .layui-layer.app-layer .layui-layer-setwin .layui-layer-max:hover:after {
      border-color: var(--accent);
    }

    /* 关闭:hover 变红,和原来的 .win-close 一致 */
    .layui-layer.app-layer .layui-layer-setwin .layui-layer-close {
      color: #fff;
    }

    .layui-layer.app-layer .layui-layer-setwin .layui-layer-close:hover {
      background: #e81123;
      opacity: 1; /* layer 默认 hover 是整体降透明度,这里换成底色 */
    }

    /* 刷新按钮:自己插进 layer 的按钮组里,尺寸跟着 .layui-layer-setwin span 走,
       这里只补字体 —— 它是普通文本,不在 layer 的图标字体里 */
    .layui-layer.app-layer .layui-layer-setwin .app-refresh {
      font-family: "Segoe UI Symbol", "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
    }

    /* 右下角拉伸点:layer 默认是个透明的 15×15,画个斜角让它看得见 */
    .layui-layer.app-layer .layui-layer-resize {
      width: 16px;
      height: 16px;
      background: linear-gradient(135deg, transparent 0 50%, rgba(255, 255, 255, .35) 50% 100%);
      border-bottom-right-radius: 10px;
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
      /* 任务栏和开始菜单要永远压在所有 layer 之上(窗口是自己发的号 1000+,
         确认框/提示是 layer 默认的 19891014+),所以直接用 2e7 这一档。
         layer 的 z 要涨到 2e7 得开十万次弹层,实际到不了。 */
      z-index: 20000000;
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
      margin-right: 6px;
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

    /* 站点图标（vb_option.instance_icon，设置页「站点管理」tab 改的就是它）。
       藏/放的规矩跟上面的站名一模一样：同一个接口一起回来，一起放出来，
       不然会先闪一下那个 🪟 兜底再换成真图标。
       用 visibility 而不是 display：留占位，图标出现时不会把站名挤着挪一下 */
    #btn-start .brand-icon {
      display: flex;
      align-items: center;
      visibility: hidden;
    }

    #btn-start .brand-icon.ready {
      visibility: visible;
    }

    /* 库里配的是站内图片路径，渲染成 img，按按钮上那个 emoji 的字号对齐。
       object-fit: contain —— 方图图标不一定，给死宽高总比让它自己撑变形稳。
       圆角是给方图标的：站里配的多半是方形 logo，直角贴在任务栏上太硬 */
    #btn-start .brand-icon img {
      display: block;
      width: 20px;
      height: 20px;
      object-fit: contain;
      border-radius: 4px;
    }

    #tb-center {
      flex: 1;
      display: flex;
      justify-content: flex-start;
      gap: 6px;
    }

    /* 任务栏里的窗口按钮:图标 + 应用名 */
    .tb-app {
      /* 原来是固定 40px 的方块,加上名字后按内容撑开 */
      width: auto;
      height: 40px;
      padding: 0 11px;
      gap: 7px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      cursor: pointer;
      font-size: 18px; /* 图标那一格的字号 */
      border: 0;
      background: transparent;
      position: relative;
    }

    .tb-app .tb-name {
      color: #fff;
      font-size: 13px;
      white-space: nowrap;
    }

    /* 图标这一格。bar 挂在这上面而不是整个按钮上 —— 按钮现在有名字了,
       挂在按钮上会跑到"图标+名字"的居中位置,不是图标头上。
       这一格撑满 40px 的按钮高(里面的 emoji 自己居中),所以下面 bar 的
       top: 3px 还是从按钮顶边算起,和加名字之前一样。
       水平方向不给 left/right,绝对定位的静态位置就由 justify-content 定,
       于是 bar 永远是图标这一格的正中,宽度怎么改都不用跟着调。 */
    .tb-app .tb-icon {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100%;
    }

    .tb-app:hover {
      background: rgba(255, 255, 255, .12);
    }

    /* 最前面那个窗口的按钮整个进"选中"态:底色比 hover 再实一档,
       和下面那条蓝 bar 一起表示"就是它"。
       写在 :hover 后面 —— 两者特异性一样,靠源码顺序压住 hover,
       否则鼠标划过当前窗口时底色反而会变浅。 */
    .tb-app.active {
      background: rgba(255, 255, 255, .18);
    }

    /* 打开着就有一条 bar:在跑但没在最前面的显示灰色(短),最前面那条是主题蓝(长) */
    .tb-app .tb-icon::after {
      content: '';
      position: absolute;
      top: 3px;
      width: 8px;
      height: 3px;
      border-radius: 2px;
      background: rgba(255, 255, 255, .35);
    }

    .tb-app.active .tb-icon::after {
      width: 16px;
      background: var(--accent);
    }

    /* ===== 任务栏最右那两个按钮(并排窗口 / 换壁纸) =====
       钉在任务栏最右缘:壁纸按钮是流的最后一个子项,#taskbar 的 padding box 原点
       就在屏幕边缘,所以它的右边缘正好停在任务栏那 12px 内边距上;并排按钮紧挨在
       它左边一格。
       窗口最大化时整排往左让 200px,给 #tb-winctl 那排控制按钮腾地方 —— 它俩比
       搜索框更靠右,不让的话会被那排按钮直接压住。
       让位只挂在壁纸按钮上就够了:两个按钮是相邻的 flex 项,壁纸那个被 margin-right
       顶走多少,前面那个跟着退多少。
       用 margin-right 顶出去:它占的正是"最后一个 flex 项右边"这个位置
       (#tb-center 是 flex:1,少掉的空间从它身上扣)。 */
    #tb-wallpaper {
      transition: margin-right .18s;
    }

    #tb-wallpaper.push-left {
      margin-right: 200px;
    }

    /* 那个 ◫ 是普通符号不是 emoji,和 #tb-winctl 那排按钮同一个理由:交给 Symbol
       字体,.tb-btn 那套字体里不一定有这一格 */
    #tb-split {
      font-family: "Segoe UI Symbol", "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
    }

    /* ===== 任务栏搜索框 =====
       标记是从前台顶栏搬过来的(那边靠抖音的 client-entry 样式表撑),这里不引
       整张表 —— 它的全局 reset 会把任务栏和窗口样式冲掉 —— 外观全部自己写。
       class 名沿用抖音那套混淆过的:标记和控制台顶栏是同一份,改名字那边就对不上。
       配色按桌面这套来:比任务栏(.72 的黑)亮一档的淡白底、1px 淡白描边、
       窗口那档的 10px 圆角。 */
    #tb-search {
      /* 让开最右那两个 40px 的按钮(并排 / 壁纸):壁纸那个右边缘停在 12px、
         并排那个的左边缘到 92px,这里再加 6px 间隙,搜索框右边缘就压在它们左边。
         (任务栏是 left:0/right:0 的定位祖先且没有边框,它的 padding box 原点
         就在屏幕边缘,所以这些数直接对着屏幕右缘量。) */
      position: absolute;
      right: 98px;
      top: 50%;
      transform: translateY(-50%);
      /* 窗口按钮同层时默认按 DOM 顺序绘制,给个 z-index 保证搜索框压在上面 */
      z-index: 1;
      width: 360px;
      /* 上限跟着放宽,否则窄屏上 30vw 会把这个宽度卡回去 */
      max-width: 46vw;
      /* 36 而不是撑满 40:上下各留 6px,在这条 48px 的任务栏里不顶天立地 */
      height: 36px;
      background: rgba(255, 255, 255, .10);
      border: 1px solid rgba(255, 255, 255, .16);
      border-radius: 10px;
      /* right 也进 transition:下面那条左移要滑过去,不然是原地跳一下 */
      transition: background .18s, border-color .18s, box-shadow .18s, right .18s;
    }

    /* 有最大化窗口时,任务栏最右边会浮出 #tb-winctl 那排控制按钮(从 right:12px
       往左铺开约 172px),那两个按钮(壁纸身上挂的 .push-left 把并排那个一起带走)
       和搜索框各往左让 200px,避免压在它上面。
       显隐由 syncTaskbar 切 .push-left,和 #tb-winctl 的 .open 同一个条件。 */
    #tb-search.push-left {
      right: 298px;
    }

    /* 悬停整块亮一档。原来那套是两层结构:悬停时外层底色和描边全撤掉、改由内层
       补一圈 2px 白框,整块会突然换副样子;这里只提亮,不动结构 */
    #tb-search:hover {
      background: rgba(255, 255, 255, .16);
      border-color: rgba(255, 255, 255, .28);
    }

    /* 聚焦:描边换成主题蓝,外面再罩一圈淡淡的光。:focus-within 挂最外层就够了,
       里面能聚焦的只有那个 input,不用管它嵌了几层。
       写在 :hover 后面 —— 两者特异性一样,靠源码顺序压住悬停态 */
    #tb-search:focus-within {
      background: rgba(255, 255, 255, .16);
      border-color: var(--accent);
      /* --accent 的淡版。rgba() 里塞不进 var(),这里写死同一个色号,只是带透明度 */
      box-shadow: 0 0 0 3px rgba(33, 116, 255, .3);
    }

    /* 这一层只是"输入区 + 分隔线 + 按钮"的一行 flex,外观全在外层 */
    #tb-search .zJtEQV6E {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
    }

    #tb-search .e87TTjIw {
      height: 100%;
      flex: 1;
      /* flex 子项默认 min-width:auto,input 的固有宽度会把这一层顶破 */
      min-width: 0;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
      z-index: 50;
    }

    #tb-search .st2xnJtZ {
      width: 100%;
      height: 100%;
      margin: 0;
      padding: 0 12px;
      border: none;
      outline: none;
      background: 0 0;
      color: #fff;
      /* 跟任务栏上的应用名(.tb-name)同档 —— 原来照搬的 16px 在这条 48px
         高的栏里太大,把输入框撑得比旁边的按钮还抢眼 */
      font-size: 13px;
      z-index: 100;
    }

    #tb-search .st2xnJtZ::placeholder {
      color: rgba(255, 255, 255, .38);
      opacity: 1;
    }

    /* 输入框和搜索按钮之间的竖线。原来悬停时会整条消失,没道理,这里一直留着 */
    #tb-search .WZCQdK95 {
      flex: none;
      width: 1px;
      height: 16px;
      background: rgba(255, 255, 255, .16);
    }

    /* 搜索按钮:不顶满高,四周留出边距,看着是一枚压在框里的按钮,而不是框的一角。
       悬停填主题蓝 —— 和"当前窗口"那条高亮同一个色 */
    #tb-search .JMEzcqbO {
      flex: none;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 4px;
      height: 26px;
      margin: 0 5px;
      padding: 0 12px;
      border: none;
      border-radius: 7px;
      background: 0 0;
      color: #fff;
      cursor: pointer;
      transition: background .18s;
    }

    #tb-search .JMEzcqbO:hover {
      background: var(--accent);
    }

    /* 放大镜。原来是标签上的 inline font-size:18px,挪出来和文字一起调 */
    #tb-search .btn-icon {
      font-size: 14px;
      line-height: 1;
    }

    #tb-search .btn-title {
      font-size: 13px;
      line-height: 1;
      user-select: none;
    }

    /* 任务栏右侧原先是"最大化窗口的图标+标题+控制按钮",窗口改由 layer 管之后
       标题和按钮都跟着窗口走,标题栏那块整段删掉了。这里只把控制按钮请回来:
       窗口最大化时铺满整屏,鼠标常在屏幕下半部分,不用再跑回窗口右上角点。
       显隐由 syncTaskbar 切 .open —— 只在有最大化窗口时出现(见 topMaxedWin)。
       4 个按钮装在一层底 + 一圈描边里,读起来是一整个"标签",而不是 4 个散在
       任务栏右端的孤立按钮。

       这块自己不挂在任务栏里,直接 fixed 到屏幕上 —— 节点也一并从 #taskbar
       里搬了出来(见 body 里的标记)。原因是 #taskbar 有 backdrop-filter,那
       东西会让任务栏成为 fixed 后代的包含块,留在里面 fixed 出来的是"相对任
       务栏定位"而不是相对视口。落点还是原来那个:右端留 12px(任务栏的
       padding),下沿压在任务栏下沿上,接住最大化窗口那条顶边。 */
    #tb-winctl {
      display: none;
      position: fixed;
      right: 12px;
      /* 这里 100% 是视口高,下沿停在 y = --taskbar-h 那一线上,再往下 1px ——
         压住最大化窗口那条 1px 顶边,不让它在块子底下露出一道。不写 top 是
         因为高度由内容撑出来,没必要知道它究竟多高 */
      bottom: calc(100% - var(--taskbar-h) - 1px);
      /* 它占的正是任务栏那一条,得压在任务栏之上才看得见(任务栏 2e7) */
      z-index: 20000001;
      gap: 2px;
      padding: 2px;
      border: var(--win-max-top-border);
      /* 底下那条不要,圆角也只留上面两个:下面就是最大化窗口的顶边,底边和
         下面两个圆角留着的话,这块就成了浮在任务栏里的一枚药丸,而不是自上
         往下"开口"的一块 */
      border-bottom: 0;
      border-radius: 10px 10px 0 0;
      /* 实色:原来是 rgba(255,255,255,.08) 压在任务栏那层半透明玻璃上,
         后面的任务栏和壁纸会透出来。取的就是那层的合成结果,看着跟以前
         差不多;想更亮/更暗直接改这一个值 */
      background: #2c2e3c;
    }

    #tb-winctl.open {
      display: flex;
    }

    /* 最大化窗口同时就是当前窗口时,顶上压一条主题蓝 —— 跟任务栏窗口按钮那条
       激活蓝 bar 是一个意思,表示"这块控制的就是最前面那个窗口"。
       用 ::before 盖上去,不是改 border-top:上面那条 1px 白描边是"非当前"状态
       要用的,改成 3px 蓝会把 40px 的按钮往下挤 2px。
       顶边下移 3px:绝对定位的偏移从 padding box 量起,0 就是贴着上边框内侧,
       这里再往下让 3px。不能给负的 —— 那会盖掉 1px 的上边框,块子顶上那圈
       描边就断了。3px 正好是块子 padding(2px)再往按钮上压 1px,按钮里那点
       顶边本来也是空的,不挡东西。
       左右各缩掉一点,两头留白,让它是块子顶上居中的一条,不是把顶边整条
       描蓝。想再短/再长就调这两个百分比,给 0 就是顶边通铺。
       圆角跟 .tb-app .tb-icon::after 那条蓝 bar 一样取 2px —— 高度同样只有
       3px,浏览器会把 2px 压成 1.5px,四个角一起圆。 */
    #tb-winctl.is-current::before {
      content: '';
      position: absolute;
      top: 2px;
      left: 5%;
      right: 5%;
      height: 3px;
      border-radius: 2px;
      background: var(--accent);
    }

    /* 复用 .tb-btn 的 40×40 方块,只收字号、换套带符号的字体 */
    #tb-winctl .tb-ctl {
      font-size: 16px;
      /* 这几个是普通符号不是 emoji,.tb-btn 那套字体里不一定齐,交给 Symbol 字体
         (和窗口里那个 .app-refresh 的 ↻ 同一个理由) */
      font-family: "Segoe UI Symbol", "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
    }

    /* ===== 开始菜单 ===== */
    #start-menu {
      position: absolute;
      left: 10px;
      top: calc(var(--taskbar-h) + 10px);
      width: 480px;
      max-height: 70vh;
      padding: 12px;
      background: rgba(28, 30, 40, .92);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border: 1px solid rgba(255, 255, 255, .1);
      border-radius: 12px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, .5);
      display: none;
      z-index: 20000001; /* 只在任务栏之上(见 #taskbar 的说明) */
    }

    #start-menu.open {
      display: flex;
      flex-direction: column;
    }

    /* 「最近使用」这一块(标题 + 一行格子)。不参与伸缩,不然列表撑满时它先被压扁。
       一个应用都没点过时整块藏起来(见 JS 的 renderRecent)。
       跟下面的「全部」之间留一点空:grid 自己的行距才 4px,两栏会粘在一起 */
    #start-menu .sm-recent {
      flex: none;
      margin-bottom: 8px;
    }

    /* 图标格子(图标在上、文字在下),「最近使用」和「全部」两个列表共用这份排布 */
    #start-menu .sm-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 4px;
    }

    /* 应用列表:高度钉成 3 行图标,多出来的在这一层滚,"退出"留在外面钉在底部。
       一行 = .sm-item 上下 padding(10×2)+ 图标 36 + 图标与名字的间距 6 + 名字一行,
       3 行再加两个 4px 行距(见 .sm-grid 的 gap)≈ 242,末尾再留 20 松量。
       高矮直接改这一个数;改字号或图标大小时也要跟着重算。
       flex 那几条还留着:菜单本身有 70vh 封顶(见 #start-menu),屏幕矮到装不下时
       总得有个能缩的,正常情况用不上。min-height 必须归零 —— flex 子项默认是 auto
       (即内容高),不归零它顶多缩到内容高,整个菜单会被撑破 */
    #start-menu .sm-list {
      flex: 1 1 auto;
      min-height: 0;
      height: 262px;
      overflow-y: auto;
      /* Firefox 只认这两条,没有 ::-webkit-scrollbar。Chromium 认了这两条之后
         就不再走下面那组 -webkit 规则(滑块颜色一致,只是没有 hover 变亮) */
      scrollbar-width: thin;
      scrollbar-color: rgba(255, 255, 255, .14) transparent;
    }

    /* 滚动条:跟应用页(file/documents/note 那几页)同一套 —— 细、透明轨、
       半透明白滑块。不写的话浏览器画的是系统浅色滚动条,压在深色菜单上很跳 */
    #start-menu .sm-list::-webkit-scrollbar {
      width: 8px;
    }

    #start-menu .sm-list::-webkit-scrollbar-track {
      background: transparent;
    }

    #start-menu .sm-list::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .14);
      border-radius: 8px;
    }

    #start-menu .sm-list::-webkit-scrollbar-thumb:hover {
      background: rgba(255, 255, 255, .24);
    }

    /* 分区标题("全部"、"最近打开")。跟分隔线、页脚一样不参与伸缩,不然列表撑满时
       先被压扁的是这行字 */
    #start-menu .sm-title {
      flex: none;
      color: rgba(255, 255, 255, .6);
      font-size: 14px;
      padding: 4px 8px 8px;
    }

    /* 图标在上、文字在下:竖着排,两行都居中 */
    #start-menu .sm-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      padding: 10px 4px;
      border-radius: 8px;
      color: #fff;
      font-size: 12px;
      text-align: center;
      cursor: pointer;
    }

    #start-menu .sm-item:hover {
      background: rgba(255, 255, 255, .1);
    }

    /* 格子不算宽(5 列下来约 88px),长名字让它省略而不是把格子撑开 */
    #start-menu .sm-item > span:last-child {
      max-width: 100%;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    #start-menu .sm-item .icon {
      font-size: 36px;
      line-height: 1;
    }

    /* 页脚:与上面的应用列表之间用一条分隔线隔开。
       分隔线不参与伸缩(flex 子项默认可压缩),否则列表撑满时先被压扁的是
       这条 1px 的线 */
    #start-menu .sm-sep {
      flex: none;
      height: 1px;
      margin: 8px 4px;
      background: rgba(255, 255, 255, .12);
    }

    /* 页脚这一行:左边是"头像 + 名字",右边是小退出按钮。同样不参与伸缩,钉在底部 */
    #start-menu .sm-foot {
      flex: none;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 0 4px;
    }

    /* 退出是个小按钮,不再占满整行 */
    #start-menu .sm-logout {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 5px 10px;
      border: 1px solid rgba(255, 255, 255, .18);
      border-radius: 6px;
      color: #fff;
      font-size: 12px;
      cursor: pointer;
    }

    #start-menu .sm-logout .icon {
      font-size: 14px;
    }

    /* 悬停变红,和普通应用区分开(与窗口关闭按钮同一个红) */
    #start-menu .sm-logout:hover {
      background: #e81123;
      border-color: #e81123;
    }

    /* 用户名:头像 + 名字合起来是一个按钮,点了等同于点"我的主页"(见下方 JS)。
       弱化处理,别抢"退出"的注意力 */
    #start-menu .sm-user {
      display: flex;
      align-items: center;
      gap: 6px;
      min-width: 0;
      padding: 5px 10px;
      border-radius: 6px;
      color: rgba(255, 255, 255, .6);
      font-size: 12px;
      cursor: pointer;
    }

    #start-menu .sm-user:hover {
      background: rgba(255, 255, 255, .1);
      color: #fff;
    }

    /* 头像(与 app/homepage.html 的资料头同一张图),圆形裁切。
       宽高要一起给:只改高度的话 border-radius:50% 会把它拉成椭圆 */
    #start-menu .sm-avatar {
      flex: none;
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
    }

    #start-menu .sm-user span {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* ===== 确认框(layer.confirm,skin: dt-dialog) =====
       替代原生 confirm():原生弹窗是浏览器画的白框,和这套深色桌面不是一套皮。
       配色跟提示条一致,但它是模态的,所以要遮罩。 */
    .layui-layer.dt-dialog {
      min-width: 300px;
      max-width: 80vw;
      background: rgba(28, 30, 40, .96);
      border: 1px solid rgba(255, 255, 255, .14);
      border-radius: 12px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, .55);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      color: #fff;
    }

    .layui-layer.dt-dialog .layui-layer-content {
      padding: 22px 22px 20px;
      font-size: 14px;
      line-height: 1.5;
      text-align: center;
    }

    /* layer 的按钮在 DOM 里是 [确定, 取消];倒过来排,画面上仍是
       原来的「取消 左 / 确定 右」,yes/btn2 的语义也不用跟着换 */
    .layui-layer.dt-dialog .layui-layer-btn {
      display: flex;
      flex-direction: row-reverse;
      justify-content: flex-start; /* row-reverse 下 flex-start = 贴右 */
      padding: 0 22px 20px;
    }

    .layui-layer.dt-dialog .layui-layer-btn a {
      min-width: 88px;
      height: 32px;
      line-height: 30px; /* 32 减去上下各 1px 边框 */
      margin: 0 0 0 10px;
      padding: 0 16px;
      border: 1px solid rgba(255, 255, 255, .22);
      border-radius: 6px;
      background: rgba(255, 255, 255, .10);
      color: #fff;
      font-size: 13px;
      text-align: center;
    }

    .layui-layer.dt-dialog .layui-layer-btn a:hover {
      background: rgba(255, 255, 255, .18);
      opacity: 1; /* layer 默认 hover 是整体降透明度,这里换成底色 */
    }

    /* 主按钮用主题蓝,与任务栏高亮、开始菜单选中同色 */
    .layui-layer.dt-dialog .layui-layer-btn .layui-layer-btn0 {
      background: var(--accent);
      border-color: var(--accent);
    }

    .layui-layer.dt-dialog .layui-layer-btn .layui-layer-btn0:hover {
      background: #3b86ff;
      border-color: #3b86ff;
    }

    /* ===== 提示条(layer.msg,skin: dt-toast) =====
       layer.msg 的默认皮肤 .layui-layer-msg 是白底灰边的,这里换成原来 #toast 的深色 */
    .layui-layer.dt-toast {
      min-width: 0;
      background: rgba(20, 20, 28, .85);
      border: 1px solid rgba(255, 255, 255, .12);
      border-radius: 8px;
      box-shadow: none;
    }

    .layui-layer.dt-toast .layui-layer-content {
      padding: 10px 18px;
      font-size: 13px;
      line-height: 1.4;
      color: #fff;
    }

    /* ===== 并排窗口的选择面板(layer.open,skin: dt-dialog dt-split) =====
       壳子整套沿用确认框那条(底、描边、圆角、遮罩),这里只把内容区从那行居中的
       话改成一份列表。这条必须排在确认框那条后面:两者特异性一样(0,3,0)。 */
    .layui-layer.dt-split .layui-layer-content {
      padding: 16px;
      text-align: left;
    }

    /* 标题条:layer 默认是浅底深字,压在深色对话框上很突兀,跟面板同色。
       —— 确认框那边干脆没有标题(title: false),这个面板要靠标题说明它是干什么的 */
    .layui-layer.dt-split .layui-layer-title {
      height: 40px;
      line-height: 40px;
      padding: 0 14px;
      border-bottom: 1px solid rgba(255, 255, 255, .10);
      border-radius: 12px 12px 0 0;
      background: transparent;
      color: #fff;
      font-size: 13px;
    }

    .dt-split-hint {
      margin-bottom: 10px;
      font-size: 12px;
      line-height: 1.6;
      color: rgba(255, 255, 255, .6);
    }

    /* 一行一个窗口:图标 + 名字 + 右端那个"左/右"角标 */
    .dt-split-item {
      display: flex;
      align-items: center;
      gap: 8px;
      height: 38px;
      padding: 0 10px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 13px;
      color: #fff;
    }

    .dt-split-item:hover {
      background: rgba(255, 255, 255, .10);
    }

    .dt-split-item .icon {
      flex: none;
      font-size: 16px;
    }

    /* 名字长了就截断,别把右端那个角标挤出去 */
    .dt-split-item .name {
      flex: 1;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    /* 选中后右端冒出来的角标,写明这个窗口会摆到哪半边。没选中的行上是空的,
       所以默认不显示 —— 留着位置的话每行右端都会空出一块 */
    .dt-split-item .side {
      display: none;
      flex: none;
      height: 20px;
      padding: 0 8px;
      border-radius: 4px;
      background: var(--accent);
      font-size: 12px;
      line-height: 20px;
    }

    .dt-split-item .side.on {
      display: block;
    }
  </style>
</head>

<body>

  <!-- 首屏。启动那几个接口都回来之后由 bootReady 连 #desktop 一起换掉（见 JS 里的「首屏闸门」），
       所以在 #desktop 外面 —— 里面是藏着的 -->
  <div id="boot-loading"><i class="layui-icon layui-icon-loading-1 layui-anim layui-anim-rotate layui-anim-loop"></i>加载中</div>

  <div id="desktop">
    <div class="icon-area" id="icon-area"></div>

    <!-- 任务栏 -->
    <div id="taskbar">
      <!-- 站名由 JS 调 /desktop/loadInstanceName 取（见文件末尾），标签先留空 -->
      <button class="tb-btn" id="btn-start" title="开始"><span class="brand-icon" id="brand-icon">🪟</span><span class="brand-text" id="brand-text"></span></button>
      <div id="tb-center"></div>
      <!-- 桌面操作(原右键菜单)。放在流的末尾,钉在任务栏最右缘;
           搜索框是绝对定位的,给它让出了两个按钮位(见 #tb-search 那条) -->
      <button class="tb-btn" id="tb-split" title="并排两个窗口">◫</button>
      <button class="tb-btn" id="tb-wallpaper" title="更换壁纸">🖼️</button>
      <!-- 搜索框(与后台控制台顶栏同款,见上面内联的样式) -->
      <div id="tb-search" class="QSoEc32i r93Su0FH">
        <div class="zJtEQV6E sCTX2ddh fiCBehRA MHsbLvCs">
          <div class="e87TTjIw">
            <input class="st2xnJtZ YIde9aUh" type="text" maxlength="100" placeholder="搜索歌谱、音频和视频" value="">
          </div>
          <div class="WZCQdK95"></div>
          <button class="JMEzcqbO Sg1meWK5" type="button">
            <span class="btn-icon">🔍️</span>
            <span class="btn-title">搜索</span>
          </button>
        </div>
      </div>
    </div>

    <!-- 最大化窗口的控制按钮,按钮由 JS 建(见文件末尾),平时是收起来的。
         故意不放在任务栏里:它 fixed 到屏幕上(见上面 #tb-winctl 那条),
         而任务栏的 backdrop-filter 会成为 fixed 后代的包含块。 -->
    <div id="tb-winctl"></div>

    <!-- 开始菜单 -->
    <div id="start-menu"></div>
  </div>

  <script>
    // ===== 链接清单(与后台控制台左侧导航一致) =====
    var APPS = [
      // width / height 都可省,省了就用默认的 72% / 74%。
      // height 用整数百分比(别用 calc):layer 的窗口 resize 只在 area 能匹配
      // /^\d+%$/ 时才重算 iframe 高度,写成 calc 的话浏览器一变尺寸窗口就会脱节。
      // 设置页是"左标签 + 右面板"的表单,
      // 用不上默认那点宽度,按 72% 撑开整屏反而散,这里单独收窄。
      // 取 min() 而不是写死 760px:窄屏上仍按 72% 走,不然窗口会顶出屏幕。
      { name: '设置', icon: '⚙️', url: '/app/settings.html', width: 'min(760px, 72%)' },
      { name: '视频', icon: '📽️', url: '/app/videos.html' },
      { name: '文件库', icon: '🗄️', url: '/app/file.html' },
      { name: '文档', icon: '📄', url: '/app/documents.html' },
      { name: '工作空间', icon: '🗂️', url: '/app/workspace.html' },
      { name: '笔记', icon: '📒', url: '/app/note.html' },
      // 题库是"260px 侧栏 + 内容区"的框架,默认那点高度把四块压得太扁,
      // 宽度又白送出去一圈。这里拉高、收窄,四块才有正经的版面。
      // 宽度取 min() 而不是写死:窄屏上仍按 72% 走,不然窗口会顶出屏幕。
      { name: '题库', icon: '📚', url: '/app/tiku.html', width: 'min(1080px, 72%)', height: '92%' },
      { name: 'Wiki', icon: '📖', url: '/app/wiki/index.html' },
      { name: '可类云SE', icon: '🆑', url: '/app/se.html' },
      { name: '贪吃蛇', icon: '🐍', url: '/app/snake.html' },
      // 二维码页只有一行标题、一个输入框和一张二维码,默认 72% 撑得太宽,
      // 内容全挤在中间一条竖线上,这里收窄到跟二维码本身差不多宽。
      // 下限取 420px:标题是 30px 的字,再窄就换行了;窄屏仍按 72% 走。
      // noMax / noResize:页面内容跟窗口一样宽是固定死的,放大和拉伸都只是把
      // 二维码周围的留白拉长,所以既不给最大化按钮,也不给右下角的拉伸点。
      { name: '二维码', icon: '📱', url: '/app/qrcode.html', width: 'min(420px, 72%)', noMax: true, noResize: true },
      { name: '我的主页', icon: '👤', url: '/app/homepage.html' },
      { name: '全员', icon: '👥', url: '/app/members.html' },
      { name: '广场', icon: '🎪', url: '/app/expo.html' },
      { name: '房间规划', icon: '📐', url: '/app/plan_your_room.html' },
      // 不是后台那套 /app/ 页面,是独立的静态 H5 页(public/h5_audio/)。
      // 手机版布局(正文 max-width 560px),窗口按手机比例收窄拉高 —— 默认的
      // 72% × 74% 在宽屏上会把内容摊成中间一条竖线。
      // 高度上限取 90%:窗口 top 固定在任务栏下 68px,再高在矮屏上会顶出屏幕底。
      // noMax / noResize:同二维码,内容是手机版固定布局,放大和拉伸只把留白拉长。
      { name: '音频', icon: '🎵', url: '/h5_audio/index.html', width: 'min(480px, 72%)', height: '90%', noMax: true, noResize: true }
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
      startMenu = $('start-menu');

    var layer = null; // 等 layui.use 的回调(见文件末尾)
    var $jq = null; // layer 自带的 jQuery,用在必须摘掉 layer 事件的地方
    var selected = null;
    var winCount = 0; // 级联偏移计数
    var TASKBAR_H = $('taskbar').offsetHeight || 48; // 任务栏高度(窗口避免被遮挡)
    var WIN_Z = 1000; // 窗口 z-index 号段起点(见 raiseWin)
    var wins = {}; // url -> { app, index, layero, geo, maxed, minimized }
    var winOrder = []; // 窗口 url,末尾 = 最前
    var taskBtns = {}; // url -> 任务栏按钮
    var winCtl = $('tb-winctl'); // 任务栏最右侧那排"最大化窗口"控制按钮
    var searchBox = $('tb-search'); // 任务栏搜索框,那排按钮露出来时给它让位
    var wallpaperBtn = $('tb-wallpaper'); // 最右那个壁纸按钮,同理(它更靠右,先被压住)

    // ===== 首屏闸门 =====
    // 启动时发的那几个接口都回来了,#desktop 才从 visibility 里放出来(见那条样式),
    // 同时把那个「⟳ 加载中」摘掉。等齐再画,而不是先画个没有数据的桌面、再一样样
    // 补上去。
    // 数的是"走完"不是"成功":每个链自己都兜了 catch,失败的照样会调到这里 ——
    // 否则任一个接口挂住,桌面就永远藏着,那句加载中也就一直挂在那儿了。
    var BOOT_TOTAL = 3; // 成员数 / 站名 / 壁纸,三处 fetch 的链尾各调一次 bootReady
    var bootDone = 0;

    function bootReady() {
      if (++bootDone < BOOT_TOTAL) return;
      desktop.classList.add('ready');
      $('boot-loading').remove();
    }

    // ===== 桌面图标 =====
    var membersApp = null; // 「全员」那条（见下面那段 fetch）
    var membersLabel = null; // 它的图标文字节点
    APPS.forEach(function(app) {
      var div = document.createElement('div');
      div.className = 'desktop-icon';
      div.tabIndex = 0;
      div.title = app.name + ' (' + app.url + ')';
      div.innerHTML = '<div class="icon">' + app.icon + '</div><div class="label">' + app.name + '</div>';
      if (app.url === '/app/members.html') {
        membersApp = app;
        membersLabel = div.querySelector('.label');
      }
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

    // 「全员」后面缀的数是库里的用户数，跟 public/app/members.html 走同一个 /users/members。
    // 桌面页本身不查库（见 Index::index 的注释），所以照站名那套在前端取。
    // 取不到就还是光秃秃的「全员」—— 少个数字不值得让桌面变样，也不弹提示。
    // 改的是 app.name 本身：图标文字是自己拼的，窗口标题（openApp）和任务栏按钮
    // （addTaskBtn）都是开的时候现读 app.name，改这一处三边一起变。
    (function() {
      // 没有这一项也得把闸门放掉,不然桌面永远出不来
      if (!membersApp) { bootReady(); return; }
      var headers = {};
      // 和 public/app/members.html 同一套：token 放 localStorage，走 Authorization 头
      var token = localStorage.getItem('access_token');
      if (token) headers['Authorization'] = 'Bearer ' + token;

      fetch('/users/members', { headers: headers })
        // 401 走的是 HTTP 200（见 die_json），fetch 不会 reject，业务码得自己判；
        // body 为空时 .json() 会抛错，一并兜住
        .then(function(res) { return res.json().catch(function() { return null; }); })
        .then(function(res) {
          // members.html 只认 code，这里连 data 一起判：拿不到数组就没得数
          if (!res || res.code !== 200 || !res.data) return;
          membersApp.name += '(' + res.data.length + ')';
          membersLabel.textContent = membersApp.name;
        })
        .catch(function() {})
        .then(function() { bootReady(); });
    })();

    function selectIcon(el) {
      if (selected) selected.classList.remove('selected');
      selected = el;
      if (el) el.classList.add('selected');
      if (el) el.focus();
    }

    // ===== 任务栏站名 + 站点图标 =====
    // 库里没配 instance_name 时的兜底，沿用改版前写死在任务栏上的品牌文字
    var DEFAULT_INSTANCE_NAME = '可类云';
    var brandText = $('brand-text');
    var brandIcon = $('brand-icon');

    function setInstanceName(v) {
      var name = String(v == null ? '' : v).trim() || DEFAULT_INSTANCE_NAME;
      brandText.textContent = name;
      // 标签页标题跟着站名走。取值和兜底都跟任务栏那一处共用，不再另写一份
      document.title = name;
      brandText.classList.add('ready'); // 藏着的样式等这一步放出来，见 .brand-text 的 visibility
    }

    // 标签页上的 favicon 跟着站点图标走，跟按钮上那个是同一张图。
    // head 里本来没有 <link rel="icon">（浏览器会自己去要 /favicon.ico），
    // 所以这里现建一个 —— 节点只建一次，换图标时改 href，不越插越多
    var faviconLink = null;

    function setFavicon(url) {
      if (!faviconLink) {
        faviconLink = document.createElement('link');
        faviconLink.rel = 'icon';
        document.head.appendChild(faviconLink);
      }
      faviconLink.href = url;
    }

    // 站点图标存在 vb_option.instance_icon，值是一条站内图片路径（Manage::normalizeIcon
    // 只让存站内路径，外链和引号那些在保存时就被挡掉了）。
    // 空串 = 没配过，那就什么都不换，按钮上原来那个 🪟 留着当兜底 ——
    // 跟站名的兜底是同一个规矩：库里给空，展示层才决定拿什么顶上。
    function setInstanceIcon(v) {
      var url = String(v == null ? '' : v).trim();

      if (url) {
        var img = document.createElement('img');
        // 用 DOM 的 src 赋值而不是拼 innerHTML：这值虽然过了后端校验，
        // 但它是从库里直接读出来的，不该当可信的 HTML 使
        img.src = url;
        img.alt = ''; // 图挂了就留白，别在旁边顶出一截 alt 文字把按钮撑变形
        brandIcon.innerHTML = '';
        brandIcon.appendChild(img);

        setFavicon(url);
      }

      brandIcon.classList.add('ready'); // 藏着的那份样式放出来，见 .brand-icon 的 visibility
    }

    // 站名和图标都存在 vb_option，设置页的「站点管理」tab 改的就是它们。
    // 只在页面加载时取一次：它们不常变，没必要轮询；改完由设置页那边 postMessage 推过来。
    // 取不到就退回默认名和兜底图标，不弹提示 —— 任务栏少个名字不值得打断整个桌面。
    (function() {
      var headers = {};
      // 和 public/app/settings.html 的 api() 同一套：token 放 localStorage，走 Authorization 头
      var token = localStorage.getItem('access_token');
      if (token) headers['Authorization'] = 'Bearer ' + token;

      var fallback = function() {
        setInstanceName('');
        setInstanceIcon('');
      };

      fetch('/desktop/loadInstanceName', { headers: headers })
        // 401 走的是 HTTP 200（见 die_json），fetch 不会 reject，业务码得自己判；
        // body 为空时 .json() 会抛错（json_encode 失败就是这种），一并兜住
        .then(function(res) { return res.json().catch(function() { return null; }); })
        .then(function(res) {
          if (!res || res.code !== 200 || !res.data) { fallback(); return; }
          setInstanceName(res.data.instance_name);
          setInstanceIcon(res.data.instance_icon);
        })
        .catch(fallback)
        // .catch 后面照旧接一个 .then：上面无论是拿到没拿到，闸门这一格都要放掉
        .then(function() { bootReady(); });
    })();

    // 设置页在 iframe 窗口里改完站名后推过来的（见 public/app/settings.html 的 save）。
    // 外层桌面页不会因为 iframe 内部的变化重新渲染，不推这一下就得手动刷新才看得到新名字。
    window.addEventListener('message', function(e) {
      // 同源校验：别的窗口/页面也能往这个窗口 postMessage，不加判断等于认了外来数据
      if (e.origin !== location.origin) return;
      if (e.data && e.data.type === 'instance-name') setInstanceName(e.data.value);
      // 窗口里请求"再开一个窗口"（如全员页里点某人的「打开主页」）。iframe 自己开不了
      // 桌面这套窗口，只能让这里代开。
      // url 只收站内绝对路径：这段数据的来源是窗口里的页面，虽然已过同源校验，
      // 但放行 javascript: / http:// 这类写法等于把这个入口交出去。
      if (e.data && e.data.type === 'open-app') {
        var req = e.data;
        if (typeof req.url !== 'string' || req.url.charAt(0) !== '/') return;
        openApp({
          name: typeof req.name === 'string' && req.name ? req.name : '窗口',
          icon: typeof req.icon === 'string' && req.icon ? req.icon : '🪟',
          url: req.url
        });
      }
    });

    // ===== 提示与确认(基于 layer) =====
    function showToast(msg) {
      if (!layer) return;
      layer.msg(msg, {
        // offset 是数字或带 px 的字符串时横向仍然居中,纵向按这个值
        offset: (TASKBAR_H + 20) + 'px',
        time: 2200,
        anim: 5, // 淡入;不指定的话 layer.msg 走的是缩放弹跳,提示条用着太跳
        // 传了 skin 就把 layer.msg 默认挂的 hui 皮肤顶掉了,这里显式带上
        skin: 'layui-layer-hui dt-toast'
      });
    }

    // 替代原生 confirm(),样式跟桌面一套。只有"确定/取消"两态:
    // 确定走 onOk,取消、点遮罩、按 Esc 都只是关掉。
    function askConfirm(msg, onOk) {
      if (!layer) return;
      // 确定只能跑一次:回车和点按钮都可能碰到它
      var done = false;
      var fire = function() {
        if (done) return;
        done = true;
        onOk();
      };
      layer.confirm(msg, {
        title: false,
        closeBtn: false,
        shade: 0.45,
        shadeClose: true, // 点遮罩 = 取消
        skin: 'dt-dialog',
        btn: ['确定', '取消'],
        yes: function(index) {
          // "确定"这个回调 layer 不会替你关弹层,要自己关
          layer.close(index);
          fire();
        },
        success: function(layero, index) {
          // 焦点给"确定"只为可访问性,别指望回车能靠它:layer 的按钮是
          // <a> 且没有 href,而 Chrome 不给这种元素合成 click
          // (实测 <a tabindex=0> 回车 0 次点击、<a href> 才有),回车得自己监听
          layero.find('.layui-layer-btn0').attr('tabindex', 0).focus();
          $jq(document).on('keydown.dt-confirm', function(e) {
            if (e.key === 'Enter') {
              layer.close(index);
              fire();
            } else if (e.key === 'Escape') {
              done = true; // Esc 是取消,onOk 不能跑
              layer.close(index);
            }
          });
        },
        end: function() {
          // 点遮罩、点"取消"这些路径都从这里兜住(Esc 已经关掉了,挡的是
          // 关闭动画那 200ms 里再按的回车)
          done = true;
          // 不摘的话,下一次确认框会把上一次的闭包一起留着
          $jq(document).off('keydown.dt-confirm');
        }
      });
    }

    // 点击桌面空白处取消选中
    desktop.addEventListener('mousedown', function(e) {
      if (!e.target.closest('.desktop-icon')) selectIcon(null);
    });

    // ===== 应用窗口(基于 layui layer) =====
    // 窗口的层叠完全由我们自己发号,没有用 layer 自带的 layer.setTop:
    // setTop 是按 +1/+2 往上顶的,两层窗口的 z 只差 2 时(第二个刚打开就是差 2),
    // 点第一个算出来的值会跟第二个打平,平局由 DOM 顺序决胜 —— 表现就是第一次
    // 点击不置顶,要点两下。窗口数量很少,按 winOrder 重新发号既准又便宜。

    function openApp(app) {
      if (!layer) return; // layui 没加载出来,点了不响应就是了

      // 放在下面那个「已经开着就只还原」的判断之前：窗口本来就开着时再点一次,
      // 用户的动作还是「点开了这个应用」,该算最近用过。
      // 这个函数在开始菜单那一节(它跟着「最近使用」那块状态走)
      saveRecent(app.url);

      // 同一个应用只开一个窗口。这个判断必须在 layer.open 之前做:
      // layer 靠 id 去重时会把 id 拼进 jQuery 选择器,url 里带 "/"、"." 的会炸
      var url = app.url;
      if (wins[url]) { restoreWin(url); return; }

      var off = (winCount++ % 8) * 28; // 初始位置的级联偏移

      var index = layer.open({
        type: 2,
        content: url,
        title: app.icon + ' ' + app.name,
        // 必须显式给 area:type 2 的默认值只按 iframe 内容算高度,宽度会塌成 0
        area: [app.width || '72%', app.height || '74%'],
        // layer 的数组顺序是 [上, 左],和 CSS 的 top/left 同序
        offset: [TASKBAR_H + 20 + off, 60 + off],
        maxmin: true, // 不给就根本不渲染最小化/最大化按钮
        // resize 是 layer 建容器时决定要不要放那个右下角拉伸点的开关,
        // 关掉是唯一能真正禁掉拉伸的途径(光藏起 .layui-layer-resize 只是看不见)
        resize: !app.noResize,
        shade: 0, // 默认 0.3,每开一个窗口就多盖一层全屏遮罩
        skin: 'app-layer',
        success: function(layero, idx) { initWin(app, layero, idx); },
        // 返回 false 能拦掉 layer.min:我们的最小化是收进任务栏,
        // 不用它那套缩成左下角标题条的 minStack
        min: function() { minimizeWin(url); return false; },
        // 拖完把 layer 记的坐标同步成当前位置,否则浏览器一 resize,
        // layer 会照最初那个级联坐标把窗口挪回去
        moveEnd: function(layero) {
          var w = wins[url];
          if (!w || w.maxed) return; // 最大化时拖不出位移,量到的是被压住的坐标
          w.layero.data('config').offset = [layero.position().top, layero.position().left];
        },
        end: function() { destroyWin(url); }
      });

      // layer.open 是同步建容器的,这里就能拿到 layero 发号
      wins[url] = {
        app: app,
        index: index,
        layero: $jq('#layui-layer' + index),
        geo: null, // 最大化前的 inline 宽高/坐标,还原时原样写回
        maxed: false,
        minimized: false
      };

      // 最大化按钮当场接管,不能等到 initWin:那是 layer 的 success,type 2 挂在
      // iframe 的 load 上,页面没加载完就不会跑。此间按钮上只剩 layer 自己那下
      // (见 toggleMaxWin 的注释),点下去走的是 layer.full —— 它不认识 .is-max、
      // 不会把 w.maxed 置上,窗口铺满了而任务栏那排控制按钮不出现;更糟的是 inline
      // 宽高被它改成 100%/0,w.geo 之后再记就把这组错值当成"最大化前"存下来了。
      // 按钮在 layer 建容器时就在 DOM 里,这里摘掉它那下、换成自己的。
      var maxBtn = $jq('#layui-layer' + index + ' .layui-layer-max')[0];
      if (app.noMax) {
        // 直接摘掉:留着的话外观上就是个点不动的按钮,toggleMaxWin 里那两处
        // find('.layui-layer-max') 也会白找一场(空集合,不报错)
        $jq(maxBtn).remove();
      } else {
        $jq(maxBtn).off('click');
        maxBtn.addEventListener('click', function() { toggleMaxWin(url); });
      }

      winOrder.push(url);
      addTaskBtn(app); // 先加按钮,raiseWin 里的高亮才点得着它
      raiseWin(url);
    }

    // layer 对 type 2 是把 success 挂在 iframe 的 load 上,点刷新会重新加载
    // iframe、再触发一次,所以这里第一件事就是判重
    function initWin(app, layero, index) {
      var url = app.url;
      var w = wins[url];
      if (!w || layero.data('dt-inited')) return;
      layero.data('dt-inited', true);

      var el = layero[0];

      // 点窗口任意处置顶。iframe 里的点击冒泡不出来,下面另挂了 iframe 内部
      el.addEventListener('mousedown', function() {
        raiseWin(url);
        // 窗口现在挂在 body 上,不会再冒泡到 #desktop 去清图标的选中态
        selectIcon(null);
      });

      // 拖动时标题栏不能被任务栏盖住:layer 只把窗口钳在视口四边,上边允许到 0
      el.querySelector('.layui-layer-title').addEventListener('mousedown', function(e) {
        if (e.button) return;
        var clamp = function() {
          if (parseFloat(el.style.top) < TASKBAR_H) el.style.top = TASKBAR_H + 'px';
        };
        // layer 的 mousemove 是全局的、绑得更早,所以这里后绑后执行,
        // 能在同一帧里把它刚写下的坐标纠回来
        document.addEventListener('mousemove', clamp);
        document.addEventListener('mouseup', function up() {
          document.removeEventListener('mousemove', clamp);
          document.removeEventListener('mouseup', up);
          clamp();
        });
      });

      // 刷新:回到初始 URL(设置页那种"改完刷新才生效"的页面依赖这个语义)
      var refresh = document.createElement('span');
      refresh.className = 'app-refresh';
      refresh.title = '刷新';
      refresh.textContent = '↻';
      refresh.addEventListener('click', function() { refreshWin(url); });
      el.querySelector('.layui-layer-setwin').prepend(refresh);

      // 最小化:收进任务栏(layer 自己那下已经在 config.min 里被拦掉了)
      el.querySelector('.layui-layer-min').addEventListener('click', function() {
        minimizeWin(url);
      });

      // 最大化按钮的接管在 openApp 里就做掉了,不在这里 —— 见那段注释

      // iframe 里的点击同样要置顶。首次加载早于 success(补挂一次),
      // 之后每次 load 都是新的 window 对象,得重新挂
      var frame = el.querySelector('iframe');
      var bindFrame = function() {
        try {
          frame.contentWindow.addEventListener('mousedown', function() { raiseWin(url); });
        } catch (e) { /* 拿不到 contentWindow 就算了,顶多是点内容不置顶 */ }
      };
      bindFrame();
      frame.addEventListener('load', bindFrame);
    }

    // 置顶:把 url 挪到 winOrder 末尾,再按顺序重新发号
    function raiseWin(url) {
      var i = winOrder.indexOf(url);
      if (i !== -1) winOrder.splice(i, 1);
      winOrder.push(url);

      winOrder.forEach(function(u, n) {
        if (wins[u]) wins[u].layero[0].style.zIndex = WIN_Z + n;
      });

      syncTaskbar();
    }

    // 从任务栏还原(也用于"再点一次图标"把窗口叫回来)
    function restoreWin(url) {
      var w = wins[url];
      if (!w) return;
      if (w.minimized) {
        // 可能是在收起动画飞完之前点的,先把那趟飞掐掉再摆回来
        clearFly(w);
        w.minimized = false;
        w.layero.show();
        // 收起来这段时间里如果浏览器窗口变过尺寸,layer 的 resize 自适应是按
        // 0 高度算的 iframe 高度,这里必须重算一遍,否则还原出来是塌的
        resyncSize(w);
      }
      raiseWin(url);
    }

    // ===== 收起动画 =====
    // 窗口先缩成任务栏上对应按钮那么大、飞到它的位置上,飞完再真正 hide。
    // 只动 transform/opacity,不碰 inline 的 top/left/宽高 —— 还原时把这几个值
    // 清掉就回到原位,不用额外记任何东西。
    var FLY_MS = 260;

    // 开窗那下带的 .layer-anim-00(bounceIn)是 animation-fill-mode:both,动画跑完
    // 它的最终帧(opacity:1 / transform:scale(1))会一直压着 inline 的 opacity 和
    // transform —— 不把这个动画摘掉,下面写的 transform 完全不生效。
    // 摘掉等于取消动画,元素直接落到最终状态,视觉上没有变化;之后也不再恢复,
    // 免得把动画名写回去时 bounceIn 又从头跑一遍(现在隐藏着,反而看不出来)。
    function startFly(w, url) {
      var el = w.layero[0];
      var btn = taskBtns[url];
      var from = el.getBoundingClientRect();
      var to = btn && btn.getBoundingClientRect();
      if (!to || !to.width || !from.width) { w.layero.hide(); return; }

      // 终点取任务栏按钮的中心,缩放比取 按钮宽 / 窗口宽
      var dx = (to.left + to.width / 2) - (from.left + from.width / 2);
      var dy = (to.top + to.height / 2) - (from.top + from.height / 2);

      el.style.animation = 'none';
      el.style.transformOrigin = '50% 50%';
      el.style.transition = 'transform ' + FLY_MS + 'ms ease-in, opacity ' + FLY_MS + 'ms ease-in';
      // 抬到其它窗口之上,飞行那段才不会被别的窗口盖住。上限压在任务栏那档
      // (2e7)以下 —— 任务栏要永远盖过任何窗口,飞行中的窗口也不例外,所以
      // 飞向任务栏按钮的最后一段是在任务栏背后走的
      el.style.zIndex = WIN_Z + 1000;
      el.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + to.width / from.width + ')';
      el.style.opacity = '0';

      w.flyTimer = setTimeout(function() {
        w.flyTimer = 0;
        clearFly(w);
        w.layero.hide(); // zIndex 不在这里还:还原走 raiseWin,那边会重新发号
      }, FLY_MS);
    }

    // 清掉飞行动画留下的值。animation 和 zIndex 是故意不清的,见 startFly 的注释
    function clearFly(w) {
      if (w.flyTimer) {
        clearTimeout(w.flyTimer);
        w.flyTimer = 0;
      }
      var el = w.layero[0];
      el.style.transition = '';
      el.style.transform = '';
      el.style.opacity = '';
      el.style.transformOrigin = '';
    }

    function minimizeWin(url) {
      var w = wins[url];
      if (!w || w.minimized) return;
      w.minimized = true;
      startFly(w, url);
      syncTaskbar();
    }

    // 最大化/还原:几何自己记、自己回填,不走 layer.full / layer.restore。
    // 它俩有两个坑:
    //   1) full 把还原尺寸写进 layero 的 area 属性、用逗号连接,restore 再按逗号
    //      split —— 设置页的宽度是 min(760px, 72%),自带一个逗号,整个元组会错位
    //      (area[1] 成了 " 72%)"、area[2] 成了 "74%"),还原出来高度卡在 100%、
    //      top 变成 74(parseFloat('74%') 的结果),窗口直接顶出屏幕;
    //   2) full 里记坐标用的是 layero.position(),而 position 对 fixed 元素走的是
    //      getBoundingClientRect —— 开窗那 300ms 的 bounceIn 是 scale(.5)→scale(1),
    //      这期间点最大化,记下来的是缩放中的坐标。
    // 自己记 inline 字符串(CSS 原文,百分比和 min() 都原样保得住),两个坑都不沾。
    function toggleMaxWin(url) {
      var w = wins[url];
      if (!w) return;
      var el = w.layero[0];

      if (w.maxed) {
        // 顺序不能反:先摘掉 is-max,下面 resyncSize 里的 layer.style 要按
        // layero.height() 重算 iframe 高度,带着 is-max 会量成满屏高
        w.maxed = false;
        w.layero.removeClass('is-max');
        el.style.width = w.geo[0];
        el.style.height = w.geo[1];
        el.style.top = w.geo[2];
        el.style.left = w.geo[3];
        w.layero.find('.layui-layer-max').removeClass('layui-layer-maxmin');
      } else {
        // 记 CSS 原文而不是量出来的像素:百分比、min() 都能原样还原,
        // 窄视口下窗口该缩还是缩
        w.geo = [el.style.width, el.style.height, el.style.top, el.style.left];
        w.maxed = true;
        // 尺寸交给 .is-max 那几条 !important,inline 值原地留着不管
        w.layero.addClass('is-max');
        w.layero.find('.layui-layer-max').addClass('layui-layer-maxmin');
      }

      // 容器高度刚变,iframe 高度要当场跟上,否则会露出一条窗口底色
      resyncSize(w);
      // 任务栏右侧那排控制按钮只在这个窗口最大化时露出来,这里得跟着切
      syncTaskbar();
    }

    // 重算一次 iframe 的高度:layer.style 对 type 2 会按容器当前的实际高度
    // 重设 iframe 高度,所以传个空的 options 就等于"按现状重量一遍",
    // 不会碰到容器的 inline 宽高(最大化还原要靠它原样回填)
    function resyncSize(w) {
      layer.style(w.index, {});
    }

    function refreshWin(url) {
      var w = wins[url];
      var frame = w && w.layero.find('iframe')[0];
      if (!frame) return;
      frame.src = frame.getAttribute('src'); // 重置 src 重新加载
    }

    // layer.close 的收尾回调(end)走到这里,清掉窗口自己那份状态
    function destroyWin(url) {
      var w = wins[url];
      if (!w) return;
      if (w.flyTimer) clearFly(w); // 飞行途中被关掉的话,把那个定时器收走
      delete wins[url];
      var i = winOrder.indexOf(url);
      if (i !== -1) winOrder.splice(i, 1);
      removeTaskBtn(url);
      syncTaskbar();
    }

    // 最前面那个没被收起来的窗口的 url。一个都没开、或者全收进任务栏了就是 null。
    // "当前窗口"就指它 —— 任务栏高亮和右侧那排控制按钮都按它算
    function topWin() {
      for (var i = winOrder.length - 1; i >= 0; i--) {
        var w = wins[winOrder[i]];
        if (w && !w.minimized) return winOrder[i];
      }
      return null;
    }

    // 所有"看得见的、最大化的"窗口里层最上的那个。任务栏右侧那排按钮按它走 ——
    // 它不是上面那个"当前窗口":最大化窗口 A 被小窗口 B 盖住时,这里的答案是 A,
    // 而"当前窗口"是 B。A 现在没有标题栏,不这么找就彻底关不掉它了。
    // 最小化的不算:它压根不在屏幕上,谈不上"层在最上",控制了也只能去操作一个
    // 看不见的窗口(关闭/还原一个隐藏窗口显然是错的)。
    function topMaxedWin() {
      for (var i = winOrder.length - 1; i >= 0; i--) {
        var w = wins[winOrder[i]];
        if (w && !w.minimized && w.maxed) return winOrder[i];
      }
      return null;
    }

    // 任务栏高亮 = 当前窗口;右侧那排控制按钮 = 最上面那个最大化窗口,
    // 两者各按各的算(见 topMaxedWin 的注释)
    function syncTaskbar() {
      var top = topWin();
      Object.keys(taskBtns).forEach(function(u) {
        taskBtns[u].classList.toggle('active', u === top);
      });
      var maxed = topMaxedWin();
      winCtl.classList.toggle('open', !!maxed);
      // 壁纸按钮和搜索框跟着让位,不然会被那排按钮压住
      wallpaperBtn.classList.toggle('push-left', !!maxed);
      searchBox.classList.toggle('push-left', !!maxed);
      // 顶上那条蓝 bar 只在"最大化窗口就是当前窗口"时亮:被小窗口盖住的那个
      // 最大化窗口只是还开着,不代表在最前面,不该跟着亮
      winCtl.classList.toggle('is-current', !!maxed && maxed === top);
    }

    // ===== 开始菜单 =====
    // 一个格子:图标在上、文字在下。「最近使用」和「全部」两个列表共用
    function makeSmItem(app) {
      var item = document.createElement('div');
      item.className = 'sm-item';
      item.innerHTML = '<span class="icon">' + app.icon + '</span><span>' + app.name + '</span>';
      item.addEventListener('click', function() {
        toggleStartMenu(false);
        openApp(app);
      });
      return item;
    }

    // 「最近使用」最多铺两行。再多的就不叫「最近」了,而且铺满时它跟下面的
    // 「全部」会长得一模一样,那这一栏就白加了。
    // 只是显示的上限:后端那份留全量,以后要做「最近打开」的完整页面还用得上
    var RECENT_MAX = 8;

    // 最近点开的应用 url,最近的在最前。顺序跟后端那份一致
    var recentApps = [];

    // 「最近使用」那一块(标题 + 一行格子)整个装在这个盒子里,一个都没用过时
    // 整块藏起来 —— 连标题都不显示,不然空标题下面挂一片空白更奇怪
    var smRecent = document.createElement('div');
    smRecent.className = 'sm-recent';
    startMenu.appendChild(smRecent);

    function renderRecent() {
      smRecent.innerHTML = '';

      // 存下来的 url 可能已经不在 APPS 里了(应用下架/改了路径),认不出来的
      // 直接丢掉,不然会渲染出一个点不开的空格子
      var apps = recentApps
        .map(function(url) {
          return APPS.filter(function(a) { return a.url === url; })[0];
        })
        .filter(Boolean)
        .slice(0, RECENT_MAX);

      if (!apps.length) {
        smRecent.style.display = 'none';
        return;
      }

      var title = document.createElement('div');
      title.className = 'sm-title';
      title.textContent = '最近使用';
      smRecent.appendChild(title);

      var grid = document.createElement('div');
      grid.className = 'sm-grid';
      apps.forEach(function(app) { grid.appendChild(makeSmItem(app)); });
      smRecent.appendChild(grid);

      smRecent.style.display = '';
    }

    // 记一笔「最近点开的应用」到 vb_user_info.recent_apps（后端 Index::recent）。
    // 本地这份先改、先重画,不等接口回来才变 —— 点了应用马上再开开始菜单,
    // 那一栏就是新的了。去重和「挪到最前」跟后端那段是同一件事,两边算法一样。
    // 请求发 form-urlencoded 而不是 JSON body:和后台那些 save 接口同一个 wire 格式。
    // 回包不看、code 不判(401 走的是 HTTP 200,见 die_json,fetch 也不会 reject),
    // 网络错误吞掉就完了 —— 这是顺手记的一笔,没记上不该冒到控制台吓人
    function saveRecent(url) {
      recentApps = recentApps.filter(function(u) { return u !== url; });
      recentApps.unshift(url);
      renderRecent();

      var token = localStorage.getItem('access_token');
      if (!token) return;

      fetch('/index/recent', {
        method: 'POST',
        headers: { 'Authorization': 'Bearer ' + token },
        body: new URLSearchParams({ url: url })
      }).catch(function() {});
    }

    renderRecent(); // 先按空列表画一次,拿到后端那份再重画

    // 拉后端存的那份。和后台那些加载接口同一个取法:token 走 Authorization 头
    (function() {
      var token = localStorage.getItem('access_token');
      if (!token) return;

      fetch('/index/recent', { headers: { 'Authorization': 'Bearer ' + token } })
        // 401 走的是 HTTP 200(见 die_json),fetch 不会 reject,业务码得自己判;
        // body 为空时 .json() 会抛错,一并兜住
        .then(function(res) { return res.json().catch(function() { return null; }); })
        .then(function(res) {
          if (!res || res.code !== 200 || !res.data || !res.data.recent) return;
          recentApps = res.data.recent;
          renderRecent();
        })
        // 拉不到就保持空的:这一栏没有,开始菜单照样能用
        .catch(function() {});
    })();

    // 图标区是一片平铺的格子,上面加一行分区标题,让人看得出这是一整块
    var smTitle = document.createElement('div');
    smTitle.className = 'sm-title';
    smTitle.textContent = '全部';
    startMenu.appendChild(smTitle);

    // 应用列表单独包一层:菜单高度封顶时滚的是这一层,"退出"留在外面钉在底部
    // (sm-grid 出格子的排布,sm-list 出「吃掉剩余高度 + 可滚」)
    var smList = document.createElement('div');
    smList.className = 'sm-list sm-grid';
    startMenu.appendChild(smList);

    APPS.forEach(function(app) { smList.appendChild(makeSmItem(app)); });

    // 退出:与后台控制台右上角下拉菜单里的退出同一套做法
    // ——清掉 localStorage 的 access_token 再跳登录页(那边靠它判断是否已登录)
    var sep = document.createElement('div');
    sep.className = 'sm-sep';
    startMenu.appendChild(sep);

    // 页脚:左边是"头像 + 名字",右边是小退出按钮
    var foot = document.createElement('div');
    foot.className = 'sm-foot';

    // 头像 + 名字:点了和点应用列表里的"我的主页"一样。
    // 那一项从 APPS 里现取,url 和窗口宽度跟应用列表共用一份配置,不另写一遍
    var userName = document.createElement('div');
    userName.className = 'sm-user';
    userName.innerHTML = '<img class="sm-avatar" src="/static/ricky.jpg" alt="张里琦"><span>张里琦</span>';
    userName.addEventListener('click', function() {
      toggleStartMenu(false);
      openApp(APPS.filter(function(a) { return a.name === '我的主页'; })[0]);
    });
    foot.appendChild(userName);

    // 退出:与后台控制台右上角下拉菜单里的退出同一套做法
    // ——清掉 localStorage 的 access_token 再跳登录页(那边靠它判断是否已登录)
    var logoutItem = document.createElement('div');
    logoutItem.className = 'sm-logout';
    logoutItem.innerHTML = '<span class="icon">🚪</span><span>退出登录</span>';
    logoutItem.addEventListener('click', function() {
      // 先收起菜单,和上面那些应用项一致;这样点了"取消"也不会把菜单晾在屏幕上
      toggleStartMenu(false);
      askConfirm('您确定要退出登录吗？', function() {
        localStorage.removeItem('access_token');
        location.href = '/login';
      });
    });
    foot.appendChild(logoutItem);

    startMenu.appendChild(foot);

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

    // ===== 任务栏:最大化窗口的控制按钮 =====
    // 每个按钮都现取一次 topMaxedWin(),不能用建按钮时记下的 url —— 那东西在
    // 窗口一切换就过期了,而这块按钮的显示逻辑本身就是跟着它走的
    function addWinCtl(glyph, title, act) {
      var btn = document.createElement('button');
      btn.className = 'tb-btn tb-ctl';
      btn.title = title;
      btn.textContent = glyph;
      btn.addEventListener('click', function() {
        var url = topMaxedWin();
        if (url) act(url);
      });
      winCtl.appendChild(btn);
    }

    addWinCtl('↻', '刷新', refreshWin);
    addWinCtl('−', '最小化', minimizeWin);
    addWinCtl('❐', '恢复', toggleMaxWin);
    addWinCtl('✕', '关闭', function(url) {
      // 和窗口右上角那个 ✕ 走同一条路:layer.close 触发 config.end,
      // 清理由 destroyWin 负责
      layer.close(wins[url].index);
    });

    // ===== 任务栏:窗口切换按钮(只显示已打开的窗口) =====
    function addTaskBtn(app) {
      var btn = document.createElement('button');
      btn.className = 'tb-app';
      btn.dataset.url = app.url;
      // 图标 + 应用名。名字原来只挂在 title 上,要悬停才看得见
      btn.innerHTML = '<span class="tb-icon">' + app.icon + '</span><span class="tb-name">' + app.name + '</span>';
      btn.addEventListener('click', function() {
        var w = wins[app.url];
        if (!w) { removeTaskBtn(app.url); return; }
        // 已经是最前面的窗口 → 再点一下收进任务栏(和 Windows 一致)
        if (!w.minimized && winOrder[winOrder.length - 1] === app.url) {
          minimizeWin(app.url);
          return;
        }
        restoreWin(app.url);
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

    // ===== 并排窗口(左半屏 + 右半屏) =====
    // 任务栏上换壁纸左边那个按钮:从已打开的窗口里点两个,第一个摆左半屏、第二个摆
    // 右半屏。只是改尺寸和位置,不是最大化 —— 两个窗口的标题栏照旧露在外面,还能拖能关。
    var splitPick = []; // 已点中的窗口 url,下标 0 = 左半屏,1 = 右半屏
    var splitPanel = null; // 面板开着时是它的 layer 下标,关掉后清回 null

    $('tb-split').addEventListener('click', function() {
      if (!layer) return; // layui 没加载出来,和 openApp 一样点了不响应
      // 面板开着就不再开第二个:任务栏在遮罩上面,这个按钮点得着,
      // 不管的话会叠出一模一样的一层来
      if (splitPanel !== null) return;

      // 最前面那个排最上面:面板一出来就把窗口全盖住了,按"看得见的顺序"列出来
      // 比按 winOrder 那个从底往上的顺序找起来顺
      var urls = winOrder.slice().reverse().filter(function(u) { return !!wins[u]; });
      if (urls.length < 2) { showToast('至少打开两个窗口才能并排'); return; }

      splitPick = [];
      openSplitPanel(urls);
    });

    // 拼进 HTML 的文本先过一道:窗口名可能是 iframe 那边传过来的(见那条 open-app
    // 的 message),不该当标记使
    function escHtml(s) {
      return String(s).replace(/[&<>"]/g, function(c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
      });
    }

    // 选择面板。内容一次拼全再交给 layer:layer 是建容器那一趟就按内容量高、算居中的,
    // 放到 success 里再补行会把面板撑出原来的位置
    function openSplitPanel(urls) {
      var rows = urls.map(function(url) {
        var app = wins[url].app;
        return '<div class="dt-split-item" data-url="' + escHtml(url) + '">' +
          '<span class="icon">' + escHtml(app.icon) + '</span>' +
          '<span class="name">' + escHtml(app.name) + '</span>' +
          '<span class="side"></span>' +
          '</div>';
      }).join('');

      splitPanel = layer.open({
        type: 1,
        title: '并排两个窗口',
        area: ['300px', 'auto'],
        shade: 0.45,
        shadeClose: true, // 点遮罩 = 取消
        skin: 'dt-dialog dt-split', // 壳子沿用确认框那套,只把内容区改成列表
        content: '<div class="dt-split-hint">依次点两个窗口:第一个摆左半屏,第二个摆右半屏;' +
          '再点一下已选中的可以取消。</div>' +
          '<div class="dt-split-list">' + rows + '</div>',
        success: function(layero, index) {
          // 点的是哪一行从 data-url 上读回来,不认行号
          layero.find('.dt-split-item').on('click', function() { pickSplit($jq(this), index); });
        },
        // 点遮罩、点 ✕、点够两个之后自己关,三条路都从这里过
        end: function() { splitPanel = null; }
      });
    }

    // 点一行:没点过的按"先左后右"收下,凑够两个就摆好、关面板;已点中的再点一下
    // 就把它占的那个名额让出来
    function pickSplit(item, index) {
      var url = item.data('url');
      // 面板开着的时候窗口可能已经从任务栏上关掉了,那一行就不作数
      if (!wins[url]) return;

      var at = splitPick.indexOf(url);
      if (at === -1) splitPick.push(url);
      else splitPick.splice(at, 1);

      if (splitPick.length === 2) {
        layer.close(index);
        applySplit();
        return;
      }

      // 角标跟着重画:先点的那个是"左",后点的是"右"
      item.closest('.dt-split-list').children().each(function() {
        var row = $jq(this);
        var n = splitPick.indexOf(row.data('url'));
        row.find('.side').text(n === 0 ? '左' : n === 1 ? '右' : '').toggleClass('on', n !== -1);
      });
    }

    function applySplit() {
      // 面板开着的时候可能已经有窗口被关掉了,摆之前先滤一遍
      var pair = splitPick.filter(function(u) { return !!wins[u]; });
      splitPick = [];

      if (pair[0]) placeHalf(pair[0], 'left');
      if (pair[1]) placeHalf(pair[1], 'right');

      // 摆完把这两个提到最前面:刚点名的两个窗口不该被第三个压着
      pair.forEach(function(u) { raiseWin(u); });
    }

    // 把一个窗口摆到左/右半屏。尺寸写百分比 + calc,而不是量出来的像素:浏览器一改
    // 大小,两半跟着走,和 toggleMaxWin 里记 CSS 原文是同一个道理。
    // 顶上从任务栏下沿起,标题栏照旧露在外面 —— 这一点和最大化不一样:最大化是把
    // 标题栏塞到任务栏背后去,这两个窗口还得能拖能关。
    function placeHalf(url, side) {
      var w = wins[url];
      if (!w) return;
      var el = w.layero[0];

      // 最大化那几条是 !important,inline 宽高压不住,得先退出来。
      // 顺序跟 toggleMaxWin 一致:摘 is-max 必须在 resyncSize 之前,
      // 否则 layer.style 会带着满屏的高去量 iframe
      if (w.maxed) {
        w.maxed = false;
        w.layero.removeClass('is-max');
        w.layero.find('.layui-layer-max').removeClass('layui-layer-maxmin');
      }

      // 收在任务栏里的先放回屏幕,不然摆好了也看不见
      if (w.minimized) restoreWin(url);

      el.style.top = TASKBAR_H + 'px';
      el.style.left = side === 'left' ? '0' : '50%';
      // 不让拉伸的窗口(noResize)只挪位置,尺寸原地留着 —— 它压根掰不动,
      // 硬写个 50% 进去只会把里面的版面挤变形
      if (!w.app.noResize) {
        el.style.width = '50%';
        el.style.height = 'calc(100% - ' + TASKBAR_H + 'px)';
      }

      // 浏览器 resize 时 layer 会照 config.offset 把窗口摆回去(见 moveEnd 那条),
      // 这里把新位置记上,否则一改窗口大小这两半就跳回开窗时的级联坐标。
      // 左边那个记 '0%' 而不是 0:layer 那处是 `t.offset[1] || 居中`,数字 0 是假值,
      // 会被当成没给、退回居中
      w.layero.data('config').offset = [TASKBAR_H, side === 'left' ? '0%' : '50%'];

      resyncSize(w);
    }

    // ===== 壁纸 =====
    // 当前是第几张存在 vb_option.wallpaper_index（和站名同一张表，见 /desktop/loadInstanceName）。
    // 读写都不弹提示：换壁纸当场就生效了，存不上只当这次没记住。
    // 淡入淡出也挂在这条路上、不写在 CSS 里：进页面刷首张走的是同一个 background
    // 赋值，写进 CSS 会把那次也带上，而首张必须立即生效（见 #desktop 那条）。
    // 同一次变更里给出过渡和值，浏览器按变更后的 transition-* 起过渡，正好是想要的
    $('tb-wallpaper').addEventListener('click', function() {
      wpIndex = (wpIndex + 1) % WALLPAPERS.length;
      desktop.style.transition = 'background 1s ease';
      desktop.style.background = WALLPAPERS[wpIndex];
      saveWallpaper();
    });

    // 发 form-urlencoded 而不是 JSON body：和设置页那套已经验证过的 wire 格式一致
    // （见 public/app/settings.html 的 save）
    function saveWallpaper() {
      var headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
      // 和 /desktop/loadInstanceName 同一套：token 放 localStorage，走 Authorization 头
      var token = localStorage.getItem('access_token');
      if (token) headers['Authorization'] = 'Bearer ' + token;

      fetch('/desktop/saveWallpaper', {
        method: 'POST',
        headers: headers,
        body: new URLSearchParams({ wallpaper_index: wpIndex })
      })
        // 401 也走 HTTP 200（见 die_json），而这里连业务码都不判：没存上就算了
        .catch(function() {});
    }

    // 进桌面时把上次那张恢复出来。这一下同样是首屏闸门的一格：它在桌面露出来之前
    // 就刷完了，所以看到的第一帧已经是存的那张，不会先顶别的再换过去。
    // 没存过（第一次进）时库里是空的，load 回来是 0，刷上的自然就是第一张
    (function() {
      var headers = {};
      // 和 /desktop/loadInstanceName 同一套：token 放 localStorage，走 Authorization 头
      var token = localStorage.getItem('access_token');
      if (token) headers['Authorization'] = 'Bearer ' + token;

      fetch('/desktop/loadWallpaper', { headers: headers })
        // 401 走的是 HTTP 200（见 die_json），fetch 不会 reject，业务码得自己判；
        // body 为空时 .json() 会抛错，一并兜住
        .then(function(res) { return res.json().catch(function() { return null; }); })
        .then(function(res) {
          if (!res || res.code !== 200 || !res.data) return;
          var i = res.data.wallpaper_index;
          // 下标是前端数组的事：库里留着个越界值（WALLPAPERS 改短了）就当没存过
          if (typeof i !== 'number' || i < 0 || i >= WALLPAPERS.length) return;
          wpIndex = i;
          desktop.style.background = WALLPAPERS[i];
        })
        // .catch 后面照旧接一个 .then：上面无论是拿到没拿到，闸门这一格都要放掉
        .catch(function() {})
        .then(function() { bootReady(); });
    })();

    // ===== 启动 =====
    // CDN 上这个 layui 是 all-in-one 构建(modules/layer.js 是 404),不能写
    // layui.use(['layer'], ...) —— 换成这种打包方式的 layui 会静默全挂。
    // 无参形式是让 layui 把已经内置好的模块直接交给回调。
    if (window.layui) {
      layui.use(function() {
        layer = layui.layer;
        $jq = layui.$;
        // 首次进入提示
        setTimeout(function() {
          showToast('💡 单击图标,在窗口中打开应用');
        }, 600);
      });
    }
    // layui 没加载出来时桌面(图标、开始菜单、壁纸)照常可用,只是窗口点不开
  </script>
</body>

</html>
