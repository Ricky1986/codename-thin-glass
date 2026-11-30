import { ref } from 'vue'
import { profileApi } from '../api/profile'

// 工作经历 / 居住历史 / 教育经历共用一个形状：一个数组，软删的不显示
export function useProfileList(resource, { api = profileApi } = {}) {
  const items = ref([])
  const loading = ref(false)

  async function load(userId = 0) {
    loading.value = true

    try {
      const res = await api[resource](userId || undefined)
      if (!res || Number(res.code) !== 200 || !Array.isArray(res.data)) {
        items.value = []
        return
      }

      // 软删的那些还在库里（is_deleted: true），只是不显示，条数也不数它们
      items.value = res.data.filter((item) => !item.is_deleted)
    } catch (err) {
      // 跟原来的页面一样：取不到就保持空列表，不弹提示
      items.value = []
    } finally {
      loading.value = false
    }
  }

  return { items, loading, load }
}
