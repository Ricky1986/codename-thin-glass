<script setup lang="ts">
import { ref, reactive, computed, watch } from "vue";
import { onShow, onBackPress } from "@dcloudio/uni-app";
import { siteStore } from "@/stores/siteStore";
import { request } from "@/utils/api";
//s
const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'
const MSG_KEY = 'switch_message'

function readList(): any[] {
  try { const raw = uni.getStorageSync(LIST_KEY); if (raw) return JSON.parse(raw) } catch {}
  return [{ id: 1, name: '本机', url: 'localhost', logo: '', access_token: '1' }]
}
function readCurrent(): number {
  try { const v = uni.getStorageSync(CURRENT_KEY); if (v != null) return Number(v) } catch {}
  return 1
}
function writeCurrent(id: number) {
  uni.setStorageSync(CURRENT_KEY, id)
}
function writeList(list: any[]) {
  uni.setStorageSync(LIST_KEY, JSON.stringify(list))
}

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0;

const currentInstanceName = computed(() => {
  const inst = readList().find((i: any) => i.id === readCurrent());
  return inst ? inst.name : "本机";
});

const isLocalInstance = computed(() => {
  const inst = readList().find((i: any) => i.id === readCurrent());
  return inst ? inst.url === 'localhost' : true;
});

let nextId = 1;
const COLS = 4;

// #ifdef APP-PLUS
const webviewInstances = reactive(new Map<string, { id: string; url: string; label: string; showTitle: string; currentUrl: string }>());
// 跟踪每个 webview 的导航深度，用于返回键判断回退还是关闭
const navDepths = new Map<string, number>();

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
  const rightButtons: any[] = [
    {
      text: '',
      color: '#ffffff',
      fontSize: '23px',
      width: '52px',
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
      width: '44px',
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
      width: '36px',
      float: 'right' as any,
      onclick: function () {
        const w = plus.webview.getWebviewById(id);
        if (w) w.hide('pop-out', 200);
      }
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
      buttons: [
        ...rightButtons,
      ] as any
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
// #endif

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

function openUrl(url: string, label: string, opts?: { showSave?: boolean }) {
  const showSave = opts?.showSave ?? false;
  // #ifdef APP-PLUS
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
  // #endif
  // #ifndef APP-PLUS
  uni.showToast({ title: '浏览器不支持H5', icon: 'none' });
  // #endif
}

function isMinimized(url: string): boolean {
  // #ifdef APP-PLUS
  return [...webviewInstances.values()].some(i => i.url === url);
  // #endif
  // #ifndef APP-PLUS
  return false;
  // #endif
}

const showDrawer = ref(false);

const DEBUG_KEY = 'desktop_debug'
const GRID_KEY = 'desktop_grid'

function readDebug(): Record<string, boolean> {
  try { const raw = uni.getStorageSync(DEBUG_KEY); if (raw) return JSON.parse(raw) } catch {}
  return {}
}
function writeDebug(obj: Record<string, boolean>) {
  uni.setStorageSync(DEBUG_KEY, JSON.stringify(obj))
}

const debugMode = ref(false);
debugMode.value = readDebug()['grid_visible'] === true
watch(debugMode, (v) => {
  const obj = readDebug()
  obj['grid_visible'] = v
  writeDebug(obj)
});

function goSettings() {
  uni.navigateTo({ url: "/pages/settings/settings" });
}
function goNotes() {
  uni.navigateTo({ url: "/pages/note/note" });
}
function goProfile() {
  uni.navigateTo({ url: "/pages/profile/profile" });
}
function goAddInstance() {
  uni.navigateTo({ url: "/pages/instance-manager/instance-manager" });
}
function goStorageManager() {
  uni.navigateTo({ url: "/pages/storage-manager/storage-manager" });
}
function goLogout() {
  showDrawer.value = false;
  uni.showModal({
    title: '确认登出',
    content: '登出后将切换至实例 本机，您确定登出吗？',
    success: (res) => {
      if (res.confirm) {
        const currentId = readCurrent()
        const list = readList()
        const inst = list.find((i: any) => i.id === currentId);
        if (inst) {
          inst.access_token = ''
          writeList(list)
        }
        writeCurrent(1);
        uni.showToast({ title: '已切换至 本机', icon: 'none' });
      }
    },
  });
}
function goScan() {
  showDrawer.value = false;
  uni.scanCode({
    success: (res: any) => {
      const text = res.result;
      if (/^https?:\/\//.test(text)) {
        openUrl(text, text);
      } else {
        uni.showModal({
          title: "扫描结果",
          content: text,
          showCancel: false,
        });
      }
    },
  });
}

// 底部搜索栏（假搜索框，点击打开搜索页）
function findMatchingSite(url: string) {
  const normalize = (u: string) => u.replace(/\/+$/, '').toLowerCase();
  const target = normalize(url);
  return siteStore.sites.find((s: any) => normalize(s.url) === target);
}

function goSearchPage() {
  uni.navigateTo({ url: "/pages/search/search" });
}

// 从搜索页返回后打开 URL
function checkSearchResult() {
  try {
    const url = uni.getStorageSync('search_open_url');
    if (url) {
      uni.removeStorageSync('search_open_url');
      const matchedSite = findMatchingSite(url);
      if (matchedSite) {
        openUrl(url, matchedSite.name);
      } else {
        openUrl(url, url, { showSave: true });
      }
    }
  } catch (_) {}
}



// 自动播放
const autoPlayed = ref(false);
onShow(() => {
  try {
    const msg = uni.getStorageSync(MSG_KEY)
    if (msg) {
      uni.showToast({ title: msg, icon: 'none' })
      uni.removeStorageSync(MSG_KEY)
    }
  } catch {}
  // 从 settings 页面返回后同步调试模式状态
  debugMode.value = readDebug()['grid_visible'] === true
  if (!autoPlayed.value && siteStore.autoPlaySiteId) {
    autoPlayed.value = true;
    const site = siteStore.sites.find((s) => s.id === siteStore.autoPlaySiteId);
    if (site) openUrl(site.url, site.name);
  }
  checkSearchResult();
});

// Android 返回键/手势拦截：优先关闭活跃 webview，阻止退出应用
onBackPress(() => {
  // #ifdef APP-PLUS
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
  // #endif
});

// --- 前端持久化 ---
function saveGrid() {
  const gridData = grid.map(s => s.siteId ?? 0);
  if (isLocalInstance.value) {
    uni.setStorageSync(GRID_KEY, JSON.stringify(gridData));
  } else {
    saveGridRemote(gridData);
  }
}

function loadGridOrder(): number[] | null {
  try {
    const raw = uni.getStorageSync(GRID_KEY)
    if (raw) return JSON.parse(raw)
  } catch {}
  return null
}

async function loadGridRemote(): Promise<number[] | null> {
  return new Promise((resolve) => {
    request({
      url: '/desktop/loadGrid',
      method: 'GET',
      success: (res) => {
        const data = res.data as any;
        if (data && data.code === 200 && Array.isArray(data.data)) {
          resolve(data.data);
        } else {
          resolve(null);
        }
      },
      fail: () => resolve(null),
    });
  });
}

function saveGridRemote(gridData: number[]) {
  request({
    url: '/desktop/saveGrid',
    method: 'POST',
    data: { grid: gridData },
  });
}

// --- 网格 ---
interface Slot {
  siteId: number;
}
const grid = reactive<Slot[]>([]);

const ROWS = 6;


const BUILTIN_IDS = [-1, -3];
const BUILTIN_ICONS: Record<number, { name: string; emoji: string; color: string; cssClass: string; action: () => void }> = {
  [-1]: { name: '笔记', emoji: '\u{1F4DD}', color: '#8e8e93', cssClass: 'notes-icon', action: goNotes },
  [-3]: { name: '我的', emoji: '\u{1F464}', color: '#0a84ff', cssClass: 'profile-icon', action: goProfile },
};

async function initGrid() {
  grid.length = 0;
  const total = COLS * ROWS;
  let ids: number[] | null = null;

  if (!isLocalInstance.value) {
    ids = await loadGridRemote();
    if (!siteStore._remoteReady) {
      await siteStore.useRemote();
    }
  } else {
    ids = loadGridOrder();
  }

  if (ids) {
    for (const id of ids) {
      if (grid.length < total) grid.push({ siteId: id });
    }
  }
  while (grid.length < total) grid.push({ siteId: 0 });
}
initGrid();

function getSiteById(id: number) {
  return siteStore.sites.find((s) => s.id === id);
}

// --- 拖动 ---
const dragging = ref<any>(null);
const dragPos = reactive({ x: 0, y: 0 });
const dragOffset = reactive({ x: 0, y: 0 });
const lastTouch = reactive({ x: 0, y: 0 });
const targetCellIdx = ref<number | null>(null);
const gridRect = ref<{ left: number; top: number; width: number; height: number } | null>(null);
const showDeleteZone = ref(false);

function updateGridRect() {
  const query = uni.createSelectorQuery();
  query.select('.icon-grid').boundingClientRect((rect: any) => {
    if (rect) {
      gridRect.value = {
        left: rect.left,
        top: rect.top,
        width: rect.width,
        height: rect.height,
      };
    }
  }).exec();
}

// 绝对坐标吸附：根据手指在屏幕上的绝对位置计算所在格子
function computeTargetIdx(clientX: number, clientY: number): number | null {
  if (!gridRect.value) return null;
  const { left, top, width, height } = gridRect.value;
  const col = Math.floor((clientX - left) / (width / COLS));
  const row = Math.floor((clientY - top) / (height / ROWS));
  if (col < 0 || col >= COLS || row < 0 || row >= ROWS) return null;
  return row * COLS + col;
}

function onTouchStart(id: number, e: any) {
  dragging.value = { id };
  const touch = e.touches[0];
  dragPos.x = touch.clientX;
  dragPos.y = touch.clientY;
  dragOffset.x = 0;
  dragOffset.y = 0;
  lastTouch.x = touch.clientX;
  lastTouch.y = touch.clientY;
  updateGridRect();
}

function onTouchMove(e: any) {
  if (!dragging.value) return;
  e.preventDefault();
  const touch = e.touches[0];
  dragOffset.x = touch.clientX - dragPos.x;
  dragOffset.y = touch.clientY - dragPos.y;
  lastTouch.x = touch.clientX;
  lastTouch.y = touch.clientY;

  // 图标离开初始位置时显示删除区域（仅网站图标，built-in 不显示）
  if (dragging.value.id > 0 && (Math.abs(dragOffset.x) > 5 || Math.abs(dragOffset.y) > 5)) {
    showDeleteZone.value = true;
  }

  if (!debugMode.value) return;
  const idx = computeTargetIdx(touch.clientX, touch.clientY);
  // 只高亮空格子或自身
  if (idx !== null && (grid[idx].siteId === 0 || grid[idx].siteId === dragging.value.id)) {
    targetCellIdx.value = idx;
  } else {
    targetCellIdx.value = null;
  }
}

function onTouchEnd() {
  if (!dragging.value) return;
  const safeIdx = computeTargetIdx(lastTouch.x, lastTouch.y);
  const fromIdx = grid.findIndex((s) => s.siteId === dragging.value.id);
  if (fromIdx !== -1 && safeIdx !== null && safeIdx !== fromIdx && grid[safeIdx].siteId === 0) {
    grid[fromIdx].siteId = 0;
    grid[safeIdx].siteId = dragging.value.id;
    saveGrid();
  }
  dragging.value = null;
  targetCellIdx.value = null;
  showDeleteZone.value = false;
  dragOffset.x = 0;
  dragOffset.y = 0;
}
</script>

<template>
  <view class="page">
    <!-- 汉堡菜单按钮 -->
    <view
      class="top-left"
      :style="{ top: `calc(${statusBarHeight}px + 24rpx)` }"
      @tap="showDrawer = true"
    >
      <view class="menu-btn">
        <view class="menu-line" />
        <view class="menu-line" />
        <view class="menu-line" />
      </view>
      <text class="top-left-label">{{ currentInstanceName }}</text>
    </view>

    <!-- 删除区域（拖动时出现） -->
    <view
      v-if="showDeleteZone"
      class="delete-zone"
      :style="{ top: `calc(${statusBarHeight}px + 24rpx)` }"
    >
      <text class="delete-zone-icon">🗑️</text>
      <text class="delete-zone-text">拖到此处删除网络碎片</text>
    </view>

    <!-- 抽屉菜单 -->
    <view v-if="showDrawer" class="drawer-mask" @tap="showDrawer = false" />
    <view
      :class="['drawer', { open: showDrawer }]"
      :style="{ paddingTop: statusBarHeight + 'px' }"
    >
      <view class="drawer-header">
        <text v-if="debugMode" class="drawer-alias">调试模式</text>
        <text class="drawer-title">当前实例: {{ currentInstanceName }}</text>
      </view>
      <view class="drawer-items">
        <view class="drawer-item" @tap="goAddInstance">
          <text class="drawer-item-icon">☁️</text>
          <text class="drawer-item-text">切换 / 添加实例</text>
        </view>

        <view v-if="debugMode" class="drawer-item" @tap="goStorageManager">
          <text class="drawer-item-icon">💾</text>
          <text class="drawer-item-text">存储管理</text>
        </view>

        <view class="drawer-item" @tap="goSettings">
          <text class="drawer-item-icon">⚙️</text>
          <text class="drawer-item-text">设置</text>
        </view>

      </view>
      <view class="drawer-bottom">
        <view v-if="!isLocalInstance" class="drawer-logout" @tap="goLogout">
          <text class="drawer-item-icon">🚪</text>
          <text class="drawer-item-text">登出</text>
        </view>
        <view class="debug-badge">
          <text class="debug-badge-text">@xiaoming</text>
        </view>
      </view>
    </view>

    <!-- + 按钮 -->
    <view class="bottom-bar">
      <view class="search-box" @tap="goSearchPage">
        <text class="search-placeholder">键入网址以打开</text>
      </view>
      <view class="add-btn" @tap="goScan">
        <text class="add-icon">扫码</text>
      </view>
    </view>

    <!-- 图标网格 -->
    <view class="icon-grid" @touchmove="onTouchMove" @touchend="onTouchEnd">
      <view v-for="(slot, idx) in grid" :key="idx" :class="['grid-cell', { 'debug-cell': debugMode, 'drop-target': targetCellIdx === idx }]">
        <!-- 固定图标 -->
        <template v-if="slot.siteId && slot.siteId < 0 && BUILTIN_ICONS[slot.siteId]">
          <view
            class="icon-item"
            :class="{ dragging: dragging?.id === slot.siteId }"
            :style="dragging?.id === slot.siteId ? { transform: `translate(${dragOffset.x}px, ${dragOffset.y}px)`, zIndex: 300, opacity: 0.8 } : {}"
            @touchstart="onTouchStart(slot.siteId, $event)"
          >
            <view :class="['icon-circle', BUILTIN_ICONS[slot.siteId].cssClass]" @tap="BUILTIN_ICONS[slot.siteId].action">
              <text class="icon-text">{{ BUILTIN_ICONS[slot.siteId].emoji }}</text>
            </view>
            <text class="icon-label" @tap="BUILTIN_ICONS[slot.siteId].action">{{ BUILTIN_ICONS[slot.siteId].name }}</text>
          </view>
        </template>
        <!-- 站点图标 -->
        <template v-else-if="slot.siteId && slot.siteId > 0 && getSiteById(slot.siteId)">
          <view
            class="icon-item"
            :class="{ dragging: dragging?.id === slot.siteId }"
            :style="dragging?.id === slot.siteId ? { transform: `translate(${dragOffset.x}px, ${dragOffset.y}px)`, zIndex: 300, opacity: 0.8 } : {}"
            @touchstart="onTouchStart(slot.siteId, $event)"
          >
            <view
              class="icon-circle"
              :style="{ backgroundColor: getSiteById(slot.siteId).color }"
              @tap="openUrl(getSiteById(slot.siteId).url, getSiteById(slot.siteId).name)"
            >
              <text class="icon-text">{{ getSiteById(slot.siteId).name.charAt(0) }}</text>
            </view>
            <text
              class="icon-label"
              :class="{ 'icon-label-boxed': isMinimized(getSiteById(slot.siteId).url) }"
              @tap="openUrl(getSiteById(slot.siteId).url, getSiteById(slot.siteId).name)"
            >{{ getSiteById(slot.siteId).name }}</text>
          </view>
        </template>
      </view>
    </view>

  </view>
</template>

<style lang="scss" scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #000;
  position: relative;
  overflow-y: auto;
}

/* ---- 汉堡菜单 ---- */
.top-left {
  position: fixed;
  top: 24rpx;
  left: 24rpx;
  z-index: 100;
  display: flex;
  align-items: center;
  gap: 12rpx;
}

.menu-btn {
  width: 60rpx;
  height: 60rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8rpx;
}

.top-left-label {
  color: #fff;
  font-size: 40rpx;
  font-weight: 500;
}

.menu-line {
  width: 36rpx;
  height: 4rpx;
  border-radius: 2rpx;
  background-color: #fff;
}

/* ---- 抽屉 ---- */
.drawer-mask {
  position: fixed;
  inset: 0;
  z-index: 12000;
  background-color: rgba(0, 0, 0, 0.5);
}

.drawer {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  width: 500rpx;
  z-index: 12001;
  background-color: #1c1c1e;
  transform: translateX(-100%);
  transition: transform 0.25s ease;
  display: flex;
  flex-direction: column;

  &.open {
    transform: translateX(0);
  }
}

.drawer-header {
  display: flex;
  flex-direction: column;
  padding: 48rpx 32rpx 32rpx;
  border-bottom: 1rpx solid #333;
}

.drawer-alias {
  color: #ff9f0a;
  font-size: 26rpx;
  margin-bottom: 12rpx;
}

.drawer-title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
}

.debug-badge {
  padding: 28rpx 32rpx;
  margin-left: auto;
}

.debug-badge-text {
  color: #30d158;
  font-size: 22rpx;
  font-weight: 500;
}

.drawer-items {
  padding: 16rpx 0;
}

.drawer-item {
  display: flex;
  align-items: center;
  gap: 20rpx;
  padding: 28rpx 32rpx;

  &:active {
    background-color: #3a3a3c;
  }
}

.drawer-item-icon {
  font-size: 32rpx;
}

.drawer-item-text {
  color: #fff;
  font-size: 28rpx;
}

.drawer-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: auto;
  border-top: 1rpx solid #333;
  padding-bottom: 28rpx;
}

.drawer-logout {
  display: flex;
  align-items: center;
  gap: 20rpx;
  padding: 28rpx 32rpx;

  &:active {
    background-color: #3a3a3c;
  }
}

/* ---- 删除区域 ---- */
.delete-zone {
  position: fixed;
  top: 24rpx;
  right: 24rpx;
  z-index: 200;
  display: flex;
  align-items: center;
  gap: 12rpx;
  padding: 20rpx 28rpx;
  background-color: rgba(255, 59, 48, 0.12);
  border: 2rpx dashed #ff3b30;
  border-radius: 18rpx;
  animation: deleteZoneIn 0.25s ease-out;
}

@keyframes deleteZoneIn {
  from {
    opacity: 0;
    transform: scale(0.85);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.delete-zone-icon {
  font-size: 34rpx;
}

.delete-zone-text {
  color: #ff3b30;
  font-size: 26rpx;
  font-weight: 500;
  white-space: nowrap;
}

/* ---- 网格 ---- */
.icon-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16rpx;
  margin-top: auto;
  margin-bottom: auto;
  padding: 0 24rpx;
  touch-action: none;
}

.grid-cell {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

.debug-cell {
  border: 1rpx solid #333;
}

.drop-target {
  border: 2rpx solid #0a84ff;
  background-color: rgba(10, 132, 255, 0.12);
  border-radius: 16rpx;
}

/* ---- 图标 ---- */
.icon-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12rpx;
  transition: transform 0.1s;

  &.dragging {
    transition: none;
  }
}

.icon-circle {
  width: 102rpx;
  height: 102rpx;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.5);
}

.notes-icon {
  background-color: #8e8e93;
}
.profile-icon {
  background-color: #0a84ff;
}
.instance-icon {
  background-color: #30d158;
}
.storage-icon {
  background-color: #ff375f;
}

.icon-text {
  font-size: 40rpx;
  color: #fff;
  font-weight: bold;
}

.icon-label {
  font-size: 26rpx;
  color: #fff;
  text-align: center;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 120rpx;
}

.icon-label-boxed {
  border: 2rpx solid #0a84ff;
  border-radius: 8rpx;
  padding: 4rpx 12rpx;
}

/* ---- 底部栏 ---- */
.bottom-bar {
  position: fixed;
  bottom: 40rpx;
  left: 24rpx;
  right: 24rpx;
  z-index: 100;
  display: flex;
  align-items: center;
  gap: 16rpx;
}

.search-box {
  flex: 1;
  height: 60rpx;
  border-radius: 30rpx;
  background-color: #2c2c2e;
  display: flex;
  align-items: center;
  padding: 0 32rpx;
}

.search-placeholder {
  flex: 1;
  color: #8e8e93;
  font-size: 28rpx;
}

.add-btn {
  height: 60rpx;
  padding: 0 28rpx;
  border-radius: 30rpx;
  background-color: #0a84ff;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4rpx 16rpx rgba(10, 132, 255, 0.3);
  flex-shrink: 0;
}

.add-icon {
  color: #fff;
  font-size: 28rpx;
  font-weight: 500;
  line-height: 1;
  white-space: nowrap;
}

</style>
