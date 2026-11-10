# uniapp-x-demo

最小的 uni-app x **蒸汽模式（vapor）** 空项目骨架，用 HBuilderX 5.34 打开即可运行。

> **平台范围：本项目仅用于 Android 和 iOS**，不面向 Web、微信小程序等其他平台。

## 目录结构

```
uniapp-x-demo/
├── App.uvue              # 应用入口，全局生命周期与公共样式
├── main.ts               # 创建 Vue 应用实例（蒸汽模式下为 JS 入口）
├── manifest.json         # 应用配置，uni-app-x.vapor 开启蒸汽模式
├── pages.json            # 页面路由与窗口样式
├── uni.scss              # 全局 scss 变量
├── index.html            # 仅编译到 web 平台时使用
├── hybrid/
│   └── html/
│       └── apps.html     # 打包进 App 的内置 HTML 页（nas://apps）
└── pages/
    ├── index/
    │   └── index.uvue    # 首页：地址栏 + 演示入口
    ├── webview/
    │   └── webview.uvue  # 网页容器
    ├── home/
    │   └── home.uvue     # 内置新标签页（nas://newtab）
    ├── settings/
    │   └── settings.uvue # 内置设置页（nas://settings）
    └── videos/
        ├── videos.uvue         # 竖滑视频流
        └── comment-panel.uvue  # 评论面板
```

## 运行

1. 打开 HBuilderX → 文件 → 打开目录，选择本目录
2. 菜单「运行」→ 运行到手机或模拟器（Android / iOS）
3. 运行到 App 前，可在 manifest.json 的可视化首页确认「蒸汽模式」已勾选

uni-app x 的 App 端编译依赖 HBuilderX 内置编译器，直接 `npm run dev` 不适用（本项目也没有 package.json）。

## 蒸汽模式说明

- 开启字段：`manifest.json` 中的 `uni-app-x.vapor: true`，并配套 `styleIsolationVersion: "2"`
- 页面逻辑由 JS 引擎驱动，`.uvue` 的 script 使用 `lang="ts"`，入口为 `main.ts`
- 视图层（template / style）直接编译为字节码，去掉虚拟 DOM
- 仅支持组合式 API，不支持选项式，也不支持 mixin
- CSS 运行时只支持简单 class 选择器和分组选择器（`.parent .child` 要改成 `.parent__child`）
- 样式隔离策略为 2.0，组件默认 `isolated`

## 与普通 uni-app 的区别

- 页面后缀是 `.uvue`，没有 `App.vue` / `main.js`，对应文件是 `App.uvue` / `main.ts`
- 不支持 `rpx`，尺寸统一用 `px`
- CSS 是子集：以 flex 布局为主，不支持 `float`、通配符选择器等

## 功能

- App 启动默认进入 `pages/webview/webview`；该页无 `url` 参数时加载「设置 → 浏览器 → 主页地址」配置的网址（未配置时默认 `http://josephbee.cn`）
- `pages/webview/webview` 底部带地址栏：输入网址回车或点「打开」可在当前页切换网页；输入 `nas://index`、`nas://newtab`、`nas://settings`、`nas://videos` 会跳转到对应原生页面，输入 `nas://apps` 则在当前页加载内置帮助页
- 浏览器页（`pages/index`）地址栏输入网址，回车或点「打开」进入网页
- 未写协议时自动补 `https://`
- 内置页面：地址栏输入 `nas://newtab`（或 `nas://home`）打开新标签页，输入 `nas://settings` 打开设置页，输入 `nas://videos` 打开短视频流，输入 `nas://index` 打开浏览器页
- 内置页面由原生 `.uvue` 页面实现（`pages/home`、`pages/settings`），不联网也能打开，也不依赖 `/hybrid/html` 本地 HTML
- 内置 HTML 页：地址栏输入 `nas://apps` 打开打包进 App 的本地网页 `hybrid/html/apps.html`，由 `web-view` 承载，同样不联网；浏览器页、内置首页和设置页都提供了入口
- 帮助页底部有「打开浏览器设置」按钮，点击后通过 `hybrid/html/uni.webview.1.5.5.js` 提供的 JS 桥调用 `uni.webView.navigateTo` 跳转到 `nas://settings` 设置页
- 浏览器页「打开内置浏览器」按钮：点击后从底部弹出一个抽屉（`page-container`，`position="bottom"`，支持下滑关闭），抽屉里是一个带 mini 地址栏的 `web-view` 浏览器，加载的就是内置帮助页 `hybrid/html/apps.html`
- 浏览器页提供「内置首页」「浏览器设置」入口；内置首页里同样带地址栏和常用网站快捷方式
- 网页由 `web-view` 组件承载，导航栏标题显示去掉协议后的网址
- 底部地址栏右侧「...」按钮向上弹出菜单：菜单项「默认模式」恢复标题栏与正常留白；菜单项「全屏模式1」隐藏标题栏并让网页铺满；「全屏模式2」「全屏模式3」在全屏基础上额外留出状态栏间距（背景分别为浅色/黑色）；点击菜单外区域关闭
- 打开远程网页（http/https）时，网页内容右上角悬浮一个 `☆` 按钮，点击会从底部弹出内建帮助抽屉（抽屉与浏览器页「打开内置浏览器」共用 `components/help-drawer` 组件；内置本地页面不显示该按钮）
- 浏览器页「短视频流演示」进入竖滑视频流：`swiper vertical` 上下翻页，一屏一个视频，自动播放/暂停切换，带评论面板
- 视频列表与 `nas-web/app/videos`、`nas-web/app/h5_video` 同源，来自后端视频列表接口；服务地址在 `pages/videos/videos.uvue` 顶部的 `API_BASE` 常量里配置（线上旧版本用 `https://www.class4ever.com/videos/list`，新版本部署后改为 `/api/videos/list`；本地开发用 `http://localhost:9527/api/videos/list`）

## 平台范围

本项目仅面向 **Android 和 iOS**：

- 最低系统版本：Android 6.0 / iOS 15
- 地址栏与网页分两页：`web-view` 在部分平台是全屏的，App 端为保持一致也采用新页面打开
- App 端 `web-view` 使用系统 WebView，需要网络权限（manifest 已配置 INTERNET）
- Web、微信小程序等其他平台不在支持范围内，未做适配
