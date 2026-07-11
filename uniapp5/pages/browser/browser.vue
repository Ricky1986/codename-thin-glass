<script setup lang="ts">
import { ref, reactive, computed, onMounted, onBeforeUnmount } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { siteStore } from "@/stores/siteStore";
import { instanceStore } from "@/stores/instanceStore";

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0;

const currentInstanceName = computed(() => {
  const inst = instanceStore.instances.find((i) => i.id === instanceStore.currentId);
  return inst ? inst.name : "本机";
});

const isLocalInstance = computed(() => {
  const inst = instanceStore.instances.find((i) => i.id === instanceStore.currentId);
  return inst ? inst.url === 'localhost' : true;
});

let nextId = 1;
const COLS = 4;
const CELL_W = 160;
const CELL_H = 160;

interface Session {
  id: number;
  url: string;
  label: string;
  active: boolean;
  currentUrl: string;
}

const sessions = ref<Session[]>([]);

function openUrl(url: string, label: string) {
  const existing = sessions.value.find((s) => s.url === url);
  if (existing) {
    sessions.value.forEach((s) => (s.active = s.id === existing.id));
    return;
  }
  sessions.value.forEach((s) => (s.active = false));
  sessions.value.push({ id: nextId++, url, label, active: true, currentUrl: url });
}

// Track the current URL of iframes as the user navigates inside them
function onIframeLoad(session: Session, event: Event) {
  const iframe = event.target as HTMLIFrameElement;
  if (!iframe) return;
  try {
    const href = iframe.contentWindow?.location?.href;
    if (href && href !== 'about:blank') {
      session.currentUrl = href;
    }
  } catch (_e) {
    // cross-origin — can't read the URL; keep currentUrl as-is
  }
}

// Allow pages we control to voluntarily report URL changes via postMessage
function handleIframeMessage(event: MessageEvent) {
  if (event.data && typeof event.data === 'object' && event.data.type === 'url-change') {
    const activeSession = sessions.value.find((s) => s.active);
    if (activeSession && event.data.url) {
      activeSession.currentUrl = event.data.url;
    }
  }
}

onMounted(() => {
  window.addEventListener('message', handleIframeMessage);
});

onBeforeUnmount(() => {
  window.removeEventListener('message', handleIframeMessage);
});

function activate(session: Session) {
  sessions.value.forEach((s) => (s.active = s.id === session.id));
}

function minimize(session: Session) {
  session.active = false;
}

function closeSession(session: Session) {
  sessions.value = sessions.value.filter((s) => s.id !== session.id);
}

function isMinimized(url: string): boolean {
  return sessions.value.some((s) => s.url === url && !s.active);
}

const infoSessionId = ref<number | null>(null);
function toggleUrlInfo(session: Session) {
  infoSessionId.value = infoSessionId.value === session.id ? null : session.id;
}
const showMenu = ref(false);
const showDrawer = ref(false);

function toggleMenu() {
  showMenu.value = !showMenu.value;
}
function goAddSite() {
  showMenu.value = false;
  uni.navigateTo({ url: "/pages/add-site/add-site" });
}
function goSettings() {
  showMenu.value = false;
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
function goDebugDb() {
  uni.navigateTo({ url: "/pages/debug-db/debug-db" });
}
function goLogout() {
  showDrawer.value = false;
  uni.showModal({
    title: '确认登出',
    content: '登出后将切换至实例 本机，您确定登出吗？',
    success: (res) => {
      if (res.confirm) {
        const inst = instanceStore.instances.find((i) => i.id === instanceStore.currentId);
        if (inst) {
          instanceStore.setToken(inst.id, '');
        }
        instanceStore.setCurrent(1);
        uni.showToast({ title: '已切换至 本机', icon: 'none' });
      }
    },
  });
}
function goScan() {
  showMenu.value = false;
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

const showTestMini = ref(false);
const testMiniUrl = ref("https://www.baidu.com");
const testMiniInput = ref("https://www.baidu.com");

function toggleTestMini() {
  showTestMini.value = !showTestMini.value;
}

function goTestUrl() {
  const input = testMiniInput.value.trim();
  if (!input) return;
  const url = /^https?:\/\//.test(input) ? input : "https://" + input;
  testMiniUrl.value = url;
  testMiniInput.value = url;
}

// 自动播放
const autoPlayed = ref(false);
onShow(() => {
  instanceStore.load();
  if (instanceStore.switchMessage) {
    uni.showToast({ title: instanceStore.switchMessage, icon: 'none' })
    instanceStore.switchMessage = ''
  }
  if (!autoPlayed.value && siteStore.autoPlaySiteId) {
    autoPlayed.value = true;
    const site = siteStore.sites.find((s) => s.id === siteStore.autoPlaySiteId);
    if (site) openUrl(site.url, site.name);
  }
});

// --- 网格 ---
interface Slot {
  siteId: number | null;
}
const grid = reactive<Slot[]>([]);

function initGrid() {
  grid.length = 0;
  const total = Math.max(siteStore.sites.length + 2, COLS * 2);
  for (let i = 0; i < total; i++) grid.push({ siteId: null });
  siteStore.sites.forEach((site, idx) => {
    if (idx < grid.length) grid[idx].siteId = site.id;
  });
}
initGrid();

function getSiteById(id: number) {
  return siteStore.sites.find((s) => s.id === id);
}

// --- 拖动 ---
const dragging = ref<any>(null);
const dragPos = reactive({ x: 0, y: 0 });
const dragOffset = reactive({ x: 0, y: 0 });

function onTouchStart(site: any, e: any) {
  dragging.value = site;
  const touch = e.touches[0];
  dragPos.x = touch.clientX;
  dragPos.y = touch.clientY;
  dragOffset.x = 0;
  dragOffset.y = 0;
}

function onTouchMove(e: any) {
  if (!dragging.value) return;
  const touch = e.touches[0];
  dragOffset.x = touch.clientX - dragPos.x;
  dragOffset.y = touch.clientY - dragPos.y;
}

function onTouchEnd() {
  if (!dragging.value) return;
  const col = Math.round(dragOffset.x / (CELL_W / 2));
  const row = Math.round(dragOffset.y / (CELL_H / 2));
  const fromIdx = grid.findIndex((s) => s.siteId === dragging.value.id);
  const fromCol = fromIdx % COLS;
  const fromRow = Math.floor(fromIdx / COLS);
  const toCol = Math.max(0, fromCol + col);
  const toRow = Math.max(0, fromRow + row);
  const toIdx = toRow * COLS + toCol;
  const safeIdx = Math.min(Math.max(0, toIdx), grid.length - 1);
  if (fromIdx !== -1 && safeIdx !== fromIdx) {
    grid[fromIdx].siteId = null;
    grid[safeIdx].siteId = dragging.value.id;
  }
  dragging.value = null;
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

    <!-- 抽屉菜单 -->
    <view v-if="showDrawer" class="drawer-mask" @tap="showDrawer = false" />
    <view
      :class="['drawer', { open: showDrawer }]"
      :style="{ paddingTop: statusBarHeight + 'px' }"
    >
      <view class="drawer-header">
        <text class="drawer-title">当前实例: {{ currentInstanceName }}</text>
      </view>
      <view class="drawer-items">
        <view class="drawer-item" @tap="goAddInstance">
          <text class="drawer-item-icon">☁️</text>
          <text class="drawer-item-text">切换 / 添加实例</text>
        </view>

        <view class="drawer-item" @tap="goSettings">
          <text class="drawer-item-icon">⚙️</text>
          <text class="drawer-item-text">设置</text>
        </view>
      </view>
      <view v-if="!isLocalInstance" class="drawer-logout" @tap="goLogout">
        <text class="drawer-item-icon">🚪</text>
        <text class="drawer-item-text">登出</text>
      </view>
    </view>

    <!-- + 按钮 -->
    <view class="bottom-bar">
      <view class="search-box">
        <input class="search-input" placeholder="键入网址以访问" />
      </view>
      <view class="add-btn" @tap="goScan">
        <text class="add-icon">扫码</text>
      </view>
    </view>

    <!-- 弹出菜单 -->
    <view v-if="showMenu" class="menu-mask" @tap="showMenu = false" />
    <view v-if="showMenu" class="popup-menu">
      <view class="popup-item" @tap="goScan">
        <text class="popup-icon">📷</text>
        <text>扫一扫</text>
      </view>
      <view class="popup-item" @tap="goAddSite">
        <text class="popup-icon">🔗</text>
        <text>手动添加</text>
      </view>
      <view class="popup-divider" />
      <view class="popup-item" @tap="goSettings">
        <text class="popup-icon">⚙️</text>
        <text>设置</text>
      </view>
    </view>

    <!-- 图标网格 -->
    <view class="icon-grid" @touchmove="onTouchMove" @touchend="onTouchEnd">
      <!-- 笔记入口 -->
      <view v-if="!isLocalInstance" class="grid-cell">
        <view class="icon-item" @tap="goNotes">
          <view class="icon-circle notes-icon">
            <text class="icon-text">📝</text>
          </view>
          <text class="icon-label">笔记</text>
        </view>
      </view>

      <!-- 测试入口 -->
      <view class="grid-cell">
        <view class="icon-item" @tap="toggleTestMini">
          <view class="icon-circle test-icon">
            <text class="icon-text">🧪</text>
          </view>
          <text class="icon-label">测试</text>
        </view>
      </view>

      <!-- 我的入口 -->
      <view class="grid-cell">
        <view class="icon-item" @tap="goProfile">
          <view class="icon-circle profile-icon">
            <text class="icon-text">👤</text>
          </view>
          <text class="icon-label">我的</text>
        </view>
      </view>

      <!-- 添加实例入口 -->
      <view class="grid-cell">
        <view class="icon-item" @tap="goAddInstance">
          <view class="icon-circle instance-icon">
            <text class="icon-text">☁️</text>
          </view>
          <text class="icon-label">添加实例</text>
        </view>
      </view>

      <!-- 数据库debug -->
      <view class="grid-cell">
        <view class="icon-item" @tap="goDebugDb">
          <view class="icon-circle debug-icon">
            <text class="icon-text">🗄️</text>
          </view>
          <text class="icon-label">数据库</text>
        </view>
      </view>

      <view v-for="(slot, idx) in grid" :key="idx" class="grid-cell">
        <view
          v-if="slot.siteId && getSiteById(slot.siteId)"
          class="icon-item"
          :class="{ dragging: dragging?.id === slot.siteId }"
          :style="
            dragging?.id === slot.siteId
              ? {
                  transform: `translate(${dragOffset.x}px, ${dragOffset.y}px)`,
                  zIndex: 300,
                  opacity: 0.8,
                }
              : {}
          "
          @tap="openUrl(getSiteById(slot.siteId).url, getSiteById(slot.siteId).name)"
          @touchstart="onTouchStart(getSiteById(slot.siteId), $event)"
        >
          <view
            class="icon-circle"
            :style="{ backgroundColor: getSiteById(slot.siteId).color }"
          >
            <text class="icon-text">{{ getSiteById(slot.siteId).name.charAt(0) }}</text>
          </view>
          <text
            class="icon-label"
            :class="{ 'icon-label-boxed': isMinimized(getSiteById(slot.siteId).url) }"
            >{{ getSiteById(slot.siteId).name }}</text
          >
        </view>
      </view>
    </view>

    <!-- 所有 session 的 webview -->
    <template v-for="s in sessions" :key="s.id">
      <view
        :class="['webview-overlay', { hidden: !s.active }]"
        :style="{ '--status-bar': statusBarHeight + 'px' }"
      >
        <view class="webview-topbar" />
        <iframe
          :src="s.url"
          class="web-frame"
          sandbox="allow-same-origin allow-scripts allow-popups allow-forms allow-top-navigation"
          @load="onIframeLoad(s, $event)"
        />
      </view>
      <view
        v-if="s.active"
        class="webview-actions"
        :style="{ top: `calc(${statusBarHeight}px + 24rpx)` }"
      >
        <view class="info-area">
          <view class="action-btn" @tap="toggleUrlInfo(s)">
            <text class="action-icon">ⓘ</text>
          </view>
          <view v-if="infoSessionId === s.id" class="url-popup">
            <text class="url-text">{{ s.currentUrl }}</text>
          </view>
        </view>
        <view class="action-btn" @tap="minimize(s)">
          <text class="action-icon">—</text>
        </view>
        <view class="action-btn" @tap="closeSession(s)">
          <view class="close-dot" />
        </view>
      </view>
    </template>

    <!-- 测试小窗 -->
    <view v-show="showTestMini" class="test-mini-overlay">
      <view class="test-mini-window">
        <view class="test-mini-topbar">
          <input
            v-model="testMiniInput"
            class="test-mini-address"
            placeholder="输入网址"
            @confirm="goTestUrl"
          />
          <view class="action-btn" @tap="goTestUrl">
            <text class="action-icon">→</text>
          </view>
          <view class="action-btn" @tap="showTestMini = false">
            <text class="action-icon">✕</text>
          </view>
        </view>
        <iframe
          :src="testMiniUrl"
          class="test-mini-frame"
          sandbox="allow-same-origin allow-scripts allow-popups allow-forms allow-top-navigation"
        />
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
  padding: 48rpx 32rpx 32rpx;
  border-bottom: 1rpx solid #333;
}

.drawer-title {
  color: #fff;
  font-size: 34rpx;
  font-weight: bold;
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

.drawer-logout {
  display: flex;
  align-items: center;
  gap: 20rpx;
  padding: 28rpx 32rpx;
  margin-top: auto;
  border-top: 1rpx solid #333;

  &:active {
    background-color: #3a3a3c;
  }
}

/* ---- 网格 ---- */
.icon-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16rpx;
  margin-top: auto;
  padding: 80rpx 24rpx 40rpx;
}

.grid-cell {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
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
.test-icon {
  background-color: #ff9500;
}
.profile-icon {
  background-color: #0a84ff;
}
.instance-icon {
  background-color: #30d158;
}
.debug-icon {
  background-color: #5e5ce6;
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

.search-input {
  flex: 1;
  color: #fff;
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

/* ---- 菜单 ---- */
.menu-mask {
  position: fixed;
  inset: 0;
  z-index: 12000;
}

.popup-menu {
  position: fixed;
  bottom: 120rpx;
  right: 24rpx;
  z-index: 12001;
  background-color: #2c2c2e;
  border-radius: 12rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.4);
  min-width: 260rpx;
  overflow: hidden;
}

.popup-item {
  display: flex;
  align-items: center;
  gap: 16rpx;
  padding: 28rpx 32rpx;
  font-size: 28rpx;
  color: #fff;
  white-space: nowrap;

  &:active {
    background-color: #3a3a3c;
  }
  &.disabled {
    color: #555;
  }
}

.popup-divider {
  height: 1px;
  background-color: #333;
  margin: 0 24rpx;
}

/* ---- webview 覆盖层 ---- */
.webview-overlay {
  position: fixed;
  inset: 0;
  z-index: 11000;
  background-color: #000;

  &.hidden {
    display: none;
  }
}

.webview-actions {
  position: fixed;
  top: 24rpx;
  left: 24rpx;
  right: 24rpx;
  z-index: 2147483647;
  display: flex;
  align-items: center;
  gap: 16rpx;
  pointer-events: none;
}

.info-area {
  position: relative;
  pointer-events: auto;
  margin-right: auto;
}

.url-popup {
  position: absolute;
  top: 72rpx;
  left: 0;
  background-color: #2c2c2e;
  border-radius: 12rpx;
  padding: 16rpx 24rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.4);
  max-width: 500rpx;
  white-space: nowrap;
}

.url-text {
  color: #fff;
  font-size: 24rpx;
}

.action-btn {
  width: 60rpx;
  height: 60rpx;
  border-radius: 50%;
  background-color: rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: auto;
}

.action-icon {
  color: #fff;
  font-size: 24rpx;
  font-weight: bold;
  line-height: 1;
}

.close-dot {
  width: 28rpx;
  height: 28rpx;
  border-radius: 50%;
  border: 3rpx solid #fff;
  background-color: transparent;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot::after {
  content: "";
  width: 8rpx;
  height: 8rpx;
  border-radius: 50%;
  background-color: #fff;
}

.web-frame {
  position: absolute;
  top: calc(var(--status-bar, 0px) + 88rpx);
  left: 0;
  width: 100%;
  height: calc(100% - var(--status-bar, 0px) - 88rpx);
  border: none;
}

.webview-topbar {
  position: absolute;
  top: var(--status-bar, 0px);
  left: 0;
  right: 0;
  height: 88rpx;
  background-color: #000;
  z-index: 1;
}

/* ---- 测试小窗 ---- */
.test-mini-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 11500;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: rgba(0, 0, 0, 0.5);
}

.test-mini-window {
  width: 600rpx;
  height: 800rpx;
  background-color: #000;
  border-radius: 16rpx;
  overflow: hidden;
  box-shadow: 0 8rpx 40rpx rgba(0, 0, 0, 0.6);
  display: flex;
  flex-direction: column;
}

.test-mini-topbar {
  display: flex;
  align-items: center;
  gap: 12rpx;
  height: 72rpx;
  padding: 0 16rpx;
  background-color: #000;
  flex-shrink: 0;
}

.test-mini-address {
  flex: 1;
  height: 52rpx;
  border-radius: 8rpx;
  background-color: #2c2c2e;
  color: #fff;
  font-size: 24rpx;
  padding: 0 20rpx;
}

.test-mini-frame {
  flex: 1;
  width: 100%;
  border: none;
}
</style>
