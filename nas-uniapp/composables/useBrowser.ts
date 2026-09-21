import { reactive } from 'vue'
import { onBackPress } from '@dcloudio/uni-app'

declare const uni: any
declare const plus: any

export interface OpenUrlOptions {
  showSave?: boolean
}

export interface BrowserApi {
  openUrl: (url: string, label: string, opts?: OpenUrlOptions) => void
  isMinimized: (url: string) => boolean
}

// #ifdef APP-PLUS
// showTitle 是遗留死字段：只写不读，删字段会触发对象字面量多余属性报错，故保留
interface WebviewInstance { id: string; url: string; label: string; showTitle: string; currentUrl: string }

// 必须保持 reactive：模板里 isMinimized 驱动的蓝框靠渲染期读它收集依赖
const webviewInstances = reactive(new Map<string, WebviewInstance>());
// 跟踪每个 webview 的导航深度，用于返回键判断回退还是关闭
const navDepths = new Map<string, number>();
// id 必须在存活窗口间唯一，否则 getWebviewById 会取错窗口。不持久化、不重置
let nextId = 1;

// 顶栏只显示域名：https://www.baidu.com/index.php → baidu.com
function displayHost(href: string) {
  const m = /^[a-zA-Z][a-zA-Z0-9+.-]*:\/\/([^/?#]+)/.exec(href);
  if (!m) return href;
  let host = m[1];
  // 去掉 user:pass@ 前缀，保留端口（NAS 常带 :5000 之类）
  const at = host.lastIndexOf('@');
  if (at >= 0) host = host.slice(at + 1);
  return host.replace(/^www\./i, '');
}

// 把当前地址写进原生标题栏，当作内置浏览器的地址栏用
function applyUrlTitle(wv: any, id: string, href: string) {
  const inst = webviewInstances.get(id);
  if (inst) inst.currentUrl = href;
  try { wv.setStyle({ titleNView: { titleText: displayHost(href) } }); } catch (_e) { }
}

function syncUrl(wv: any, id: string, fallback: string) {
  let href = fallback;
  try { href = wv.getURL?.() || fallback; } catch (_e) { }
  applyUrlTitle(wv, id, href);
}

function createNativeWebview(url: string, id: string, label: string, showSaveButton?: boolean) {
  // 两个按钮统一 44px（5+ 按钮的默认宽度）：宽度一样，下面那两个框就不必赌
  // 「哪个按钮在左、哪个在右」——右侧多个按钮的排布顺序官方文档没写，等宽就一定对得上。
  // 总宽仍是 44+44=88px，和原来的 52+36 一样，两个图标各最多挪 6px，图标本身不动。
  const BTN_W = '44px';
  const rightButtons: any[] = [
    {
      text: '',
      color: '#ffffff',
      fontSize: '23px',
      width: BTN_W,
      float: 'right' as any,
      fontSrc: '_www/static/fonts/guanbi/Untitled-nocolor.ttf',
      onclick: function () {
        const w = plus.webview.getWebviewById(id);
        if (w) w.close('pop-out', 200);
        // remove from tracking
        webviewInstances.delete(id);
        navDepths.delete(id);
      }
    },
  ];
  if (showSaveButton) {
    rightButtons.push({
      text: '',
      color: '#ffffff',
      fontSize: '20px',
      width: BTN_W,
      float: 'right' as any,
      fontSrc: '_www/static/fonts/fa-solid-900.ttf',
      onclick: function () {
        // TODO: save functionality
      }
    });
  } else {
    rightButtons.push({
      text: '—',
      color: '#ffffff',
      fontSize: '16px',
      fontWeight: 'bold' as any,
      width: BTN_W,
      float: 'right' as any,
      onclick: function () {
        const w = plus.webview.getWebviewById(id);
        if (w) w.hide('pop-out', 200);
      }
    });
  }

  // 在标题栏上给按钮画框（只加框，不动图标）。
  // titleNView 的按钮本身没有 border 属性，画框要用 tags（5+ 的「原生 View 增强」，
  // 等价于对标题栏控件调 drawRect）。
  // RectStyles.radius 是整体一个值、没法只圆某两个角，所以两个按钮共用这一个矩形框：
  // 它的左上/左下角就是左边按钮的左上/左下角，右上/右下角就是右边按钮的右上/右下角。
  // 两个按钮之间补一条短竖线做分隔：比框矮、垂直居中。
  // 标题栏控件固定高度 44px、坐标原点在标题栏左上角，按钮组紧贴右边（padding-right 默认 0），
  // 所以从右往左按 width 累加就能定位。
  const BAR_H = 44;    // 5+ 文档：标题栏控件固定高度 44px
  const FRAME_H = 30;  // 框高，比标题栏矮，上下留白
  const FRAME_RADIUS = '40px';
  const FRAME_COLOR = 'rgba(255,255,255,0.4)'; // 压暗，不跟图标抢视线
  const FRAME_LINE = '0.5px';                  // 最细的线（1px 在高分屏上是 2~3 个物理像素）
  const FRAME_TOP = (BAR_H - FRAME_H) / 2;
  const btnW = parseInt(BTN_W, 10);
  // windowWidth 在部分机型是小数，取整免得细边框落在半像素上糊掉
  const frameRight = Math.round(uni.getSystemInfoSync().windowWidth);
  const groupW = btnW * rightButtons.length;
  const frameLeft = frameRight - groupW;
  const buttonFrames: any[] = [
    {
      tag: 'rect',
      id: 'browser_btn_frame',
      position: {
        top: FRAME_TOP + 'px',
        left: frameLeft + 'px',
        width: groupW + 'px',
        height: FRAME_H + 'px',
      },
      rectStyles: {
        color: 'rgba(0,0,0,0)', // 只描边，不填充
        borderColor: FRAME_COLOR,
        borderWidth: FRAME_LINE,
        radius: FRAME_RADIUS,
      },
    },
  ];
  // 按钮之间的短竖线，落在左边那个按钮的最右侧（也就是两个按钮的分界处），
  // 高度比框矮，上下留白靠垂直居中来分。粗细和颜色跟框一致。
  const DIVIDER_H = 16;
  for (let i = 1; i < rightButtons.length; i++) {
    buttonFrames.push({
      tag: 'rect',
      id: 'browser_btn_divider_' + i,
      position: {
        top: (FRAME_TOP + (FRAME_H - DIVIDER_H) / 2) + 'px',
        left: (frameLeft + btnW * i) + 'px',
        width: FRAME_LINE,
        height: DIVIDER_H + 'px',
      },
      rectStyles: { color: FRAME_COLOR },
    });
  }

  const wv = plus.webview.create(url, id, {
    top: '-8px',
    bottom: '0px',
    scrollIndicator: 'vertical' as any,
    popGesture: 'none' as any,
    titleNView: {
      backgroundColor: '#000000',
      titleText: '',
      titleColor: '#fff',
      titleSize: '15px',
      titleAlign: 'left' as any,
      titleOverflow: 'ellipsis' as any,
      autoStyle: false,
      buttons: rightButtons as any,
      // tags 只在创建 titleNView 时生效，之后改不了（要动态改得用 getTitleNView 重画）
      tags: buttonFrames,
    }
  });
  // 当 webview 被系统返回键/手势关闭时，清理追踪数据
  wv.addEventListener('close', function () {
    webviewInstances.delete(id);
    navDepths.delete(id);
  }, false);
  // 页面加载完成 → 刷新地址栏
  wv.addEventListener('loaded', function () {
    syncUrl(wv, id, url);
  }, false);
  // 页面内 JS 改 document.title 时上报地址（用于 SPA 路由跳转，见 injectPageHooks）
  wv.addEventListener('titleUpdate', function (e: any) {
    const t = e && e.title;
    if (typeof t === 'string' && /^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//.test(t)) {
      applyUrlTitle(wv, id, t);
    }
  }, false);
  syncUrl(wv, id, url);
  return wv;
}

function hideAllAppWebviews() {
  webviewInstances.forEach((_inst, id) => {
    const w = plus.webview.getWebviewById(id);
    if (w) w.hide();
  });
}

// 向原生 webview 注入页面钩子：左边缘右滑返回 + 地址上报
function injectPageHooks(wv: any, wvId: string, startUrl: string) {
  // 初始化导航深度（首次加载不算导航）
  navDepths.set(wvId, 0);

  const jsCode = `
(function(){
  var startUrl=${JSON.stringify(startUrl)};
  var startX=0,startY=0,swiping=false;
  var EDGE=30,THRESHOLD=80;
  var el=document.getElementById('__swipe_back_edge__');
  if(!el){
    el=document.createElement('div');
    el.id='__swipe_back_edge__';
    el.style.cssText='position:fixed;top:0;left:0;width:'+EDGE+'px;height:100%;z-index:2147483646;pointer-events:auto;';
    document.documentElement.appendChild(el);
  }
  function onStart(e){var t=e.touches[0];startX=t.clientX;startY=t.clientY;swiping=true;}
  function onMove(e){
    if(!swiping)return;
    var t=e.touches[0],dx=t.clientX-startX,dy=t.clientY-startY;
    if(dx>10&&dx>Math.abs(dy)*1.5)e.preventDefault();
  }
  function onEnd(e){
    if(!swiping)return;swiping=false;
    var t=e.changedTouches[0],dx=t.clientX-startX,dy=t.clientY-startY;
    if(dx>THRESHOLD&&dx>Math.abs(dy)*1.5){
      if(window.location.href!==startUrl)try{history.back();}catch(e){}
      else try{plus.webview.currentWebview().close('pop-out',200);}catch(e){}
    }
  }
  el.removeEventListener('touchstart',onStart);el.addEventListener('touchstart',onStart,{passive:false});
  el.removeEventListener('touchmove',onMove);el.addEventListener('touchmove',onMove,{passive:false});
  el.removeEventListener('touchend',onEnd);el.addEventListener('touchend',onEnd);
})();
`;

  // 页面里拿不到 plus API，只能靠改 document.title 让原生层收到 titleUpdate
  const reporterJs = `
(function(){
  if(window.__url_reporter__)return;
  window.__url_reporter__=true;
  function report(){try{document.title=location.href;}catch(e){}}
  var push=history.pushState,replace=history.replaceState;
  history.pushState=function(){var r=push.apply(this,arguments);report();return r;};
  history.replaceState=function(){var r=replace.apply(this,arguments);report();return r;};
  window.addEventListener('hashchange',report);
  window.addEventListener('popstate',report);
  report();
})();
`;
  // 首次注入（iOS 左边缘右滑 + 初始地址上报）
  wv.evalJS(jsCode);
  wv.evalJS(reporterJs);
  // 每次页面加载完成后重新注入 + 递增导航深度
  let firstLoad = true;
  wv.addEventListener('loaded', function () {
    if (!firstLoad) {
      // 用户在 webview 内跳转了页面，深度 +1
      navDepths.set(wvId, (navDepths.get(wvId) || 0) + 1);
    }
    firstLoad = false;
    setTimeout(function () {
      try { wv.evalJS(jsCode); } catch (e) { }
      try { wv.evalJS(reporterJs); } catch (e) { }
    }, 100);
  }, false);
}
// #endif

/**
 * 打开（或唤回）内置浏览器窗口。APP 端创建原生 webview，其他端提示不支持。
 */
export function openUrl(url: string, label: string, opts?: OpenUrlOptions) {
  const showSave = opts?.showSave ?? false;
  // #ifdef APP-PLUS
  if (typeof plus !== 'undefined') {
    hideAllAppWebviews();
    // check if webview for this URL already exists
    const existing = [...webviewInstances.values()].find(i => i.url === url);
    if (existing) {
      const wv = plus.webview.getWebviewById(existing.id);
      if (wv) {
        wv.show('pop-in', 200);
        return;
      }
      webviewInstances.delete(existing.id);
    }
    // create new webview
    const wvId = 'ext_wv_' + (nextId++);
    const wv = createNativeWebview(url, wvId, label, showSave);
    wv.show('pop-in', 200);
    injectPageHooks(wv, wvId, url);
    webviewInstances.set(wvId, { id: wvId, url, label, showTitle: label, currentUrl: url });
    return;
  }
  // #endif
  uni.showToast({ title: '浏览器不支持H5', icon: 'none' });
}

/**
 * 该 url 是否已有内置浏览器窗口。模板中可直接调用，依赖 reactive Map 保持响应。
 */
export function isMinimized(url: string): boolean {
  // #ifdef APP-PLUS
  if (typeof plus !== 'undefined') {
    return [...webviewInstances.values()].some(i => i.url === url);
  }
  // #endif
  return false;
}

/**
 * 返回键处理：Android 返回键/手势拦截，优先关闭活跃 webview，阻止退出应用。
 * 返回 true 表示已消费事件；undefined 表示不消费（与原来顺延到底一致，不能改成 false）。
 */
export function handleBackPress(): boolean | undefined {
  // #ifdef APP-PLUS
  if (typeof plus !== 'undefined') {
    for (const [id] of webviewInstances) {
      const wv = plus.webview.getWebviewById(id);
      if (wv && wv.isVisible()) {
        // 尝试回退 webview 内的历史
        const depth = navDepths.get(id) || 0;
        if (depth > 0) {
          navDepths.set(id, depth - 1);
          try { wv.evalJS('try{history.back();}catch(e){}'); } catch (_e) { }
        } else {
          wv.close('pop-out', 200);
          webviewInstances.delete(id);
          navDepths.delete(id);
        }
        return true; // 消费事件，阻止退出应用
      }
    }
  }
  // #endif
}

/**
 * 组合式入口：注册返回键拦截，返回公开 API。必须在页面的 setup 中调用。
 *
 * 注意 webview 状态是模块级单例的：若将来第二个页面也调用 useBrowser()，
 * 它的 onBackPress 会一并接管首页打开的窗口。届时需要给实例加 owner 标记。
 */
export function useBrowser(): BrowserApi {
  onBackPress(() => handleBackPress());
  return { openUrl, isMinimized };
}
