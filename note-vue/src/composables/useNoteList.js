import { computed, ref } from 'vue'

// 左列列表：搜索、置顶分组、滚动分页。
// 只负责数据；滚动容器相关的 DOM 逻辑在 NoteList.vue 里。
export function useNoteList({ api, pageSize = 20 }) {
  const items = ref([])
  // page 是已经装到列表里的最后一页
  const page = ref(1)
  const total = ref(0)
  // 正在请求；挡着滚动事件连续触发时重复请求
  const loading = ref(false)
  // 列表每次整体重置就加一，列表组件据此把滚动条拉回顶部
  const listVersion = ref(0)
  // 跟列表页一起传给后端，翻页时也得带着，不然第二页会变回全部笔记
  const keyword = ref('')

  // 每次整体重置就加一，用来丢掉重置前发出去、重置后才回来的请求
  let seq = 0
  let searchTimer = null

  // 搜索时不分置顶组：结果全走 normalItems，排序仍由后端给（置顶的排前面）
  const pinnedItems = computed(() => {
    if (keyword.value.trim()) return []
    return items.value.filter((item) => Number(item.is_pinned) === 1)
  })

  const normalItems = computed(() => {
    if (keyword.value.trim()) return items.value
    return items.value.filter((item) => Number(item.is_pinned) !== 1)
  })

  // 重新从第一页装列表：保存、置顶、取消置顶之后，当前这条会排到最前面
  async function reload() {
    const mySeq = ++seq
    loading.value = true

    try {
      const res = await api.list({
        page: 1,
        pageSize,
        keyword: keyword.value.trim(),
      })

      // 请求期间列表又被重置了一次，这份结果作废
      if (mySeq !== seq) return

      // 接口报错时保留原列表，别把已经显示出来的内容清空
      if (res.code !== 200 || !res.data) return

      const data = res.data
      items.value = data.list || []
      total.value = Number(data.total || 0)
      page.value = 1
      listVersion.value++
    } catch (err) {
      // 列表拉取失败保持原样，不打断编辑
    } finally {
      if (mySeq === seq) loading.value = false
    }
  }

  // 滚到底部时追加下一页
  async function loadMore() {
    if (loading.value || items.value.length >= total.value) return

    const mySeq = seq
    const next = page.value + 1
    loading.value = true

    try {
      const res = await api.list({
        page: next,
        pageSize,
        keyword: keyword.value.trim(),
      })

      // 请求期间列表被整体重置过，这一页已经不属于现在的列表了
      if (mySeq !== seq) return

      if (res.code !== 200 || !res.data) return

      const data = res.data
      items.value = items.value.concat(data.list || [])
      total.value = Number(data.total || 0)
      page.value = next
    } catch (err) {
      // 失败就停在当前页，下次滚动还会再试
    } finally {
      if (mySeq === seq) loading.value = false
    }
  }

  // 搜索框输入：停顿一下再查，别每敲一个字发一次请求
  function onSearchInput() {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(reload, 300)
  }

  // 点 × 退出搜索：清空关键词，列表立刻恢复成全部笔记（不等防抖）
  function clearSearch() {
    clearTimeout(searchTimer)
    keyword.value = ''
    reload()
  }

  // 就地改列表里某条的星标，不用重新拉列表
  function setItemStar(noteId, starred) {
    const item = items.value.find((i) => Number(i.note_id) === Number(noteId))
    if (item) item.is_starred = starred
  }

  // 就地换列表里某条的内容预览，不用重新拉列表
  function setItemContent(noteId, content) {
    const item = items.value.find((i) => Number(i.note_id) === Number(noteId))
    if (item) item.content = content
  }

  // 就地换列表里某条的 wikilog_id：保存后 base_id 得跟着走，别停在旧版本上
  function setItemWikilogId(noteId, wikilogId) {
    const item = items.value.find((i) => Number(i.note_id) === Number(noteId))
    if (item) item.wikilog_id = Number(wikilogId)
  }

  return {
    items,
    page,
    total,
    loading,
    listVersion,
    keyword,
    pinnedItems,
    normalItems,
    reload,
    loadMore,
    onSearchInput,
    clearSearch,
    setItemStar,
    setItemContent,
    setItemWikilogId,
  }
}
