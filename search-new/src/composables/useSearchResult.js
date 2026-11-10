import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { searchApi } from '../api/search'
import config from '../config'

// 搜索结果页：URL query 是唯一事实源，翻页和再次搜索都靠路由变化触发重查。
export function useSearchResult() {
  const route = useRoute()
  const router = useRouter()

  const list = ref([])
  const total = ref(0)
  const pageSize = ref(config.pageSize)
  const currentPage = ref(1)
  const keyword = ref([])
  // 类型筛选：audio / doc / video，默认音频
  const type = ref(route.query.type || 'audio')
  // 首次加载中（页面上还什么都没有）
  const pending = ref(true)
  // 翻页 / 再次搜索中（旧结果还在，盖一层转圈）
  const loading = ref(false)
  const failed = ref(false)

  // 每次重查加一，丢掉路由已经变了之后才回来的旧响应
  let seq = 0

  async function load() {
    const mySeq = ++seq
    loading.value = true
    failed.value = false

    const query = route.query
    const params = {}
    if (query.q) params.q = query.q
    if (query.page) params.page = query.page
    params.type = query.type || 'audio'

    try {
      const res = await searchApi.search(params)

      if (mySeq !== seq) return

      if (res && Number(res.code) === 200 && res.data) {
        const data = res.data

        keyword.value = data.keyword || []
        type.value = data.type || 'audio'
        pageSize.value = Number(data.page_size) || config.pageSize
        list.value = data.list || []
        currentPage.value = Number(data.current_page) || 1
        total.value = Number(data.total) || 0
        document.title = `${keyword.value.join(' ')} - ${config.siteName}`

        window.scrollTo(0, 0)
      } else {
        failed.value = true
      }
    } catch (err) {
      if (mySeq !== seq) return
      failed.value = true
    } finally {
      if (mySeq === seq) {
        pending.value = false
        loading.value = false
      }
    }
  }

  function goto(page) {
    const query = { q: keyword.value.join(' '), type: type.value }
    if (page !== 1) query.page = page

    router.push({ path: '/s', query })
  }

  // 换筛选就回到第一页，保留当前关键词
  function changeType(value) {
    if (value === type.value) return

    // 先亮起来，不用等接口回来
    type.value = value

    const query = { q: keyword.value.join(' '), type: value }

    router.push({ path: '/s', query })
  }

  // 翻页、在结果页重新搜索都会改变 fullPath，重新拉一次
  watch(
    () => route.fullPath,
    () => {
      if (route.name === 'Result') load()
    }
  )

  return {
    list,
    total,
    pageSize,
    currentPage,
    keyword,
    type,
    pending,
    loading,
    failed,
    load,
    goto,
    changeType,
  }
}
