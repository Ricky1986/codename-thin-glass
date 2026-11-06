(function(vue) {
  "use strict";
  function currentPageCaptureScreenshot(fullPage, callback) {
    var _a;
    const pages = getCurrentPages();
    const currentPage = pages[pages.length - 1];
    (_a = currentPage.vm) === null || _a === void 0 ? void 0 : _a.$viewToTempFilePath({
      wholeContent: fullPage,
      overwrite: true,
      success: (res) => {
        const fileManager = uni.getFileSystemManager();
        fileManager.readFile({
          encoding: "base64",
          filePath: res.tempFilePath,
          success(readFileRes) {
            callback(readFileRes.data, "");
          },
          fail(err) {
            callback("", `captureScreenshot fail: ${JSON.stringify(err)}`);
          }
        });
      },
      fail: (err) => {
        callback("", `captureScreenshot fail: ${JSON.stringify(err)}`);
      }
    });
  }
  function initRuntimeSocket(hosts, port, id) {
    if (hosts == "" || port == "" || id == "")
      return Promise.resolve(null);
    return hosts.split(",").reduce((promise, host) => {
      return promise.then((socket) => {
        if (socket != null)
          return Promise.resolve(socket);
        return tryConnectSocket(host, port, id);
      });
    }, Promise.resolve(null));
  }
  const SOCKET_TIMEOUT = 500;
  function tryConnectSocket(host, port, id) {
    return new Promise((resolve, reject) => {
      const socket = uni.connectSocket({
        url: `ws://${host}:${port}/${id}`,
        fail() {
          resolve(null);
        }
      });
      const timer = setTimeout(() => {
        socket.close({
          code: 1006,
          reason: "connect timeout"
        });
        resolve(null);
      }, SOCKET_TIMEOUT);
      socket.onOpen((e) => {
        clearTimeout(timer);
        resolve(socket);
      });
      socket.onClose((e) => {
        clearTimeout(timer);
        resolve(null);
      });
      socket.onError((e) => {
        clearTimeout(timer);
        resolve(null);
      });
      socket.onMessage((result) => {
        if (typeof result["data"] == "string") {
          const message = JSON.parse(result["data"]);
          if (message["type"] == "screencap") {
            const id2 = message["id"];
            currentPageCaptureScreenshot(message["fullPage"], (base64, error) => {
              socket.send({
                data: JSON.stringify({
                  id: id2,
                  base64,
                  error
                })
              });
            });
          }
        }
        resolve(null);
      });
    });
  }
  function initRuntimeSocketService() {
    const hosts = "192.168.31.57";
    const port = "8090";
    const id = "app-android_xKj5wq";
    return Promise.resolve().then(() => {
      return initRuntimeSocket(hosts, port, id).then((socket) => {
        if (socket == null) {
          return false;
        }
        return true;
      });
    }).catch(() => {
      return false;
    });
  }
  initRuntimeSocketService();
  const _style_0$4 = {};
  const _export_sfc = (sfc, props) => {
    const target = sfc.__vccOpts || sfc;
    for (const [key, val] of props) {
      target[key] = val;
    }
    return target;
  };
  const __className$3 = "GenPagesIndexIndex";
  const _sfc_main$4 = /* @__PURE__ */ vue.defineVaporSharedDataComponent({
    __dynamicSharedData: true,
    __hash: "120cb2d7",
    __className: __className$3,
    __filename: "pages/index/index.uvue",
    __name: "index",
    setup(__props) {
      const __sharedDataRenderer = vue.useSharedDataRenderer();
      const __sharedData = __sharedDataRenderer == "component" ? vue.withSharedDataComponent(new UniDynamicSharedDataComponent(vue.useSharedDataScope(), vue.useSharedDataComponentOptions({ bundleKey: "GenPagesIndexIndexSharedData", sharedDataClassId: 0 }))) : vue.withSharedDataPage(new UniDynamicSharedDataPage(vue.useSharedDataPageId(), vue.useSharedDataPageOptions({ bundleKey: "GenPagesIndexIndexSharedData", sharedDataClassId: 0 })));
      vue.useSharedDataScope(__sharedData);
      const url = vue.ref("");
      function fill(target) {
        url.value = target;
      }
      function open() {
        let target = url.value.trim();
        if (target.length === 0) {
          uni.showToast({
            title: "请输入网址",
            icon: "none"
          });
          return;
        }
        if (!target.startsWith("http://") && !target.startsWith("https://")) {
          target = "https://" + target;
        }
        uni.navigateTo({
          url: "/pages/webview/webview?url=" + encodeURIComponent(target)
        });
      }
      function openFeed() {
        uni.navigateTo({
          url: "/pages/feed/feed"
        });
      }
      return () => {
        "raw js";
        const _component_input = vue.resolveComponent("input");
        const _component_button = vue.resolveComponent("button");
        const n3 = vue.createSharedDataComponentWithFallback(_component_input, "3a559378", {
          class: "input",
          value: () => vue.unref(url),
          "onUpdate:value": () => (_value) => vue.isRef(url) ? url.value = _value : null,
          type: "text",
          "confirm-type": "go",
          placeholder: "https://www.dcloud.io",
          onConfirm: () => open
        });
        vue.setSharedData(__sharedData, 0, n3?.sharedData ?? null);
        const n5 = vue.createSharedDataComponentWithFallback(_component_button, "3a5585aa", {
          class: "btn",
          onClick: () => open
        }, {
          "default": vue.withSharedDataVaporCtx(() => {
          }, "string")
        });
        vue.setSharedData(__sharedData, 1, n5?.sharedData ?? null);
        vue.setSharedDataEvent(__sharedData, 2, () => fill("https://www.dcloud.io"));
        vue.setSharedDataEvent(__sharedData, 3, () => fill("https://uniapp.dcloud.net.cn"));
        vue.setSharedDataEvent(__sharedData, 4, openFeed);
        return __sharedData;
      };
    }
  });
  const PagesIndexIndex = /* @__PURE__ */ _export_sfc(_sfc_main$4, [["styles", [_style_0$4]], ["__scriptLang", "ts"]]);
  const _style_0$3 = {};
  const __className$2 = "GenPagesWebviewWebview";
  const _sfc_main$3 = /* @__PURE__ */ vue.defineVaporSharedDataComponent({
    __dynamicSharedData: true,
    __hash: "40820b7c",
    __className: __className$2,
    __filename: "pages/webview/webview.uvue",
    __name: "webview",
    setup(__props) {
      const __sharedDataRenderer = vue.useSharedDataRenderer();
      const __sharedData = __sharedDataRenderer == "component" ? vue.withSharedDataComponent(new UniDynamicSharedDataComponent(vue.useSharedDataScope(), vue.useSharedDataComponentOptions({ bundleKey: "GenPagesWebviewWebviewSharedData", sharedDataClassId: 0 }))) : vue.withSharedDataPage(new UniDynamicSharedDataPage(vue.useSharedDataPageId(), vue.useSharedDataPageOptions({ bundleKey: "GenPagesWebviewWebviewSharedData", sharedDataClassId: 0 })));
      vue.useSharedDataScope(__sharedData);
      const pageUrl = vue.ref("");
      const pageTitle = vue.ref("网页");
      const statusBarHeight = vue.ref(0);
      const menuVisible = vue.ref(false);
      const navStyle = vue.computed(() => {
        return {
          paddingTop: statusBarHeight.value + "px"
        };
      });
      const menuStyle = vue.computed(() => {
        return {
          top: statusBarHeight.value + 44 + 4 + "px",
          right: "8px"
        };
      });
      function toggleMenu() {
        menuVisible.value = !menuVisible.value;
      }
      function closeMenu() {
        menuVisible.value = false;
      }
      function goBack() {
        uni.navigateBack();
      }
      vue.onLoad((options) => {
        statusBarHeight.value = uni.getWindowInfo().statusBarHeight;
        const raw = options["url"];
        if (raw == null || raw.length === 0) {
          return;
        }
        let target = raw;
        try {
          target = decodeURIComponent(raw);
        } catch (e) {
          target = raw;
        }
        pageUrl.value = target;
        pageTitle.value = target.replace("https://", "").replace("http://", "");
      });
      return () => {
        "raw js";
        const _component_web_view = vue.resolveComponent("web-view");
        vue.setSharedDataEvent(__sharedData, 8, goBack);
        vue.setSharedDataEvent(__sharedData, 9, toggleMenu);
        vue.renderSharedDataEffect(() => {
          vue.setSharedDataStyle(__sharedData, 10, vue.unref(navStyle));
          vue.setSharedData(__sharedData, 11, vue.toDisplayString(vue.unref(pageTitle)));
        });
        const n7 = vue.createSharedDataComponentWithFallback(_component_web_view, "c3a5193c", {
          class: "webview",
          src: () => vue.unref(pageUrl)
        });
        vue.setSharedData(__sharedData, 0, n7?.sharedData ?? null);
        vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 1, vue.toSharedDataBoolean(vue.unref(menuVisible))), () => {
          vue.setSharedDataEvent(__sharedData, 2, closeMenu);
        });
        vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 3, vue.toSharedDataBoolean(vue.unref(menuVisible))), () => {
          vue.setSharedDataEvent(__sharedData, 4, closeMenu);
          vue.setSharedDataEvent(__sharedData, 5, closeMenu);
          vue.setSharedDataEvent(__sharedData, 6, closeMenu);
          vue.renderSharedDataEffect(() => vue.setSharedDataStyle(__sharedData, 7, vue.unref(menuStyle)));
        });
        return __sharedData;
      };
    }
  });
  const PagesWebviewWebview = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["styles", [_style_0$3]], ["__scriptLang", "ts"]]);
  const _style_0$2 = {};
  const __className$1 = "GenPagesFeedCommentPanel";
  const _sfc_main$2 = /* @__PURE__ */ vue.defineVaporSharedDataComponent({
    __dynamicSharedData: true,
    __hash: "1aaf25c2",
    __className: __className$1,
    __filename: "pages/feed/comment-panel.uvue",
    __name: "comment-panel",
    props: {
      show: { type: Boolean }
    },
    emits: ["close", "countChange"],
    setup(__props, { emit: __emit }) {
      const __sharedDataScope = vue.useSharedDataScope();
      const __sharedData = vue.withSharedDataComponent(new UniDynamicSharedDataComponent(__sharedDataScope, vue.useSharedDataComponentOptions({ bundleKey: "GenPagesFeedCommentPanelSharedData", sharedDataClassId: 0 })));
      const props = __props;
      const emit = __emit;
      const commentList = vue.ref([]);
      const commentInput = vue.ref("");
      const keyboardHeight = vue.ref(0);
      let panelMove = false;
      let panelStartY = 0;
      let panelOffset = 0;
      let panelHeight = 0;
      let lastTouchY = 0;
      let lastTouchY2 = 0;
      let bAnimating = false;
      const commentPanelRef = vue.ref(null);
      const commentScrollRef = vue.ref(null);
      const scrollDirection = vue.ref("vertical");
      const canSend = vue.computed(() => {
        return commentInput.value.trim().length > 0;
      });
      function initComments() {
        commentList.value = [
          { user: "用户A", content: "这个视频太棒了！", time: "2分钟前" },
          { user: "用户B", content: "学到了很多，感谢分享", time: "5分钟前" },
          { user: "用户C", content: "期待更多精彩内容", time: "10分钟前" },
          { user: "用户D", content: "点赞支持！", time: "15分钟前" },
          { user: "用户E", content: "很有用的教程", time: "20分钟前" }
        ];
        emit("countChange", commentList.value.length);
      }
      function handleClose() {
        keyboardHeight.value = 0;
        panelMove = false;
        panelStartY = 0;
        panelOffset = 0;
        commentScrollRef.value?.setAttribute("direction", "vertical");
        commentPanelRef.value?.style?.setProperty("transform", "");
        commentPanelRef.value?.style?.setProperty("transition-property", "none");
        emit("close");
      }
      function measurePanelHeight() {
        commentPanelRef.value?.getBoundingClientRectAsync()?.then((rect) => {
          panelHeight = rect.height;
        });
      }
      function onPanelTouchStart(_event) {
        commentPanelRef.value?.style?.setProperty("transition-duration", "0");
      }
      function onPanelTouchMove(e) {
        if (bAnimating) {
          return;
        }
        const top = commentScrollRef.value?.scrollTop ?? 0;
        const p = e.touches[0];
        lastTouchY2 = lastTouchY;
        lastTouchY = p.screenY;
        if (top <= 0.01 || panelMove) {
          if (panelStartY == 0) {
            panelStartY = p.screenY;
          }
          let offset = p.screenY - panelStartY;
          if (offset > 0) {
            panelMove = true;
            commentScrollRef.value?.setAttribute("direction", "none");
            commentPanelRef.value?.style?.setProperty("transform", "translateY(" + offset.toFixed(2) + "px)");
            panelOffset = offset;
          } else if (panelOffset > 0) {
            offset = panelStartY - p.screenY;
            if (offset > panelOffset) {
              offset = 0;
              panelMove = false;
            }
            commentScrollRef.value?.setAttribute("direction", "vertical");
            commentPanelRef.value?.style?.setProperty("transform", "translateY(" + offset.toFixed(2) + "px)");
            panelOffset = offset;
          }
        }
      }
      function resumePanel() {
        const time = 300;
        commentPanelRef.value?.style?.setProperty("transition-duration", time.toString() + "ms");
        commentPanelRef.value?.style?.setProperty("transition-timing-function", "ease-in-out");
        commentPanelRef.value?.style?.setProperty("transition-property", "transform");
        commentPanelRef.value?.style?.setProperty("transform", "translateY(0px)");
        panelMove = false;
        commentScrollRef.value?.setAttribute("direction", "vertical");
        panelStartY = 0;
        panelOffset = 0;
        setTimeout(() => {
          bAnimating = false;
          commentPanelRef.value?.style?.setProperty("transition-property", "none");
        }, time);
        bAnimating = true;
      }
      function onPanelTouchEnd(_event) {
        panelStartY = 0;
        if (bAnimating) {
          return;
        }
        const top = commentScrollRef.value?.scrollTop ?? 0;
        let bHide = panelHeight > 0 && panelHeight - panelOffset < panelHeight / 4;
        if (bHide) {
          bHide = lastTouchY2 > 0 && lastTouchY2 <= lastTouchY;
        } else if (top <= 0.01) {
          bHide = lastTouchY - lastTouchY2 > 3;
        }
        if (bHide) {
          handleClose();
        } else if (panelOffset > 0) {
          resumePanel();
        }
      }
      function onMaskClick() {
        handleClose();
      }
      function onKeyboardHeightChange(event) {
        keyboardHeight.value = event.detail.height;
      }
      function submitComment() {
        const text = commentInput.value.trim();
        if (text.length == 0) {
          return;
        }
        commentList.value.unshift({
          user: "我",
          content: text,
          time: "刚刚"
        });
        commentInput.value = "";
        emit("countChange", commentList.value.length);
      }
      vue.watch(() => props.show, (val) => {
        if (val) {
          vue.nextTick(() => {
            measurePanelHeight();
          });
        }
      });
      initComments();
      return () => {
        "raw js";
        const _setTemplateRef = vue.createSharedDataTemplateRefSetter();
        const _component_input = vue.resolveComponent("input");
        vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 0, vue.toSharedDataBoolean(__props.show)), () => {
          vue.setSharedDataEvent(__sharedData, 4, handleClose);
          vue.renderSharedDataEffect(() => {
            vue.setSharedData(__sharedData, 13, vue.toDisplayString(vue.unref(commentList).length));
            vue.setSharedDataAttr(__sharedData, 14, vue.toSharedDataScrollViewDirection(vue.unref(scrollDirection)));
          });
          vue.createSharedDataFor(vue.setSharedDataScoped(__sharedData, 2, vue.createSharedDataVFor(__sharedDataScope, () => new UniDynamicSharedData(__sharedDataScope, { bundleKey: `${__className$1}SharedData`, sharedDataClassId: 1 }))), () => vue.unref(commentList), (__sharedData_VFor0, _for_item0, _for_key0) => {
            vue.renderSharedDataEffect(() => {
              const _comment = _for_item0.value;
              const _comment_user = _comment.user;
              vue.setSharedData(__sharedData_VFor0, 1, vue.toDisplayString(_comment_user.charAt(0)));
              vue.setSharedData(__sharedData_VFor0, 2, vue.toDisplayString(_comment_user));
              vue.setSharedData(__sharedData_VFor0, 3, vue.toDisplayString(_comment.content));
              vue.setSharedData(__sharedData_VFor0, 4, vue.toDisplayString(_comment.time));
            });
            return null;
          }, (__sharedData_VFor0, comment, index) => vue.setSharedData(__sharedData_VFor0, 0, vue.toDisplayString(index)), 1);
          vue.setSharedDataTemplateRef(__sharedData, 5, (n17) => {
            _setTemplateRef(n17, commentScrollRef, null, "commentScrollRef");
          });
          vue.renderSharedDataEffect(() => vue.setSharedDataStyle(__sharedData, 15, "transform: translateY(-" + vue.unref(keyboardHeight) + "px);"));
          const n18 = vue.createSharedDataComponentWithFallback(_component_input, "6c4c1753", {
            class: "comment-input",
            value: () => vue.unref(commentInput),
            "onUpdate:value": () => (_value) => vue.isRef(commentInput) ? commentInput.value = _value : null,
            placeholder: "说点什么...",
            onConfirm: () => submitComment,
            "adjust-position": false,
            onKeyboardheightchange: () => onKeyboardHeightChange
          });
          vue.setSharedData(__sharedData, 3, n18?.sharedData ?? null);
          vue.setSharedDataEvent(__sharedData, 6, submitComment);
          vue.renderSharedDataEffect(() => vue.setSharedDataClass(__sharedData, 16, ["comment-send-btn", { "disabled": !vue.unref(canSend) }]));
          vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 1, vue.toSharedDataBoolean(vue.unref(keyboardHeight) == 0)), () => {
          });
          vue.setSharedDataEvent(__sharedData, 7, () => {
          });
          vue.setSharedDataEvent(__sharedData, 8, onPanelTouchStart);
          vue.setSharedDataEvent(__sharedData, 9, onPanelTouchMove);
          vue.setSharedDataEvent(__sharedData, 10, onPanelTouchEnd);
          vue.setSharedDataTemplateRef(__sharedData, 11, (n26) => {
            _setTemplateRef(n26, commentPanelRef, null, "commentPanelRef");
          });
          vue.setSharedDataEvent(__sharedData, 12, onMaskClick);
        });
        return __sharedData;
      };
    }
  });
  const CommentPanel = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["styles", [_style_0$2]], ["__scriptLang", "ts"]]);
  const _style_0$1 = {};
  const __className = "GenPagesFeedFeed";
  const API_BASE = "https://www.class4ever.com";
  const _sfc_main$1 = /* @__PURE__ */ vue.defineVaporSharedDataComponent({
    __dynamicSharedData: true,
    __hash: "23124f02",
    __className,
    __filename: "pages/feed/feed.uvue",
    __name: "feed",
    setup(__props) {
      const __sharedDataRenderer = vue.useSharedDataRenderer();
      const __sharedData = __sharedDataRenderer == "component" ? vue.withSharedDataComponent(new UniDynamicSharedDataComponent(vue.useSharedDataScope(), vue.useSharedDataComponentOptions({ bundleKey: "GenPagesFeedFeedSharedData", sharedDataClassId: 0 }))) : vue.withSharedDataPage(new UniDynamicSharedDataPage(vue.useSharedDataPageId(), vue.useSharedDataPageOptions({ bundleKey: "GenPagesFeedFeedSharedData", sharedDataClassId: 0 })));
      const __sharedDataScope = vue.useSharedDataScope(__sharedData);
      const $videoContextMap = /* @__PURE__ */ new Map();
      const list = vue.ref([]);
      const visibleList = vue.ref([]);
      const current = vue.ref(0);
      const index = vue.ref(0);
      const stateList = vue.ref(["pause", "unPlay", "unPlay"]);
      const showCommentPanel = vue.ref(false);
      const commentCount = vue.ref(0);
      const statusBarHeight = vue.ref(0);
      const loading = vue.ref(true);
      const loadError = vue.ref("");
      const API_VIDEOS = API_BASE + "/videos/list";
      const backStyle = vue.computed(() => {
        return {
          top: statusBarHeight.value + 8 + "px",
          left: "12px"
        };
      });
      function goBack() {
        uni.navigateBack();
      }
      function getVideoContext(idx) {
        let context = $videoContextMap.get("video-" + idx);
        if (context == null) {
          context = uni.createVideoContext("video-" + idx);
          $videoContextMap.set("video-" + idx, context);
        }
        return context;
      }
      function doPlay(idx) {
        getVideoContext(idx).play();
      }
      function doStop(idx) {
        getVideoContext(idx).stop();
        setTimeout(() => {
          stateList.value[idx] = "unPlay";
        }, 1e3);
      }
      function doPause(idx) {
        getVideoContext(idx).pause();
      }
      function changeState(idx) {
        if (stateList.value[idx] === "play") {
          doPause(idx);
        } else {
          doPlay(current.value);
        }
      }
      function onPause(idx) {
        stateList.value[idx] = "pause";
      }
      function onPlay(idx) {
        if (current.value != idx || !pageIsShow) {
          doPause(idx);
          return;
        }
        stateList.value[idx] = "play";
      }
      let pageIsShow = true;
      function snapshot(uri) {
        if (uri.length == 0)
          return "";
        return uri + (uri.indexOf("?") < 0 ? "?" : "&") + "x-oss-process=video/snapshot,t_1000,m_fast";
      }
      function pickText(obj, key) {
        if (obj == null)
          return "";
        const value = obj[key];
        return value == null ? "" : String(value);
      }
      function toFeedItem(video) {
        const uri = pickText(video, "uri");
        const title = pickText(video, "title");
        const metadata = video == null ? null : video.metadata;
        const author = pickText(metadata, "author");
        let content = title;
        if (content.length == 0 && author.length > 0) {
          content = "@" + author;
        }
        return {
          _id: pickText(video, "id"),
          content,
          src: uri,
          poster_src: snapshot(uri)
        };
      }
      function buildWindow(absIndex) {
        const n = list.value.length;
        if (n == 0)
          return [];
        if (n <= 3)
          return list.value.slice(0, n);
        let start = absIndex - absIndex % 3;
        start = (start % n + n) % n;
        const result = [];
        for (let k = 0; k < 3; k++) {
          result.push(list.value[(start + k) % n]);
        }
        return result;
      }
      let dataResetting = false;
      function applyData(items) {
        dataResetting = true;
        list.value = items;
        index.value = 0;
        current.value = 0;
        stateList.value = ["pause", "unPlay", "unPlay"];
        visibleList.value = buildWindow(0);
        loading.value = false;
        loadError.value = "";
        vue.nextTick(() => {
          dataResetting = false;
          index.value = 0;
          visibleList.value = buildWindow(0);
          setTimeout(() => doPlay(0), 30);
        });
      }
      function loadData() {
        loading.value = true;
        loadError.value = "";
        uni.request({
          url: API_VIDEOS,
          method: "GET",
          timeout: 15e3,
          success: (res) => {
            const body = res.data;
            if (body == null || body.code != 200 || !Array.isArray(body.data)) {
              const msg = pickText(body, "msg");
              loading.value = false;
              loadError.value = msg.length > 0 ? msg : "接口返回异常";
              return;
            }
            const arr = body.data;
            if (arr.length == 0) {
              loading.value = false;
              loadError.value = "没有视频";
              return;
            }
            const mapped = [];
            for (let i = 0; i < arr.length; i++) {
              mapped.push(toFeedItem(arr[i]));
            }
            applyData(mapped);
          },
          fail: (err) => {
            loading.value = false;
            loadError.value = "加载失败：" + err.errMsg;
          }
        });
      }
      function onSwiperChange(e) {
        current.value = e.detail.current;
      }
      vue.watch(current, (curr, oldCurrent) => {
        if (dataResetting)
          return;
        const changeNumber = curr - oldCurrent;
        if (changeNumber == 1 || changeNumber == -2) {
          index.value++;
        } else {
          index.value--;
        }
        if (Math.abs(changeNumber) == 2) {
          visibleList.value = buildWindow(index.value);
        }
        stateList.value.forEach((_, idx) => {
          if (idx === curr) {
            doPlay(curr);
          } else {
            doStop(idx);
          }
        });
      });
      function openCommentPanel() {
        showCommentPanel.value = true;
      }
      function closeCommentPanel() {
        showCommentPanel.value = false;
      }
      function onCommentCountChange(count) {
        commentCount.value = count;
      }
      vue.onLoad(() => {
        statusBarHeight.value = uni.getWindowInfo().statusBarHeight;
      });
      loadData();
      vue.onReady(() => {
        if (!loading.value && loadError.value.length == 0 && list.value.length > 0) {
          vue.nextTick(() => {
            setTimeout(() => doPlay(0), 30);
          });
        }
      });
      vue.onPageShow(() => {
        pageIsShow = true;
      });
      vue.onPageHide(() => {
        pageIsShow = false;
        doPause(current.value);
      });
      vue.onBackPress(() => {
        if (showCommentPanel.value) {
          closeCommentPanel();
          return true;
        }
        return false;
      });
      vue.onUnload(() => {
        doPause(current.value);
      });
      return () => {
        "raw js";
        const _component_video = vue.resolveComponent("video");
        const _component_swiper_item = vue.resolveComponent("swiper-item");
        const _component_swiper = vue.resolveComponent("swiper");
        const n10 = vue.createSharedDataComponentWithFallback(_component_swiper, "6846f756", {
          class: "swiper",
          current: () => vue.unref(current),
          circular: () => vue.unref(index) != 0,
          vertical: true,
          onChange: () => onSwiperChange
        }, {
          "default": vue.withSharedDataVaporCtx(() => {
            vue.createSharedDataFor(vue.setSharedDataScoped(__sharedData, 1, vue.createSharedDataVFor(__sharedDataScope, () => new UniDynamicSharedData(__sharedDataScope, { bundleKey: `${__className}SharedData`, sharedDataClassId: 1 }))), () => vue.unref(visibleList), (__sharedData_VFor0, _for_item0, _for_key0) => {
              const n9 = vue.createSharedDataComponentWithFallback(_component_swiper_item, "bed02082-" + _for_key0.value, { class: "swiper-item" }, {
                "default": vue.withSharedDataVaporCtx(() => {
                  const _on_click = () => changeState(_for_key0.value);
                  const _on_play = () => onPlay(_for_key0.value);
                  const _on_pause = () => onPause(_for_key0.value);
                  const n2 = vue.createSharedDataComponentWithFallback(_component_video, "bed0197c-" + _for_key0.value, {
                    class: "video-box",
                    id: () => "video-" + _for_key0.value,
                    src: () => _for_item0.value.src,
                    poster: () => _for_item0.value.poster_src,
                    autoplay: false,
                    loop: true,
                    "show-progress": false,
                    "show-fullscreen-btn": false,
                    "show-play-btn": false,
                    "show-center-play-btn": false,
                    "http-cache": true,
                    onClick: () => _on_click,
                    onPlay: () => _on_play,
                    onPause: () => _on_pause
                  });
                  vue.setSharedData(__sharedData_VFor0, 2, n2?.sharedData ?? null);
                  vue.createSharedDataIf(() => vue.setSharedData(__sharedData_VFor0, 3, vue.toSharedDataBoolean(vue.unref(stateList)[_for_key0.value] === "pause")), () => {
                  });
                  vue.setSharedDataEvent(__sharedData_VFor0, 4, () => changeState(_for_key0.value));
                  vue.renderSharedDataEffect(() => vue.setSharedData(__sharedData_VFor0, 5, vue.toDisplayString(_for_item0.value.content)));
                })
              });
              vue.setSharedData(__sharedData_VFor0, 1, n9?.sharedData ?? null);
              return n9;
            }, (__sharedData_VFor0, item, i) => vue.setSharedData(__sharedData_VFor0, 0, vue.toDisplayString(i)), 34);
          })
        });
        vue.setSharedData(__sharedData, 0, n10?.sharedData ?? null);
        vue.setSharedDataEvent(__sharedData, 7, goBack);
        vue.setSharedDataEvent(__sharedData, 8, openCommentPanel);
        vue.renderSharedDataEffect(() => {
          vue.setSharedDataStyle(__sharedData, 9, vue.unref(backStyle));
          vue.setSharedData(__sharedData, 10, vue.toDisplayString(vue.unref(commentCount)));
        });
        const n17 = vue.createSharedDataComponent(CommentPanel, "72660435", {
          show: () => vue.unref(showCommentPanel),
          onClose: () => closeCommentPanel,
          onCountChange: () => onCommentCountChange
        });
        vue.setSharedData(__sharedData, 2, n17.sharedData ?? null);
        vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 3, vue.toSharedDataBoolean(vue.unref(loading) || vue.unref(loadError).length > 0)), () => {
          vue.renderSharedDataEffect(() => {
            const _loadError = vue.unref(loadError);
            vue.setSharedData(__sharedData, 6, vue.toDisplayString(_loadError.length > 0 ? _loadError : "加载中…"));
          });
          vue.createSharedDataIf(() => vue.setSharedData(__sharedData, 4, vue.toSharedDataBoolean(vue.unref(loadError).length > 0)), () => {
            vue.setSharedDataEvent(__sharedData, 5, loadData);
          });
        });
        return __sharedData;
      };
    }
  });
  const PagesFeedFeed = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["styles", [_style_0$1]], ["__scriptLang", "ts"]]);
  __definePage("pages/index/index", PagesIndexIndex);
  __definePage("pages/webview/webview", PagesWebviewWebview);
  __definePage("pages/feed/feed", PagesFeedFeed);
  const _style_0 = {};
  const _sfc_main = /* @__PURE__ */ vue.defineVaporSharedDataComponent({
    __name: "App",
    setup(__props) {
      vue.onLaunch(() => {
        uni.__log__("log", "at App.uvue:3", "App Launch");
      });
      vue.onShow(() => {
        uni.__log__("log", "at App.uvue:7", "App Show");
      });
      vue.onHide(() => {
        uni.__log__("log", "at App.uvue:11", "App Hide");
      });
    }
  });
  const App = /* @__PURE__ */ _export_sfc(_sfc_main, [["styles", [_style_0]], ["__scriptLang", "ts"]]);
  const __global__ = typeof globalThis === "undefined" ? Function("return this")() : globalThis;
  __global__.__uniX = true;
  function createApp() {
    const app = vue.createSSRApp(App);
    return {
      app
    };
  }
  createApp().app.mount("#app");
})(Vue);
//# sourceMappingURL=file:///D:/_project/codename-thin-glass/nas-uniappx/unpackage/cache/vapor/.app-android/sourcemap/app-service.js.map
