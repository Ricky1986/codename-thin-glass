<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import SearchFilters from './SearchFilters.vue'
import { useToast } from '../composables/useToast'

const props = defineProps({
  keywordBackend: {
    type: String,
    default: '',
  },
  typeBackend: {
    type: String,
    default: 'audio',
  },
  // 结果页的搜索框塞在顶栏里，放不下筛选，只在首页显示
  showFilters: {
    type: Boolean,
    default: true,
  },
  // 首页进来直接聚焦、弹出键盘；结果页不能再弹，否则每次翻页都顶起页面
  autoFocus: {
    type: Boolean,
    default: true,
  },
})

// 首页热门搜索词的链接要跟着当前筛选走，所以把类型变化抛出去
const emit = defineEmits(['update:type'])

const router = useRouter()
const { show: toast } = useToast()

const keyword = ref('')
// 默认按音频搜
const type = ref('audio')
const inputRef = ref(null)

onMounted(() => {
  if (props.autoFocus) inputRef.value?.focus()
})

// 结果页拿到后端归一化后的关键词后，回填到输入框
watch(
  () => props.keywordBackend,
  (value) => {
    keyword.value = value
  }
)

// 筛选状态同样以后端/路由为准
watch(
  () => props.typeBackend,
  (value) => {
    type.value = value || 'audio'
  },
  { immediate: true }
)

// 筛选条被点击：更新本地状态，同时通知外层（首页热门词链接要跟着变）
function changeType(value) {
  type.value = value
  emit('update:type', value)
}

function search() {
  const value = keyword.value

  if (!value) {
    return toast('请键入关键字')
  }

  const query = { q: value, type: type.value }

  // 同一个词、同一个筛选再搜一次：加个时间戳，让请求不被缓存
  if (value === props.keywordBackend && type.value === props.typeBackend) {
    query.t = parseInt((Date.now() + '').slice(4)).toString(36)
  }

  router.push({ path: '/s', query })
}
</script>

<template>
  <div class="search-box">
    <div class="search-line">
      <input
        ref="inputRef"
        v-model="keyword"
        @keyup.enter="search"
        type="search"
        inputmode="search"
        enterkeyhint="search"
        autocomplete="off"
        autocorrect="off"
        spellcheck="false"
        class="input-search"
        placeholder="搜索歌名、歌词或文件"
      />
      <button @click="search" class="btn-search">
        搜索
      </button>
    </div>

    <div v-if="showFilters" class="filters-row">
      <SearchFilters :model-value="type" @update:model-value="changeType" />
    </div>
  </div>
</template>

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

/* 筛选条：首页放在搜索框正下方，居中对齐 */
.filters-row {
  display: flex;
  justify-content: center;
  margin-top: 12px;
}

/* 聚焦时整条胶囊一起亮，而不是只亮输入框 */
.search-line:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 4px var(--accent-ring), var(--shadow-2);
}

/* 搜索文字框：16px 起，避免 iOS 聚焦时自动放大页面 */
.input-search {
  flex: 1;
  min-width: 0;
  height: 44px;
  padding: 0 8px 0 16px;
  font-size: 16px;
  background: transparent;
  border: 0;
  border-radius: var(--radius-pill);
  outline: none;
  -webkit-appearance: none;
  appearance: none;
}

.input-search::placeholder {
  color: var(--text-faint);
}

/* 原生清除按钮在移动端样式不统一，隐藏掉 */
.input-search::-webkit-search-cancel-button {
  -webkit-appearance: none;
  appearance: none;
}

/* 搜索按钮 */
.btn-search {
  flex-shrink: 0;
  height: 44px;
  padding: 0 20px;
  font-size: 15px;
  font-weight: 600;
  color: #fff;
  background: var(--accent);
  border: 0;
  border-radius: var(--radius-pill);
  cursor: pointer;
  transition: background 0.15s var(--ease), transform 0.15s var(--ease);
}

.btn-search:active {
  background: var(--accent-strong);
  transform: scale(0.97);
}
</style>
