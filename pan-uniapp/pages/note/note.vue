<script setup lang="ts">
import { ref, computed } from 'vue'
import { onLoad, onShow, onReachBottom } from '@dcloudio/uni-app'
import { noteStore } from '@/stores/noteStore'
import { request, reqLog } from '@/utils/api'

const statusBarHeight = uni.getSystemInfoSync().statusBarHeight || 0

interface NoteItem {
  id: number
  content: string
  date: string
  pinned: boolean
}

const notes = ref<NoteItem[]>([])
const loading = ref(true)
const error = ref(false)
// 真机看不到 console，失败原因直接写在失败态里给眼睛看。
// 内容（失败回调的 errMsg / 若有）拼上最近一条请求日志（URL、状态码、耗时），
// 光有 errMsg 常常只有一句「request:fail」，看不出是打到哪个地址、卡在哪一步。
const errorDetail = ref('')
const firstLoad = ref(true)

function formatTime(ts: number): string {
  const d = new Date(ts)
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const NOTE_LIST_URL = '/note/list'
const PAGE_SIZE = 20

// reqLog 是本页和首页共用的同一份模块级日志（utils/api.ts），items[0] 只是
// 「最近一条请求」，可能是首页 initGrid 刚发完的 loadGrid/loadSites，
// 直接拿来当本页的失败原因会张冠李戴。所以按 URL 认领，且只认「这次请求新写进去的那条」。
function findNoteListLog(): any {
  return reqLog.items.find(
    (r: any) => typeof r.url === 'string' && r.url.endsWith(NOTE_LIST_URL),
  )
}

// 把 catch 到的东西压成一行可读文本。
// uni.request 失败时抛的是 { errMsg }，普通异常则只有 message / name，
// 都不是的话兜到 JSON.stringify，别让面板显示成空白。
function describeError(e: any, seenLog: any): string {
  const parts: string[] = []

  let reason = ''
  if (e) {
    if (typeof e.errMsg === 'string' && e.errMsg) reason = e.errMsg
    else if (typeof e.message === 'string' && e.message) reason = e.message
    else {
      try {
        reason = JSON.stringify(e)
      } catch {
        reason = String(e)
      }
    }
  }
  parts.push(reason || '未知错误')

  // 与请求前抓的那条同引用 = 没有新日志，说明这次失败没走到 uni.request 的回调
  const log = findNoteListLog()
  if (log && log !== seenLog) {
    parts.push(
      `${log.method} ${log.url} → ${log.status || '✗'}` +
      `${log.err ? ` ${log.err}` : ''} ${log.ms}ms`,
    )
  }

  return parts.join('\n')
}

// 当前已装到列表里的最后一页、服务端总数
const page = ref(1)
const total = ref(0)
const loadingMore = ref(false)
// 正在整体重拉列表：从详情页返回时 loading 不出遮罩，但这时也不能再追加下一页
const refreshing = ref(false)
// 列表被整体重置时自增，用来作废还在路上的旧请求结果
let listSeq = 0

function mapItems(list: any[]): NoteItem[] {
  return list.map(item => ({
    id: item.note_id,
    content: item.content,
    date: formatTime(item.created_time),
    pinned: item.is_pinned === 1,
  }))
}

// 后端 /note/list 返回 { list, total, page, page_size }
function applyPage(data: any, replace: boolean) {
  const list = (data && data.list) || []
  notes.value = replace ? mapItems(list) : notes.value.concat(mapItems(list))
  total.value = Number(data && data.total) || 0
  page.value = Number(data && data.page) || 1
  noteStore.notes = notes.value
}

// 重新从第一页拉。已经翻出来的页数照样拉回来，别把用户往下翻出来的列表
// 缩回第一页（从详情页返回时 onShow 会走这里）。
async function fetchNotes(showLoading = true) {
  const seq = ++listSeq
  refreshing.value = true
  if (showLoading) {
    loading.value = true
  }
  error.value = false
  // 发请求前先记下本页已有的那条日志，catch 里靠它区分「这次写的新日志」和「上一轮的旧日志」
  const seenLog = findNoteListLog()

  const wantedPages = Math.max(1, Math.ceil(notes.value.length / PAGE_SIZE))

  try {
    let items: any[] = []
    let totalCount = 0

    for (let p = 1; p <= wantedPages; p++) {
      const res = await request({
        url: NOTE_LIST_URL,
        method: 'GET',
        data: { page: p, page_size: PAGE_SIZE },
      })
      if (seq !== listSeq) return

      const data = (res.data as any).data || {}
      const list = data.list || []
      items = items.concat(list)
      totalCount = Number(data.total) || 0

      // 不够一页或已经装完总数，后面没有东西可拉了
      if (list.length < PAGE_SIZE || items.length >= totalCount) break
    }

    if (seq !== listSeq) return
    notes.value = mapItems(items)
    total.value = totalCount
    page.value = Math.max(1, Math.ceil(items.length / PAGE_SIZE))
    noteStore.notes = notes.value
    errorDetail.value = ''
  } catch (e) {
    if (seq !== listSeq) return
    if (showLoading) error.value = true
    errorDetail.value = describeError(e, seenLog)
  } finally {
    if (seq === listSeq) {
      loading.value = false
      refreshing.value = false
    }
  }
}

// 滚到底部时追加下一页
async function loadMore() {
  if (refreshing.value || loadingMore.value) return
  if (notes.value.length >= total.value) return

  const seq = listSeq
  const next = page.value + 1
  loadingMore.value = true
  try {
    const res = await request({
      url: NOTE_LIST_URL,
      method: 'GET',
      data: { page: next, page_size: PAGE_SIZE },
    })
    if (seq !== listSeq) return
    applyPage((res.data as any).data, false)
  } catch {
    // 下一页失败就停在这，下次滚到底再试
  } finally {
    loadingMore.value = false
  }
}

onLoad(() => {
  fetchNotes()
})

onShow(() => {
  if (firstLoad.value) {
    firstLoad.value = false
    return
  }
  fetchNotes(false)
})

onReachBottom(() => {
  loadMore()
})

const pinnedNotes = computed(() => notes.value.filter(n => n.pinned))
const normalNotes = computed(() => notes.value.filter(n => !n.pinned))

const showPinned = ref(false)

function togglePinned() {
  showPinned.value = !showPinned.value
}

function previewLineOne(content: string): string {
  return content.split('\n')[0] || ''
}

function previewLineTwo(content: string): string {
  const lines = content.split('\n')
  for (let i = 1; i < lines.length; i++) {
    if (lines[i].trim()) return lines[i]
  }
  return ''
}

function goDetail(id: number) {
  uni.navigateTo({ url: `/pages/note-detail/note-detail?id=${id}` })
}
function goCompose() {
  uni.navigateTo({ url: '/pages/note-detail/note-detail?id=-1' })
}
function goHome() {
  uni.navigateBack()
}
</script>

<template>
  <view class="page" :style="{ paddingTop: `calc(${statusBarHeight}px + 44px)` }">
    <!-- 自定义导航栏 -->
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="nav-inner">
        <text class="nav-title">笔记</text>
        <view class="nav-actions">
          <!-- 外框和分隔线是纯绘制，不拦截触摸，点击穿透给底下的按钮 -->
          <view class="nav-frame" />
          <view class="nav-divider" />
          <view class="nav-refresh-btn" @tap="fetchNotes">
            <image class="nav-refresh-icon" src="/static/icons/refresh.svg" mode="aspectFit" />
          </view>
          <view class="close-btn" @tap="goHome">
            <view class="close-dot" />
          </view>
        </view>
      </view>
    </view>
    <!-- 加载中 -->
    <view v-if="loading" class="status">
      <text class="status-text">加载中...</text>
    </view>

    <!-- 加载失败 -->
    <view v-else-if="error" class="status status-failed" @tap="fetchNotes">
      <text class="status-text">加载失败，点击重试</text>
      <text v-if="errorDetail" class="status-detail">{{ errorDetail }}</text>
    </view>

    <!-- 列表 -->
    <template v-else>
      <!-- 置顶 -->
      <view v-if="pinnedNotes.length" class="section">
        <view class="section-header" @tap="togglePinned">
          <view class="section-header-left">
            <text class="section-title">置顶</text>
            <text class="section-arrow">{{ showPinned ? '▾' : '▸' }}</text>
          </view>
          <text class="section-count">{{ pinnedNotes.length }}</text>
        </view>
        <view v-if="showPinned" class="note-list">
          <view v-for="note in pinnedNotes" :key="note.id" class="note-card" @tap="goDetail(note.id)">
            <text class="note-line-one">{{ previewLineOne(note.content) }}</text>
            <text class="note-line-two">{{ previewLineTwo(note.content) }}</text>
            <view class="note-footer">
              <text class="note-date">{{ note.date }}</text>
            </view>
          </view>
        </view>
      </view>

      <!-- 笔记 -->
      <view v-if="normalNotes.length" class="section">
        <view class="section-header">
          <text class="section-title">笔记</text>
        </view>
        <view class="note-list">
          <view v-for="note in normalNotes" :key="note.id" class="note-card" @tap="goDetail(note.id)">
            <text class="note-line-one">{{ previewLineOne(note.content) }}</text>
            <text class="note-line-two">{{ previewLineTwo(note.content) }}</text>
            <view class="note-footer">
              <text class="note-date">{{ note.date }}</text>
            </view>
          </view>
        </view>
      </view>

      <!-- 空数据 -->
      <view v-if="!notes.length" class="status">
        <text class="status-text">暂无笔记</text>
      </view>
    </template>

    <!-- 撰写按钮 -->
    <view class="compose-btn" @tap="goCompose">
      <text class="compose-icon">✎</text>
    </view>
  </view>
</template>

<style lang="scss" scoped>
// ---- 导航栏 ----
// 整条导航栏统一用 px，和 note-detail.vue 保持一致：
// 原生标题栏是固定 px 高，导航栏若用 rpx 就会随屏宽变
// （88rpx 只在 375pt 屏上恰好等于 44px，414pt 屏上算出来是 48.6px），两个页面对不齐。
// 右侧按钮组那几个值就是 useBrowser 原生标题栏的原始 px，不再做换算。
$nav-h: 44px;       // 标题栏高，和 useBrowser 的 5+ 原生标题栏（固定 44px）等高
$btn-w: 44px;       // 两个按钮等宽
$pad-r: 9px;        // 外框右边缘到屏幕右边的留白
$frame-pad: 2px;    // 外框比按钮组每边多出的宽度

.page {
  min-height: 100vh;
  padding: 24rpx;
  background-color: $uni-bg-color-grey;
}

.status {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 60vh;
}

.status-text {
  font-size: $uni-font-size-base;
  color: $uni-text-color-grey;
}

// .status 默认是横排居中，失败态要「提示 + 详情」上下两行
.status-failed {
  flex-direction: column;
}

// 报错详情：等宽字体、允许换行、长 URL 强制断行，别把屏幕撑宽
.status-detail {
  margin-top: 20rpx;
  padding: 0 40rpx;
  font-family: monospace;
  font-size: 22rpx;
  line-height: 1.6;
  color: #ff6b6b;
  text-align: center;
  white-space: pre-wrap;
  word-break: break-all;
}

.section {
  margin-bottom: 32rpx;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16rpx 8rpx;
  margin-bottom: 16rpx;
}

.section-header-left {
  display: flex;
  align-items: center;
  gap: 8rpx;
}

.section-arrow {
  font-size: 28rpx;
  color: $uni-text-color-grey;
  line-height: 1;
}

.section-title {
  font-size: $uni-font-size-sm;
  font-weight: 600;
  color: $uni-text-color-grey;
  text-transform: uppercase;
  letter-spacing: 2rpx;
}

.section-count {
  font-size: 22rpx;
  color: #666;
  background-color: #2c2c2e;
  padding: 2rpx 14rpx;
  border-radius: 20rpx;
}

.note-list {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.note-card {
  padding: 28rpx 32rpx;
  background-color: $uni-bg-color;
  border-radius: 16rpx;
}

.note-line-one {
  font-size: 32rpx;
  font-weight: 600;
  color: $uni-text-color;
  line-height: 1.6;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.note-line-two {
  font-size: 28rpx;
  color: $uni-text-color-grey;
  line-height: 1.6;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.note-content {
  display: none;
}

.note-footer {
  display: flex;
  justify-content: flex-start;
}

.note-date {
  font-size: $uni-font-size-sm;
  color: $uni-text-color-grey;
}

.nav-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 9999;
  background-color: #000;
}

.nav-inner {
  height: $nav-h;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 12px;
  position: relative;
}

.nav-title {
  position: absolute;
  // 左边距对上列表里「笔记」小标题的左边缘（.page 的 24rpx + .section-header 的 8rpx），
  // 375pt 屏上是 16px。导航栏统一用固定 px（见文件头注释），所以这里直接写死 16px，
  // 不再跟着 rpx 走——代价是非 375pt 屏上和小标题差一两个像素。
  // 绝对定位的包含块是 .nav-inner 的 padding box，量的是到屏幕边的距离，所以这个值
  // 就是「距屏幕左边多少」，不用再算 .nav-inner 的 padding。
  // 注：这里不再取 $pad-r + $frame-pad，标题和右侧按钮组不再左右对称。
  left: 16px;
  color: #fff;
  font-size: 17px;
  font-weight: 600;
}

// ---- 右侧按钮组：与 useBrowser / note-detail 原生标题栏那套同款 ----
.nav-actions {
  position: absolute;
  top: 0;
  // 让出「屏幕留白 + 外框外扩」两份，框的右边缘才停在 $pad-r 上
  right: $pad-r + $frame-pad;
  height: $nav-h;
  display: flex;
  align-items: center;
}

// 外框：圆角矩形描边，比按钮矮（上下留白），左右比按钮组各外扩 $frame-pad。
// 两个按钮共用这一个框，没法只圆某两个角。
.nav-frame {
  position: absolute;
  left: -$frame-pad;
  right: -$frame-pad;
  top: 50%;
  transform: translateY(-50%);
  height: 30px;
  border: 0.5px solid rgba(255, 255, 255, 0.25);
  border-radius: 40px;
  pointer-events: none;
}

// 两个按钮分界处的短竖线，比框矮、垂直居中
.nav-divider {
  position: absolute;
  left: $btn-w;
  top: 50%;
  transform: translateY(-50%);
  width: 0.5px;
  height: 16px;
  background-color: rgba(255, 255, 255, 0.25);
  pointer-events: none;
}

// 纯图标：原来的胶囊底、内边距、圆角全部去掉，只剩一个白色图标。
// 宽度撑满 $btn-w，正好和右边的关闭按钮等宽、贴在一起，中间由 .nav-divider 分隔。
.nav-refresh-btn {
  width: $btn-w;
  height: $nav-h;
  display: flex;
  align-items: center;
  justify-content: center;
}

// 图标是 24 的 viewBox，四周自带一圈内边距（笔画只占中间约 17/24），
// 所以这里给 24px、实际画出来约 17px，和 close-dot 的 14px 是一个量级。
.nav-refresh-icon {
  width: 24px;
  height: 24px;
}

.close-btn {
  width: $btn-w;
  height: $nav-h;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  border: 1.5px solid #fff;
  background-color: transparent;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-dot::after {
  content: '';
  width: 4px;
  height: 4px;
  border-radius: 50%;
  background-color: #fff;
}

.compose-btn {
  position: fixed;
  right: 80rpx;
  bottom: 120rpx;
  width: 120rpx;
  height: 120rpx;
  border-radius: 50%;
  background-color: $uni-color-primary;
  box-shadow: 0 4rpx 20rpx rgba(10, 132, 255, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 999;
}

.compose-icon {
  color: #fff;
  font-size: 56rpx;
}
</style>
