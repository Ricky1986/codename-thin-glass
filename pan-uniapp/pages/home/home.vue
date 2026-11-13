<script setup lang="ts">
import { ref, reactive, computed, watch, nextTick } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { siteStore, colorForSite } from "@/stores/siteStore";
import { request, reqLog, DEFAULT_INSTANCE_URL, NETWORK_ERROR_MSG, describeResponseError } from "@/utils/api";
import { useBrowser } from "@/composables/useBrowser";
import { openInputText, openMatchedUrl } from "@/utils/openInput";

// 内置浏览器（原生 webview）逻辑见 composables/useBrowser.ts
const { openUrl, isMinimized, saveModal, closeSaveModal } = useBrowser();
//s
const LIST_KEY = 'instance_list'
const CURRENT_KEY = 'instance_current_id'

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

// 用户端只允许登录可类云实例：列表里有它、有 token，并且当前实例就是它。
// 没登录就返回 false，由调用方领去登录页
function hasDefaultLogin(): boolean {
  const inst = readList().find((i: any) => i.url === DEFAULT_INSTANCE_URL);
  if (!inst || !inst.access_token) return false;
  if (readCurrent() !== inst.id) writeCurrent(inst.id);
  return true;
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

const COLS = 4;

const showDrawer = ref(false);

const DEBUG_KEY = 'desktop_debug'
const GRID_KEY = 'desktop_grid_local'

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
function goStorageManager() {
  uni.navigateTo({ url: "/pages/storage-manager/storage-manager" });
}
function goLogout() {
  showDrawer.value = false;
  uni.showModal({
    title: '退出登录',
    content: '确定要退出登录吗？',
    success: (res) => {
      if (res.confirm) {
        const list = readList()
        const inst = list.find((i: any) => i.url === DEFAULT_INSTANCE_URL);
        if (inst) {
          inst.access_token = ''
          writeList(list)
        }
        uni.reLaunch({ url: '/pages/login/login' });
      }
    },
  });
}
function goScan() {
  showDrawer.value = false;
  uni.scanCode({
    success: (res: any) => {
      // 扫到的内容按「填进搜索框再点打开」处理：补协议、校验、匹配站点，
      // 打开规则和手输完全一致（见 utils/openInput.ts）
      openInputText(res.result);
    },
  });
}

// 底部搜索栏（假搜索框，点击打开搜索页）
function goSearchPage() {
  uni.navigateTo({ url: "/pages/search/search" });
}

// 从搜索页返回后打开 URL（地址已在搜索页补全校验过，这里只做站点匹配）
function checkSearchResult() {
  try {
    const url = uni.getStorageSync('search_open_url');
    if (url) {
      uni.removeStorageSync('search_open_url');
      openMatchedUrl(url);
    }
  } catch (_) {}
}

// --- 保存站点弹窗 ---
// 点内置浏览器标题栏的保存按钮弹出（原生 webview 浮在页面之上，所以 useBrowser 那边
// 会先把浏览器撤下去，这一屏才露得出来）。字段留在页面里，useBrowser 只管开没开、
// 该收哪个地址、默认叫什么名字。
const saveName = ref('');
const saveUrl = ref('');
watch(() => saveModal.visible, (visible) => {
  if (!visible) return;
  // url 是地址栏里那一页，名称默认取网页标题（拿不到就是空，用户自己填）
  saveName.value = saveModal.name;
  saveUrl.value = saveModal.url;
});

function onSaveConfirm() {
  const name = saveName.value.trim();
  const url = saveUrl.value.trim();
  if (!name) {
    uni.showToast({ title: '请输入站点名称', icon: 'none' });
    return;
  }
  if (!url) {
    uni.showToast({ title: '请输入站点地址', icon: 'none' });
    return;
  }
  // reloadDesktop 是先清空再逐格填的，远程实例要等两个请求，中间有一小段半空的桌面：
  // 这时候既算不出「第一个空白位」，填进去的格子也会被随后的重建冲掉
  if (grid.length < COLS * ROWS) {
    uni.showToast({ title: '桌面还在加载，稍后再试', icon: 'none' });
    return;
  }
  // 桌面就 COLS*ROWS 个格子。没有空位就不保存：站点进了列表却没有图标，
  // 界面上既看不到它，也没有别的地方能把它拖出来
  const slotIdx = grid.findIndex((s) => s.siteId === 0);
  if (slotIdx === -1) {
    uni.showToast({ title: '桌面已满，先删掉一个图标', icon: 'none' });
    return;
  }
  // 先关弹窗、把浏览器放回来：远程实例要等两个来回，不该让用户对着弹窗干等
  closeSaveModal();
  saveSiteToDesktop(name, url, slotIdx);
}

/**
 * 保存站点 = 站点入列表 + 图标占位 + 刷新桌面，都要落到当前实例上。
 * 本机实例写 unistorage（desktop_grid_local / siteStore_sites_local），
 * 远程实例写服务端（desktop_mobile_grid / desktop_mobile）。
 *
 * 全程不弹 loading：App 上 showLoading 和 showToast 抢同一个原生提示位，
 * 请求失败时那句提示会被 loading 盖掉。写盘快的时候没什么可等的，
 * 慢的时候浏览器已经回来了，用户不必盯着弹窗。
 */
async function saveSiteToDesktop(name: string, url: string, slotIdx: number) {
  // 站点必须比图标先落地：saveGrid 里的 normalizeId 会拿站点列表清洗正数 id，
  // 列表里还没有它的话，刚放上去的格子会被当成脏数据抹成 0
  let site;
  try {
    site = await siteStore.add(name, url, colorForSite(url));
  } catch (_) {
    uni.showToast({ title: '站点未能保存到服务器', icon: 'none' });
    return;
  }
  if (!site) return; // 落盘失败，siteStore 里已经提示过了

  grid[slotIdx].siteId = site.id;
  try {
    await saveGrid();
  } catch (_) {
    uni.showToast({ title: '图标位置未保存到服务器', icon: 'none' });
    return;
  }
  // 复用调试模式那颗刷新按钮的同一套逻辑：重新从当前实例的来源装载桌面与站点列表。
  // 走这一趟等于把刚写下的东西回读一遍，屏幕上这份和服务端的对不上会立刻暴露出来
  // toast 压在回读之后，并且用 finally：走到这里站点和格子都已经写成功了，
  // 后面的刷新就算炸了也不影响"存进去了"这个事实。
  // 这句提示是必要的——closeSaveModal 已经把浏览器放回屏幕上盖住了桌面，
  // 新图标用户根本看不见，屏幕上没有任何变化能说明保存成功了
  try {
    await onRefreshTap();
  } finally {
    uni.showToast({ title: '已保存', icon: 'none' });
  }
}



onShow(() => {
  // 没登录可类云实例就直接去登录页，不在首页露出空桌面
  if (!hasDefaultLogin()) {
    uni.reLaunch({ url: "/pages/login/login" });
    return;
  }
  // 从 settings 页面返回后同步调试模式状态
  debugMode.value = readDebug()['grid_visible'] === true
  checkSearchResult();
});

// --- 前端持久化 ---
// 返回写盘 Promise：拖动/删除丢掉返回值即可，保存流程要等写完再刷新桌面
function saveGrid() {
  const gridData = grid.map(s => normalizeId(s.siteId ?? 0));
  if (isLocalInstance.value) {
    uni.setStorageSync(GRID_KEY, JSON.stringify(gridData));
    return Promise.resolve(true);
  }
  return saveGridRemote(gridData);
}

function loadGridOrder(): number[] | null {
  try {
    const raw = uni.getStorageSync(GRID_KEY)
    if (raw) return JSON.parse(raw)
  } catch {}
  return null
}

/**
 * 拉取桌面排列。失败时把原因一并回给调用方：
 * ids 为 null 时桌面会按空处理，界面上得说明是「没记录」还是「接口挂了」
 */
async function loadGridRemote(): Promise<{ ok: boolean; ids: number[] | null; error?: string }> {
  return new Promise((resolve) => {
    request({
      url: '/desktop/loadGrid',
      method: 'GET',
      success: (res) => {
        const data = res.data as any;
        if (data && data.code === 200 && Array.isArray(data.data)) {
          resolve({ ok: true, ids: data.data });
        } else {
          console.error('[home] loadGrid 返回异常:', data);
          resolve({ ok: false, ids: null, error: describeResponseError(res) });
        }
      },
      fail: (err) => {
        // 静默失败是空桌面的两大成因之一，必须留痕；同时交给桌面上的提示条
        console.error('[home] loadGrid 请求未送达:', err);
        resolve({ ok: false, ids: null, error: NETWORK_ERROR_MSG });
      },
    });
  });
}

function saveGridRemote(gridData: number[]) {
  return request({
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

const BUILTIN_ICONS: Record<number, { name: string; emoji: string; color: string; cssClass: string; action: () => void }> = {
  [-1]: { name: '笔记', emoji: '\u{1F4DD}', color: '#8e8e93', cssClass: 'notes-icon', action: goNotes },
  [-3]: { name: '我', emoji: '\u{1F464}', color: '#0a84ff', cssClass: 'profile-icon', action: goProfile },
};

// 无效 id 一律归零：负数要能在内置表里找到，正数要能在站点列表里找到
function normalizeId(id: number): number {
  if (id < 0) return id in BUILTIN_ICONS ? id : 0;
  if (id > 0) {
    // 站点列表为空 = 还没加载成功（如远程请求失败），此时不清洗正数，避免误删
    if (!siteStore.sites.length) return id;
    return siteStore.sites.some((s: any) => s.id === id) ? id : 0;
  }
  return 0;
}

// 调试面板：桌面数据的来源与结果
// 空数组（成功但服务端无记录）和请求失败都会渲染成同一个空桌面，必须区分开
const gridLoadNote = ref('');

// 桌面是否正在装载。装载一上来就把 grid 清空，屏幕在这段时间是纯黑的：
// 没有这个标志，「正在拉取」和「拉取完了但确实没有图标」长得一模一样。
// 首屏（下面那次 reloadDesktop）也要算在内，所以初值是 true
const loading = ref(true);

// 接口失败提示。空串 = 没有失败；非空时桌面上常驻一条提示条（点击重试）。
// 首次装载失败也得提示：那时屏幕就是一张空桌面，不给原因等于让人以为「本来就没图标」
const loadError = ref('');

// 从当前实例的来源重新装载桌面：远程实例走 API（读 desktop_mobile_grid / desktop_mobile），
// 本机实例走本地存储（读 desktop_grid_local / siteStore_sites_local）
// force=true 强制重新拉取；false 时站点沿用「已属于该实例就跳过」的判断
// 返回 { ok, error }：桌面和站点列表是两条独立路径，任何一条失败都要说清楚是哪一条
async function reloadDesktop(force = false): Promise<{ ok: boolean; error: string }> {
  loading.value = true;
  // 中途抛错也得把「加载中」摘掉：留着的就不是「正在加载」而是「永远加载不完」了，
  // 用户除了重启没别的出路（刷新按钮也在这一屏底下）
  try {
    if (!hasDefaultLogin()) return { ok: false, error: '' };
    grid.length = 0;
    const total = COLS * ROWS;
    let ids: number[] | null = null;
    let gridError = '';
    let sitesError = '';

    if (!isLocalInstance.value) {
      const gridResult = await loadGridRemote();
      ids = gridResult.ids;
      if (!gridResult.ok) gridError = gridResult.error || '桌面加载失败';
      gridLoadNote.value = ids === null
        ? `远端失败 → 桌面按空处理${gridError ? `（${gridError}）` : ''}`
        : `远端 array(${ids.length})${ids.length ? '' : ' → 服务端无记录，桌面按空处理'}`;
      // 站点列表按当前实例装载。useRemote 内部按实例 id 幂等，这里不需要再挡一道：
      // 原先用 _remoteReady 判断，而那个标志只置位不复位，
      // 远程A → 远程B 时会被跳过，内存里一直留着 A 的站点列表
      const sitesResult = await siteStore.useRemote(force);
      if (!sitesResult.ok) sitesError = sitesResult.error || '站点列表加载失败';
    } else {
      // 站点列表以本地存储为准重读一次：_remote 是只置位不清零的模块级标志，
      // 进过远程实例后切回本机，它会一直是 true，remove()/add() 就只推远程、不写本地了
      siteStore.reload();
      ids = loadGridOrder();
      gridLoadNote.value = ids === null
        ? '本机无记录 → 桌面按空处理'
        : `本机 array(${ids.length})`;
    }

    if (ids) {
      for (const id of ids) {
        if (grid.length < total) grid.push({ siteId: normalizeId(id) });
      }
    }
    while (grid.length < total) grid.push({ siteId: 0 });

    // 哪条路径失败就说哪条；两条都失败时只说一次「连不上/服务端异常」，
    // 别把两句报错拼成一长串。本机分支读的是本地存储，没有失败路径
    const failedParts: string[] = [];
    if (gridError) failedParts.push('桌面');
    if (sitesError) failedParts.push('站点列表');
    if (failedParts.length) {
      const reason = gridError === NETWORK_ERROR_MSG || sitesError === NETWORK_ERROR_MSG
        ? NETWORK_ERROR_MSG
        : (gridError || sitesError);
      loadError.value = `${reason}，${failedParts.join('和')}未能加载`;
    } else {
      loadError.value = '';
    }
    return { ok: !failedParts.length, error: loadError.value };
  } finally {
    // 站点图标要等站点列表回来才画得出来，所以这个标志必须压到两趟都走完
    loading.value = false;
  }
}
reloadDesktop();

// 刷新桌面：重新读取后 let grid 重建，reactive 会带动渲染层更新
const refreshing = ref(false);
async function onRefreshTap() {
  if (refreshing.value) return; // 连点会跑出两次装载，grid 被交替清空后可能拼出错误结果
  refreshing.value = true;
  try {
    // 失败提示由 reloadDesktop 写进 loadError、显示为桌面上的提示条（带重试），
    // 这里不再另弹 toast：两句提示同时说同一件事，还会互相盖住
    await reloadDesktop(true);
  } finally {
    refreshing.value = false;
  }
}

function getSiteById(id: number) {
  return siteStore.sites.find((s) => s.id === id);
}

// 调试面板：内存变量的只读快照
// JSON.stringify 会遍历所有自有属性，reactive 依赖因此被完整收集 → 拖动时面板实时更新
const gridSnapshot = computed(() => JSON.stringify(grid));
const sitesSnapshot = computed(() => JSON.stringify(siteStore.sites));
// 验证切换实例后站点列表有没有跟着换：内存这份属于哪个实例 vs 当前实例
const sitesOwnerNote = computed(() => {
  const owner = siteStore._sitesInstanceId;
  const cur = readCurrent();
  return `属于实例${owner ?? '(未装载)'} / 当前${cur}${owner === cur ? ' 一致' : ' 不一致'}`;
});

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

const deleteZoneRect = ref<{ left: number; top: number; right: number; bottom: number } | null>(null);

// 删除区是 position: fixed，出现后位置不再变，量一次就够
function updateDeleteZoneRect() {
  const query = uni.createSelectorQuery();
  query.select('.delete-zone').boundingClientRect((rect: any) => {
    if (rect) {
      deleteZoneRect.value = { left: rect.left, top: rect.top, right: rect.right, bottom: rect.bottom };
    }
  }).exec();
}

function isOverDeleteZone(clientX: number, clientY: number): boolean {
  const r = deleteZoneRect.value;
  if (!r) return false; // 还没量到就当没拖到，图标落回原位
  return clientX >= r.left && clientX <= r.right && clientY >= r.top && clientY <= r.bottom;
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
  if (dragging.value.id > 0 && (Math.abs(dragOffset.x) > 5 || Math.abs(dragOffset.y) > 5) && !showDeleteZone.value) {
    showDeleteZone.value = true;
    nextTick(() => {
      updateDeleteZoneRect(); // 先量一次，手指到得早也判定得到
      // 入场动画 0.25s 带 scale(0.85→1)，动画走完再量一次，命中区才和看到的框一样大
      setTimeout(() => { if (showDeleteZone.value) updateDeleteZoneRect(); }, 300);
    });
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

function resetDrag() {
  dragging.value = null;
  targetCellIdx.value = null;
  showDeleteZone.value = false;
  deleteZoneRect.value = null;
  dragOffset.x = 0;
  dragOffset.y = 0;
}

function askDeleteSite(id: number) {
  const site = getSiteById(id);
  uni.showModal({
    title: `删除“${site ? site.name : ''}”？`,
    success: (res) => {
      if (!res.confirm) return;
      // 两处都要清：桌面格子（desktop_grid_local）+ 站点列表（siteStore_sites_local / 远端的 desktop_mobile）
      grid.forEach((s) => { if (s.siteId === id) s.siteId = 0; });
      siteStore.remove(id);
      saveGrid();
    },
  });
}

function onTouchEnd() {
  if (!dragging.value) return;
  const dragId = dragging.value.id;
  const safeIdx = computeTargetIdx(lastTouch.x, lastTouch.y);
  const fromIdx = grid.findIndex((s) => s.siteId === dragId);

  // 拖到删除区：内置图标本就不显示删除区，这里再挡一道
  if (dragId > 0 && isOverDeleteZone(lastTouch.x, lastTouch.y)) {
    resetDrag();
    askDeleteSite(dragId);
    return;
  }

  if (fromIdx !== -1 && safeIdx !== null && safeIdx !== fromIdx && grid[safeIdx].siteId === 0) {
    grid[fromIdx].siteId = 0;
    grid[safeIdx].siteId = dragId;
    saveGrid();
  }
  resetDrag();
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
      <text class="delete-zone-text">拖到此处删除碎片</text>
    </view>

    <!-- 刷新桌面：按当前实例的来源重新读取桌面与站点列表。
         只在调试模式下出现（和抽屉里的「存储管理」同一开关），
         和删除区同在右上角，删除区 z-index 更高（拖动时才出现），会盖住它 -->
    <view
      v-if="debugMode"
      :class="['refresh-btn', { spinning: refreshing }]"
      :style="{ top: `calc(${statusBarHeight}px + 24rpx)` }"
      @tap="onRefreshTap"
    >
      <image class="refresh-icon-img" src="/static/icons/refresh.svg" mode="aspectFit" />
    </view>

    <!-- 调试面板：内存变量快照（pointer-events: none，不挡拖动） -->
    <view
      v-if="debugMode"
      class="debug-hud"
      :style="{ top: `calc(${statusBarHeight}px + 116rpx)` }"
    >
      <text class="debug-hud-label">grid</text>
      <text class="debug-hud-value">{{ gridSnapshot }}</text>
      <text class="debug-hud-label">siteStore.sites</text>
      <text class="debug-hud-value">{{ sitesSnapshot }}</text>
      <text class="debug-hud-label">站点归属</text>
      <text class="debug-hud-value">{{ sitesOwnerNote }}</text>
      <text class="debug-hud-label">桌面来源</text>
      <text class="debug-hud-value">{{ gridLoadNote }}</text>
    </view>

    <!-- 调试面板：最近请求（pointer-events: none，不挡拖动） -->
    <!-- 空桌面要么是「请求成功但 data 为空数组」，要么是「请求没送达」，这里区分开 -->
    <view v-if="debugMode" class="debug-hud debug-req">
      <text class="debug-hud-label">最近请求</text>
      <text
        v-for="(r, i) in reqLog.items.slice(0, 3)"
        :key="i"
        class="debug-hud-value"
      >{{ r.method }} {{ r.url }} → {{ r.status || '✗' }}{{ r.code != null ? ` code=${r.code}` : '' }}{{ r.shape ? ` data=${r.shape}` : '' }}{{ r.err ? ` ${r.err}` : '' }}{{ r.msg && r.msg !== 'success' ? ` msg=${r.msg}` : '' }} {{ r.ms }}ms</text>
    </view>

    <!-- 抽屉菜单 -->
    <view v-if="showDrawer" class="drawer-mask" @tap="showDrawer = false" />
    <view
      :class="['drawer', { open: showDrawer }]"
      :style="{ paddingTop: statusBarHeight + 'px' }"
    >
      <view v-if="debugMode" class="drawer-header">
        <text class="drawer-alias">调试模式</text>
      </view>
      <view class="drawer-items">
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
          <text class="drawer-item-text">退出登录</text>
        </view>
        <view class="debug-badge">
          <text class="debug-badge-text">@xiaoming</text>
        </view>
      </view>
    </view>

    <!-- 接口不通/报错时的桌面提示：常驻到下一次刷新成功，点整条即可重试。
         放在 fixed 层而不是网格里：失败时网格本来就是空的，提示不该再挤占布局 -->
    <view
      v-if="loadError"
      class="load-error"
      :style="{ bottom: debugMode ? '300rpx' : '140rpx' }"
      @tap="onRefreshTap"
    >
      <text class="load-error-icon">⚠️</text>
      <text class="load-error-text">{{ loadError }}</text>
      <text class="load-error-action">{{ refreshing ? '重试中…' : '重试' }}</text>
    </view>

    <!-- + 按钮 -->
    <view class="bottom-bar">
      <view class="search-box" @tap="goSearchPage">
        <text class="search-placeholder">键入网址以打开</text>
      </view>
      <view class="add-btn" @tap="goScan">
        <image class="add-icon-img" src="/static/icons/qrcode-scan.svg" mode="aspectFit" />
      </view>
    </view>

    <!-- 图标网格 -->
    <view class="icon-grid" @touchmove="onTouchMove" @touchend="onTouchEnd">
      <!-- 装载中的占位图标：这期间 grid 是空的，没有它屏幕上什么都说明不了 -->
      <view v-if="loading" class="loading-item">
        <view class="icon-circle loading-circle">
          <image class="loading-icon-img" src="/static/icons/refresh.svg" mode="aspectFit" />
        </view>
        <text class="loading-label">加载中</text>
      </view>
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

    <!-- 保存站点弹窗。原生 webview 浮在页面之上，所以 useBrowser 开这个弹窗时
         会先把浏览器撤下去（见 openSaveModal），这一层才露得出来 -->
    <view v-if="saveModal.visible" class="save-mask" @tap="closeSaveModal">
      <view class="save-popup" @tap.stop>
        <text class="save-title">保存为碎片</text>
        <input
          v-model="saveName"
          class="save-input"
          type="text"
          placeholder="站点名称"
          placeholder-style="color:#666"
        />
        <input
          v-model="saveUrl"
          class="save-input"
          type="text"
          placeholder="站点地址"
          placeholder-style="color:#666"
        />
        <view class="save-actions">
          <view class="save-btn save-btn-cancel" @tap="closeSaveModal">
            <text class="save-btn-text">取消</text>
          </view>
          <view class="save-btn save-btn-confirm" @tap="onSaveConfirm">
            <text class="save-btn-text">保存</text>
          </view>
        </view>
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

/* ---- 刷新桌面 ---- */
/* z-index 100 和 .top-left / .bottom-bar 同层：在网格之上，在删除区（200）之下 */
.refresh-btn {
  position: fixed;
  right: 24rpx;
  z-index: 100;
  padding: 24rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.17);
  display: flex;
  align-items: center;
  justify-content: center;
}

.refresh-icon-img {
  width: 36rpx;
  height: 36rpx;
}

/* 刷新期间转起来：远程请求是异步的，不转的话点了没有任何反馈 */
.refresh-btn.spinning .refresh-icon-img {
  animation: refreshSpin 0.8s linear infinite;
}

@keyframes refreshSpin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* ---- 调试面板 ---- */
.debug-hud {
  position: fixed;
  left: 24rpx;
  z-index: 999;
  max-width: 560rpx;
  padding: 12rpx 20rpx;
  background-color: rgba(0, 0, 0, 0.65);
  border-radius: 16rpx;
  pointer-events: none;
}

.debug-hud-label {
  display: block;
  font-size: 20rpx;
  color: #8e8e93;
  font-family: monospace;
}

.debug-hud-value {
  display: block;
  margin-bottom: 8rpx;
  font-size: 20rpx;
  color: #30d158;
  font-family: monospace;
  word-break: break-all;

  &:last-child {
    margin-bottom: 0;
  }
}

/* 请求日志贴在底部栏上方，铺满整行 */
.debug-req {
  bottom: 140rpx;
  right: 24rpx;
  max-width: none;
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

/* ---- 装载中的占位图标 ---- */
/* 圆圈和文字都沿用真实图标的尺寸（.icon-circle / .icon-label 的字号），
   只是换成灰底灰字：占的是桌面上图标的位置，一眼能看出「这里待会儿会有东西」 */
.loading-item {
  grid-column: 1 / -1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12rpx;
}

.loading-circle {
  background-color: rgba(255, 255, 255, 0.12);
}

.loading-icon-img {
  width: 48rpx;
  height: 48rpx;
  animation: refreshSpin 0.8s linear infinite;
}

.loading-label {
  font-size: 26rpx;
  color: #8e8e93;
}

/* ---- 接口失败提示 ---- */
/* z-index 高于底部栏（100）、低于抽屉/弹窗：它是页内提示，不该盖住菜单和弹窗 */
.load-error {
  position: fixed;
  left: 24rpx;
  right: 24rpx;
  z-index: 110;
  display: flex;
  align-items: center;
  gap: 16rpx;
  padding: 20rpx 28rpx;
  background-color: rgba(255, 59, 48, 0.16);
  border: 1rpx solid rgba(255, 59, 48, 0.5);
  border-radius: 18rpx;
}

.load-error-icon {
  font-size: 30rpx;
}

.load-error-text {
  flex: 1;
  color: #ff6b61;
  font-size: 24rpx;
}

.load-error-action {
  color: #fff;
  font-size: 24rpx;
  font-weight: 500;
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
  height: 72rpx;
  border-radius: 24rpx;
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
  padding: 24rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.17);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.add-icon-img {
  width: 36rpx;
  height: 36rpx;
}

/* ---- 保存站点弹窗 ---- */
/* z-index 要压过抽屉（12000/12001）：它是在浏览器撤下去之后才出现的，层级上就该在最上面 */
.save-mask {
  position: fixed;
  inset: 0;
  z-index: 13000;
  background-color: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
}

.save-popup {
  width: 600rpx;
  background-color: #1c1c1e;
  border-radius: 16rpx;
  padding: 40rpx 32rpx 32rpx;
  display: flex;
  flex-direction: column;
  gap: 24rpx;
}

.save-title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
  text-align: center;
}

.save-input {
  height: 80rpx;
  background-color: #111;
  border-radius: 12rpx;
  padding: 0 24rpx;
  color: #fff;
  font-size: 28rpx;
}

.save-actions {
  display: flex;
  justify-content: flex-end;
  gap: 20rpx;
  margin-top: 8rpx;
}

.save-btn {
  padding: 16rpx 32rpx;
  border-radius: 12rpx;
}

.save-btn-cancel {
  background-color: #333;
}

.save-btn-confirm {
  background-color: #0a84ff;
}

.save-btn-text {
  color: #fff;
  font-size: 28rpx;
}

</style>
