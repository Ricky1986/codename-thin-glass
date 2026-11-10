<script setup>
import { computed } from 'vue'

const props = defineProps({
  // 总条数
  total: {
    type: Number,
    default: 0,
  },
  // 每页条数
  pageSize: {
    type: Number,
    default: 10,
  },
  // 当前页
  currentPage: {
    type: Number,
    default: 1,
  },
  // 数字按钮最多个数，通常不可小于 4
  btnNum: {
    type: Number,
    default: 10,
  },
  // 是否显示总条数
  showTotal: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['change'])

const maxPage = computed(() => Math.max(1, Math.ceil(props.total / props.pageSize)))

// 中间有哪些数字
const pagerMiddle = computed(() => {
  const arr = []
  const btnMid = props.btnNum - 2

  let half
  let left

  if (btnMid % 2) {
    half = Math.floor(btnMid / 2)
    left = half
  } else {
    half = btnMid / 2
    left = half - 1
  }

  const current = parseInt(props.currentPage)

  // 初步生成数组
  for (let i = current - left; i < current + half + 1; i++) {
    if (i > 1 && i < maxPage.value) arr.push(i)
  }

  // 补齐
  if (arr.length < btnMid) {
    // 补齐右边
    if (arr[0] === 2) {
      const length = arr.length
      for (let i = 2 + length; i < 2 + btnMid; i++) {
        if (i < maxPage.value) arr.push(i)
      }
    } else {
      // 补齐左边
      const firstChild = arr[0]
      const need = btnMid - arr.length + 1
      for (let i = firstChild - 1; i > firstChild - need; i--) {
        if (i > 1) arr.unshift(i)
      }
    }
  }

  return arr
})

function setPage(param) {
  let page = parseInt(props.currentPage)

  if (param === 'prev') page--
  else if (param === 'next') page++
  else page = parseInt(param)

  emit('change', page)
}
</script>

<template>
  <div class="pager">
    <ul>
      <!-- 总条数 -->
      <li v-show="showTotal" class="count">共{{ total }}条记录</li>

      <!-- 按钮：上一页 -->
      <li @click="setPage('prev')" class="n" :class="{ hide: currentPage == 1 }">
        &lt; 上一页
      </li>

      <!-- 按钮：第 1 页 -->
      <li v-if="maxPage > 1" @click="setPage(1)" :class="1 == currentPage ? 'currentPage' : 'pc'">
        1
      </li>

      <!-- 省略号 -->
      <li v-show="pagerMiddle.length && pagerMiddle[0] != 2" class="etc">
        ...
      </li>

      <!-- 按钮：中间页 -->
      <li
        v-for="(v, k) in pagerMiddle"
        :key="k"
        @click="setPage(v)"
        :class="v == currentPage ? 'currentPage' : 'pc'"
      >
        {{ v }}
      </li>

      <!-- 省略号 -->
      <li
        v-show="pagerMiddle.length && pagerMiddle[pagerMiddle.length - 1] != maxPage - 1"
        class="etc"
      >
        ...
      </li>

      <!-- 按钮：最后一页 -->
      <li
        @click="setPage(maxPage)"
        v-show="maxPage != 1"
        :class="maxPage == currentPage ? 'currentPage' : 'pc'"
      >
        {{ maxPage }}
      </li>

      <!-- 按钮：下一页 -->
      <li @click="setPage('next')" v-show="currentPage < maxPage" class="n">
        下一页 &gt;
      </li>
    </ul>
  </div>
</template>

<style scoped>
.pager ul {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-start;
  gap: 6px;
}

.pager li {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 38px;
  height: 38px;
  padding: 0 10px;
  list-style-type: none;
  font-size: 14px;
  text-align: center;
  color: var(--text-muted);
  background: #fff;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-sm);
  transition: color 0.18s var(--ease), border-color 0.18s var(--ease),
    background 0.18s var(--ease);
}

/* 总条数只是一个说明，不该长得像按钮 */
.pager .count {
  min-width: auto;
  padding: 0 8px;
  color: var(--text-faint);
  background: transparent;
  border-color: transparent;
}

.pager .pc,
.pager .n:not(.hide) {
  cursor: pointer;
}

.pager .pc:hover,
.pager .n:not(.hide):hover {
  color: var(--accent);
  background: var(--accent-soft);
  border-color: var(--accent);
}

.pager .n {
  padding: 0 14px;
}

.pager .etc {
  min-width: 20px;
  padding: 0;
  color: var(--text-faint);
  background: transparent;
  border-color: transparent;
}

.pager .currentPage {
  color: #fff;
  font-weight: 600;
  background: var(--accent);
  border-color: var(--accent);
  cursor: default;
}

/* 用透明占位而不是 display:none，避免上一页按钮消失时整排抖动 */
.pager .hide {
  color: transparent;
  background: transparent;
  border-color: transparent;
}
</style>
