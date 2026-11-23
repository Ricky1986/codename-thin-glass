import { ref } from 'vue'
import { profileApi } from '../api/profile'

export function useProfileJobs({ api = profileApi, userId = 0 } = {}) {
  const jobs = ref([])
  const loading = ref(false)

  async function load() {
    loading.value = true

    try {
      const res = await api.jobs(userId || undefined)
      if (!res || Number(res.code) !== 200 || !Array.isArray(res.data)) {
        jobs.value = []
        return
      }

      // 软删的那些还在库里（is_deleted: true），只是不显示，条数也不数它们
      jobs.value = res.data.filter((job) => !job.is_deleted)
    } catch (err) {
      // 跟原来的页面一样：取不到就保持空列表，不弹提示
      jobs.value = []
    } finally {
      loading.value = false
    }
  }

  return { jobs, loading, load }
}
