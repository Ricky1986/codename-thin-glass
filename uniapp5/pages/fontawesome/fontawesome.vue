<script setup lang="ts">
import { ref, computed } from "vue";
import iconData from "./fa-icons";

interface IconEntry {
  name: string;
  unicode: string;
  char: string;
  label: string;
}

const icons = ref<IconEntry[]>(iconData);
const search = ref("");
const copied = ref("");

const filtered = computed(() => {
  const q = search.value.toLowerCase().trim();
  if (!q) return icons.value;
  return icons.value.filter(
    (i) =>
      i.name.toLowerCase().includes(q) ||
      i.label.toLowerCase().includes(q) ||
      i.unicode.toLowerCase().includes(q)
  );
});

function copyIcon(icon: IconEntry) {
  uni.setClipboardData({
    data: icon.char,
    success: () => {
      copied.value = icon.name;
      setTimeout(() => {
        copied.value = "";
      }, 1500);
    },
  });
}

function getUnicodeDisplay(unicode: string): string {
  return "\\u" + unicode.padStart(4, "0");
}

function goBack() {
  uni.navigateBack();
}
</script>

<template>
  <view class="page">
    <!-- top bar -->
    <view class="topbar">
      <view class="topbar-row">
        <view class="back-btn" @tap="goBack">
          <text class="back-icon">←</text>
        </view>
        <input
          v-model="search"
          class="search-input"
          placeholder="搜索图标名称..."
        />
        <text class="count-text">{{ filtered.length }}</text>
      </view>
    </view>

    <!-- icon grid -->
    <scroll-view class="grid-scroll" scroll-y>
      <view class="grid">
        <view
          v-for="icon in filtered"
          :key="icon.name"
          class="cell"
          @tap="copyIcon(icon)"
        >
          <text class="cell-icon">{{ icon.char }}</text>
          <text class="cell-name">{{ copied === icon.name ? '已复制!' : icon.name }}</text>
          <text class="cell-unicode">{{ getUnicodeDisplay(icon.unicode) }}</text>
        </view>
      </view>
    </scroll-view>
  </view>
</template>

<style lang="scss" scoped>
@font-face {
  font-family: "fa-solid";
  src: url("/static/fonts/fa-solid-900.ttf") format("truetype");
}

.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #111;
}

/* ---- top bar ---- */
.topbar {
  background-color: #1c1c1e;
  padding: 12px 16px;
  padding-top: calc(env(safe-area-inset-top) + 12px);
  flex-shrink: 0;
}

.topbar-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.back-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.back-icon {
  color: #fff;
  font-size: 18px;
}

.search-input {
  flex: 1;
  height: 36px;
  border-radius: 8px;
  background-color: #2c2c2e;
  color: #fff;
  font-size: 14px;
  padding: 0 12px;
}

.count-text {
  color: #888;
  font-size: 13px;
  flex-shrink: 0;
  min-width: 40px;
  text-align: right;
}

/* ---- grid ---- */
.grid-scroll {
  flex: 1;
  padding: 8px;
}

.grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.cell {
  width: calc(25% - 6px);
  background-color: #1c1c1e;
  border-radius: 8px;
  padding: 16px 4px 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  box-sizing: border-box;
}

.cell:active {
  background-color: #2c2c2e;
}

.cell-icon {
  font-family: "fa-solid";
  font-size: 28px;
  color: #fff;
  line-height: 1;
}

.cell-name {
  color: #aaa;
  font-size: 10px;
  text-align: center;
  line-height: 1.2;
  word-break: break-all;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.cell-unicode {
  color: #666;
  font-size: 9px;
}
</style>
