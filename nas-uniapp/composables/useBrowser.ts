import { reactive } from 'vue'
import { onBackPress } from '@dcloudio/uni-app'

declare const uni: any
declare const plus: any

export interface OpenUrlOptions {
  showSave?: boolean
}

// 保存站点弹窗：这里只管「开没开、该收哪个地址、默认叫什么」，表单内容由页面自己拿着
export interface SaveModalState {
  visible: boolean
  url: string
  name: string
}

export interface BrowserApi {
  openUrl: (url: string, label: string, opts?: OpenUrlOptions) => void
  isMinimized: (url: string) => boolean
  saveModal: SaveModalState
  cancelSave: () => void
  confirmSave: (name: string, url: string) => void
}

// #ifdef APP-PLUS
// showTitle 是遗留死字段：只写不读，删字段会触发对象字面量多余属性报错，故保留
interface WebviewInstance { id: string; url: string; label: string; showTitle: string; currentUrl: string; pageTitle: string }

// 必须保持 reactive：模板里 isMinimized 驱动的蓝框靠渲染期读它收集依赖
const webviewInstances = reactive(new Map<string, WebviewInstance>());
// 跟踪每个 webview 的导航深度，用于返回键判断回退还是关闭
const navDepths = new Map<string, number>();
// id 必须在存活窗口间唯一，否则 getWebviewById 会取错窗口。不持久化、不重置
let nextId = 1;

// 保存站点弹窗的状态。弹窗本身画在页面里（home.vue），但原生 webview 永远浮在页面之上，
// 所以弹窗期间得先把浏览器窗口藏起来，否则弹窗会被盖住 —— saveModalWvId 就是
// 「为了开这个弹窗而被藏起来的那个窗口」，模板不读它，所以不放进 reactive。
const saveModal = reactive<SaveModalState>({ visible: false, url: '', name: '' });
let saveModalWvId = '';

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
        openSaveModal(id);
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

  // 按钮组右侧留白：group 默认紧贴屏幕右边，靠一个透明空按钮把整组往左顶。
  // 空按钮要「两端各夹一个」：右侧多个按钮的排布顺序没有文档（见上），
  // 只加一个的话它可能落在靠里那端，就变成「标题右边多一截空白」白留了；
  // 两端各一个，两种顺序下看到的都是 [留白][按钮组][留白]，结果完全一样。
  // 代价是标题可用宽度少 3*(PAD_R+FRAME_PAD)（右侧两个 + 下面左边那个），
  // 标题只有个域名、还有 ellipsis，够用。
  const PAD_R = 9;      // 框右边缘到屏幕右边的留白
  const FRAME_PAD = 2;  // 框比按钮组每边多出的宽度：框显宽，图标不贴框
  const padButton = (float: 'left' | 'right') => ({
    text: ' ',                    // 空格而非空串：确保按钮真被排进去占位
    // 按钮组要让出「屏幕留白 + 框的外扩」两份，框的右边缘才停在 PAD_R 上。
    // 两端必须等宽，宽度不一样就又得赌排布顺序了。
    width: (PAD_R + FRAME_PAD) + 'px',
    float: float as any,
  });
  // 左边那个空按钮不影响按钮组定位（左右两组按钮各贴各的边、互不干涉），
  // 只负责把左对齐的标题顶开：titleNView 只有 titleAlign、没有标题内边距，
  // 标题的左边距只能靠这种占位按钮给。取同一个宽度，域名距左边的距离
  // 就等于最右侧按钮距屏幕右边的距离。
  const buttons: any[] = [padButton('left'), padButton('right'), ...rightButtons, padButton('right')];

  // 在标题栏上给按钮画框（只加框，不动图标）。
  // titleNView 的按钮本身没有 border 属性，画框要用 tags（5+ 的「原生 View 增强」，
  // 等价于对标题栏控件调 drawRect）。
  // RectStyles.radius 是整体一个值、没法只圆某两个角，所以两个按钮共用这一个矩形框。
  // 框沿按钮组左右各外扩 FRAME_PAD，比 88px 的按钮组宽一圈，图标不至于贴着框。
  // 两个按钮之间补一条短竖线做分隔：比框矮、垂直居中。
  // 标题栏控件固定高度 44px、坐标原点在标题栏左上角，按钮组本身紧贴右边（padding-right 默认 0），
  // 只被上面那两个空按钮顶离屏幕右边 PAD_R+FRAME_PAD，所以从 frameRight 往左推就能定位。
  // 框是「纯绘制」，点它不会走另一套逻辑，而是穿透给底下真正可点的按钮：
  // ViewDrawTagStyles 没有 onClick 字段（整份 5+ nativeobj 文档里只有
  // RichTextStyles 带 onClick，而 richtext 画不了边框），rect 也不拦截触摸。
  // 按钮的点击区 = width × 标题栏高 = 44×44，盖住框的绝大部分，
  // 所以「点左侧/右侧矩形就执行操作」本来就成立，这里不用额外接线。
  // 副作用是框上下各 7px、左右各 FRAME_PAD 那圈留白也点得到（按钮高度固定 44px，收不窄），
  // 那几处底下是空占位按钮，点了没反应。
  const BAR_H = 44;    // 5+ 文档：标题栏控件固定高度 44px
  const FRAME_H = 30;  // 框高，比标题栏矮，上下留白
  const FRAME_RADIUS = '40px';
  const FRAME_COLOR = 'rgba(255,255,255,0.25)'; // 压暗，不跟图标抢视线；框和分隔线共用
  const FRAME_LINE = '0.5px';                  // 最细的线（1px 在高分屏上是 2~3 个物理像素）
  const FRAME_TOP = (BAR_H - FRAME_H) / 2;
  const btnW = parseInt(BTN_W, 10);
  // windowWidth 在部分机型是小数，取整免得细边框落在半像素上糊掉。
  // 再减掉右侧留白：框的右边缘要跟按钮组一起往里收，不能还贴屏幕边。
  const frameRight = Math.round(uni.getSystemInfoSync().windowWidth) - PAD_R;
  const groupW = btnW * rightButtons.length;
  // 按钮组和框分开定位：框以按钮组为中心左右各外扩 FRAME_PAD，
  // 分隔线要落在两个按钮的分界处，得按按钮组算，不能按框算。
  const groupRight = frameRight - FRAME_PAD;
  const groupLeft = groupRight - groupW;
  const frameLeft = groupLeft - FRAME_PAD;
  const frameW = groupW + FRAME_PAD * 2;
  const buttonFrames: any[] = [
    {
      tag: 'rect',
      id: 'browser_btn_frame',
      position: {
        top: FRAME_TOP + 'px',
        left: frameLeft + 'px',
        width: frameW + 'px',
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
        left: (groupLeft + btnW * i) + 'px',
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
      buttons: buttons as any,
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
    if (typeof t !== 'string') return;
    // 这个通道被 reporterJs 借去报地址了（它只会把 location.href 写进 title），
    // 所以长得像 URL 的一律当地址，剩下的才是页面自己的标题
    if (/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//.test(t)) {
      applyUrlTitle(wv, id, t);
      return;
    }
    // 页面标题留着给保存弹窗当默认站点名。不跟着地址变化清空：站点名本来就是
    // 站点级的，SPA 换了路由却没改标题时，留着的那个反而更接近用户想要的名字
    const inst = webviewInstances.get(id);
    if (inst) inst.pageTitle = t;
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
    webviewInstances.set(wvId, { id: wvId, url, label, showTitle: label, currentUrl: url, pageTitle: '' });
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
 * 打开保存站点弹窗：先把浏览器窗口从屏幕上撤下去，再把这一屏让给页面里的弹窗。
 * 只由 APP-PLUS 的标题栏按钮调用。
 */
function openSaveModal(id: string) {
  // #ifdef APP-PLUS
  const inst = webviewInstances.get(id);
  if (!inst) return;
  saveModalWvId = id;
  // 地址栏里显示的才是用户眼前这一页：页内跳转过之后它就不等于 create 时的 url 了
  saveModal.url = inst.currentUrl || inst.url;
  // 默认站点名取网页标题；页面还没报过标题（或标题就是个 URL）时留空，
  // 让用户自己填，placeholder 已经在提示了
  saveModal.name = inst.pageTitle || '';
  // 先把 url/name 填好再置 visible：页面那边 watch visible 时读到的必须是新值
  saveModal.visible = true;
  const w = plus.webview.getWebviewById(id);
  // 用 pop-out 而不是无参 hide()：跟最小化同一个动作语言，
  // 看到的是「页面退下去、弹窗浮上来」，而不是屏幕闪一下
  if (w) w.hide('pop-out', 200);
  // #endif
}

/** 关掉保存站点弹窗，并把之前撤下去的浏览器窗口放回来。重复调用无副作用。 */
function closeSaveModal() {
  const id = saveModalWvId;
  saveModalWvId = '';
  saveModal.visible = false;
  // #ifdef APP-PLUS
  if (id) {
    const w = plus.webview.getWebviewById(id);
    // 窗口可能已经不在了（弹窗开着时被系统手势关掉），拿不到就什么都不做
    if (w) w.show('pop-in', 200);
  }
  // #endif
}

/** 弹窗「取消」：不留下任何东西，只把浏览器放回来 */
function cancelSave() {
  closeSaveModal();
}

/**
 * 弹窗「保存」：TODO 实际保存还没做，先只关窗把浏览器放回来。
 * 签名先按最终形态定好（调用方已经在传 name/url），实现时往这里填即可。
 */
function confirmSave(name: string, url: string) {
  closeSaveModal();
}

/**
 * 返回键处理：Android 返回键/手势拦截，优先关闭活跃 webview，阻止退出应用。
 * 返回 true 表示已消费事件；undefined 表示不消费（与原来顺延到底一致，不能改成 false）。
 */
export function handleBackPress(): boolean | undefined {
  // #ifdef APP-PLUS
  if (typeof plus !== 'undefined') {
    // 弹窗开着时浏览器是藏起来的，下面按 isVisible 找窗口的循环找不到它，
    // 不在这里拦一下，返回键就直接退出应用了
    if (saveModal.visible) {
      cancelSave();
      return true;
    }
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
  return { openUrl, isMinimized, saveModal, cancelSave, confirmSave };
}
