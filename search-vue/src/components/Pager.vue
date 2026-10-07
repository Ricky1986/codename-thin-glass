<template>
  <!-- 分页器组件 -->

  <div id="pager">
    <ul onselectstart="return false">
      <!-- 总条数 -->
      <li v-show="showTotal" class="count">共{{ total }}条记录</li>

      <!-- 按钮: 上一页 -->
      <li @click="set_page('prev')" class="n" :class="{ hide: currentPage == 1 }">
        &lt; 上一页
      </li>

      <!-- 按钮:第1页 -->
      <li v-if="max_page > 1" @click="set_page(1)" :class="1 == currentPage ? 'currentPage' : 'pc'">
        1
      </li>

      <!-- 省略号 -->
      <!-- mark -->
      <li v-show="pager_middle.length && pager_middle[0] != 2" class="etc">
        ...
      </li>

      <!-- 按钮: 中间页 -->
      <li @click="set_page(v)" v-for="(v, k) in pager_middle" :class="v == currentPage ? 'currentPage' : 'pc'" :key="k">
        {{ v }}
      </li>

      <!-- 省略号 -->
      <li v-show="
          pager_middle.length &&
            pager_middle[pager_middle.length - 1] != max_page - 1
        " class="etc">
        ...
      </li>

      <!-- 按钮: 最后1页 -->
      <li @click="set_page(max_page)" v-show="max_page != 1" :class="max_page == currentPage ? 'currentPage' : 'pc'">
        {{ max_page }}
      </li>

      <!-- 按钮: 下一页 -->
      <li @click="set_page('next')" v-show="currentPage < max_page" class="n">
        下一页 &gt;
      </li>
    </ul>
  </div>
</template>

<script>
export default {
  props: {
    //总条数
    total: Number,
    //每页条数
    pageSize: Number,
    //当前页
    currentPage: Number,
    //数字按钮最多个数, 通常不可小于4
    btnNum: Number,
    //是否显示总条数
    showTotal: Boolean,
    //回调
    callback: String,
  },
  computed: {
    max_page: function () {
      return parseInt((this.total - 1) / this.pageSize + 1)
    },

    /**中间有哪些数字 */
    pager_middle: function () {
      //初始化数组
      var arr = []

      //中间按钮个数
      var btn_mid = this.btnNum - 2

      console.log('start')

      console.log(btn_mid)

      var half, left

      //得到一些参数
      if (btn_mid % 2) {
        half = Math.floor(btn_mid / 2)
        left = half
      } else {
        half = btn_mid / 2
        left = half - 1
      }

      let currentPage = parseInt(this.currentPage)

      //初步生成数组
      for (i = currentPage - left; i < currentPage + half + 1; i++)
        if (i > 1 && i < this.max_page) arr.push(i)

      //补齐
      if (arr.length < btn_mid) {
        //补齐右边
        if (arr[0] === 2) {
          //记录数组长度
          var length = arr.length
          for (i = 2 + length; i < 2 + btn_mid; i++) if (i < this.max_page) arr.push(i)
        }

        //补齐左边
        else {
          //记录第1个小孩
          let firstChild = arr[0]
          //记录需要补充几个
          var need = btn_mid - arr.length + 1
          for (var i = firstChild - 1; i > firstChild - need; i--) if (i > 1) arr.unshift(i)
        }
      }

      return arr
    },
  },

  methods: {
    set_page: function (param) {
      //先赋值当前页
      var page = parseInt(this.currentPage)

      //计算要变成多少
      switch (param) {
        case 'prev':
          page--
          break
        case 'next':
          page++
          break
        default:
          page = parseInt(param)
      }

      this.$parent[this.callback](page)
    },
  },
}
</script>

<style scoped>
#pager ul {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-start;
  gap: 6px;
}

#pager li {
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
#pager .count {
  min-width: auto;
  padding: 0 8px;
  color: var(--text-faint);
  background: transparent;
  border-color: transparent;
}

#pager .pc,
#pager .n:not(.hide) {
  cursor: pointer;
}

#pager .pc:hover,
#pager .n:not(.hide):hover {
  color: var(--accent);
  background: var(--accent-soft);
  border-color: var(--accent);
}

#pager .n {
  padding: 0 14px;
}

#pager .etc {
  min-width: 20px;
  padding: 0;
  color: var(--text-faint);
  background: transparent;
  border-color: transparent;
}

#pager .currentPage {
  color: #fff;
  font-weight: 600;
  background: var(--accent);
  border-color: var(--accent);
  cursor: default;
}

/* 用透明占位而不是 display:none，避免上一页按钮消失时整排抖动 */
#pager .hide {
  color: transparent;
  background: transparent;
  border-color: transparent;
}
</style>
