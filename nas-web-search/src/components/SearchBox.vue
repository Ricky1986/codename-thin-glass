<template>
  <!-- input -->
  <div class="search-line">
    <input v-model="keyword" @keyup.enter="search" id="input-search" type="text" class="input-search"
      placeholder="搜索歌名或歌词" />
    <button @click="search" class="btn-search">
      搜索
    </button>
  </div>

</template>


<script>
import $ from 'jquery'

export default {
  props: ['keywordBackend'],

  data() {
    return {
      keyword: '',
    }
  },

  mounted() {
    $('#input-search').focus()
  },

  methods: {
    search() {
      // console.log(this.keyword)
      let keyword = this.keyword

      if (!keyword) {
        return this.toast('请键入关键字')
      }

      let query = {}

      if (keyword === this.keywordBackend) {
        query.t = parseInt((new Date().getTime() + '').slice(4)).toString(36)
      }

      query.q = keyword

      this.$router.push({
        path: '/s',
        query,
      })
    },
  },

  watch: {
    keywordBackend() {
      this.keyword = this.keywordBackend
    },
  },
}
</script>

<style scoped>
/* 搜索线：整条就是一个胶囊，输入框无边框，按钮嵌在胶囊右侧 */
.search-line {
  display: flex;
  flex-direction: row;
  align-items: center;
  width: 100%;
  padding: 4px;
  background: #fff;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-pill);
  box-shadow: var(--shadow-1);
  transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
}

.search-line:hover {
  box-shadow: var(--shadow-2);
}

/* 聚焦时整条胶囊一起亮，而不是只亮输入框 */
.search-line:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 4px var(--accent-ring), var(--shadow-2);
}

/* 搜索文字框 */
.input-search {
  flex: 1;
  min-width: 0;
  height: 40px;
  padding: 0 8px 0 18px;
  font-size: 16px;
  background: transparent;
  border: 0;
  outline: none;
}

.input-search::placeholder {
  color: var(--text-faint);
}

/* 搜索按钮 */
.btn-search {
  flex-shrink: 0;
  height: 40px;
  padding: 0 24px;
  font-size: 15px;
  font-weight: 600;
  color: #fff;
  background: var(--accent);
  border: 0;
  border-radius: var(--radius-pill);
  cursor: pointer;
  transition: background 0.18s var(--ease), transform 0.18s var(--ease);
}

.btn-search:hover {
  background: var(--accent-strong);
}

.btn-search:active {
  transform: scale(0.97);
}

@media (max-width: 480px) {
  .btn-search {
    padding: 0 18px;
  }

  .input-search {
    padding-left: 14px;
    font-size: 15px;
  }
}
</style>