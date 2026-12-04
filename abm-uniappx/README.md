# uniapp-x-demo

最小的 uni-app x **蒸汽模式（vapor�?* 空项目骨架，�?HBuilderX 5.34 打开即可运行�?

> **平台范围：本项目仅用�?Android �?iOS**，不面向 Web、微信小程序等其他平台�?

## 目录结构

```
uniapp-x-demo/
├── App.uvue              # 应用入口，全局生命周期与公共样�?
├── main.ts               # 创建 Vue 应用实例（蒸汽模式下�?JS 入口�?
├── manifest.json         # 应用配置，uni-app-x.vapor 开启蒸汽模�?
├── pages.json            # 页面路由与窗口样�?
├── uni.scss              # 全局 scss 变量
├── index.html            # 仅编译到 web 平台时使�?
└── pages/
    ├── index/
    �?  └── index.uvue    # 首页：地址�?+ 演示入口
    ├── webview/
    �?  └── webview.uvue  # 网页容器
    ├── home/
    �?  └── home.uvue     # 内置新标签页（nas://newtab�?
    ├── settings/
    �?  └── settings.uvue # 内置设置页（nas://settings�?
    └── videos/
        ├── videos.uvue         # 竖滑视频�?
        └── comment-panel.uvue  # 评论面板
```

## 运行

1. 打开 HBuilderX �?文件 �?打开目录，选择本目�?
2. 菜单「运行」→ 运行到手机或模拟器（Android / iOS�?
3. 运行�?App 前，可在 manifest.json 的可视化首页确认「蒸汽模式」已勾�?

uni-app x �?App 端编译依�?HBuilderX 内置编译器，直接 `npm run dev` 不适用（本项目也没�?package.json）�?

## 蒸汽模式说明

- 开启字段：`manifest.json` 中的 `uni-app-x.vapor: true`，并配套 `styleIsolationVersion: "2"`
- 页面逻辑�?JS 引擎驱动，`.uvue` �?script 使用 `lang="ts"`，入口为 `main.ts`
- 视图层（template / style）直接编译为字节码，去掉虚拟 DOM
- 仅支持组合式 API，不支持选项式，也不支持 mixin
- CSS 运行时只支持简�?class 选择器和分组选择器（`.parent .child` 要改�?`.parent__child`�?
- 样式隔离策略�?2.0，组件默�?`isolated`

## 与普�?uni-app 的区�?

- 页面后缀�?`.uvue`，没�?`App.vue` / `main.js`，对应文件是 `App.uvue` / `main.ts`
- 不支�?`rpx`，尺寸统一�?`px`
- CSS 是子集：�?flex 布局为主，不支持 `float`、通配符选择器等

## 功能

- App 启动默认进入 `pages/home/home`；该页无 `url` 参数时加载「设�?�?浏览�?�?主页地址」配置的网址（未配置时默�?`http://josephbee.cn`�?
- `pages/home/home` 底部带地址栏：输入网址回车或点「打开」可在当前页切换网页；输�?`nas://index`、`nas://newtab`、`nas://settings`、`nas://videos` 会跳转到对应原生页面
- 浏览器页（`pages/index`）地址栏输入网址，回车或点「打开」进入网�?
- 未写协议时自动补 `https://`
- 内置页面：地址栏输�?`nas://newtab`（或 `nas://home`）打开新标签页，输�?`nas://settings` 打开设置页，输入 `nas://videos` 打开短视频流，输�?`nas://index` 打开浏览器页
- 内置页面由原�?`.uvue` 页面实现（`pages/home`、`pages/settings`），不联网也能打开
- 内置应用网格：抽�?`components/app-grid` 组件，展示一排应用图标；底部帮助抽屉 `components/help-drawer` 复用同一网格；点击带地址的图标（视频、设置）会跳转到对应原生页面
- 内置帮助抽屉：由 `components/help-drawer` 用原生组件实现（复用 `components/app-grid`），在浏览器页点击右上角帮助按钮即可从底部弹出；点击网格中的图标会关闭抽屉，带地址的图标会继续跳转；不依赖任何本地 HTML
- 浏览器页「打开内置浏览器」按钮：点击后从底部弹出一个抽屉（`page-container`，`position="bottom"`，支持下滑关闭），抽屉内为原生渲染的内置帮助网格（`components/help-drawer`�?
- 浏览器页提供「内置首页」「浏览器设置」入口；内置首页里同样带地址栏和常用网站快捷方式
- 网页�?`web-view` 组件承载，导航栏标题显示去掉协议后的网址
- 底部地址栏右侧�?..」按钮向上弹出菜单：菜单项「顶栏模�?」恢复深色标题栏与正常留白；「顶栏模�?」与顶栏模式1 相同但标题栏与底部补充留白为浅色；「全屏模�?」隐藏标题栏并让网页铺满；「全屏模�?」「全屏模�?」在全屏基础上额外留出状态栏间距（背景分别为浅色/黑色）；点击菜单外区域关�?
- 打开远程网页（http/https）时，网页内容右上角悬浮一�?`☆` 按钮，点击会从底部弹出内建帮助抽屉（抽屉与浏览器页「打开内置浏览器」共�?`components/help-drawer` 组件；内置本地页面不显示该按钮）
- 浏览器页「短视频流演示」进入竖滑视频流：`swiper vertical` 上下翻页，一屏一个视频，自动播放/暂停切换，带评论面板
- 视频列表�?`nas-web/app/videos`、`nas-web/app/h5_video` 同源，来自后端视频列表接口；服务地址�?`pages/videos/videos.uvue` 顶部�?`API_BASE` 常量里配置（线上旧版本用 `https://www.class4ever.com/videos/list`，新版本部署后改�?`/api/videos/list`；本地开发用 `http://localhost:9527/api/videos/list`�?

## 平台范围

本项目仅面向 **Android �?iOS**�?

- 最低系统版本：Android 6.0 / iOS 15
- 地址栏与网页分两页：`web-view` 在部分平台是全屏的，App 端为保持一致也采用新页面打开
- App �?`web-view` 使用系统 WebView，需要网络权限（manifest 已配�?INTERNET�?
- Web、微信小程序等其他平台不在支持范围内，未做适配
