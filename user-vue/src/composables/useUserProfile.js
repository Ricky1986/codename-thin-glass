import { ref } from 'vue'
import { userApi } from '../api/user'

export function useUserProfile({ api = userApi, userId = 0, userName = '' } = {}) {
  const user = ref(null)
  const loading = ref(false)
  const error = ref('')

  async function load() {
    loading.value = true
    error.value = ''

    try {
      const res = await api.info({ userId, userName })
      if (!res || Number(res.code) !== 200 || !res.data) {
        user.value = null
        error.value = (res && res.msg) || '用户资料加载失败'
        return
      }
      user.value = res.data
    } catch (err) {
      user.value = null
      error.value = '网络异常，请稍后重试'
    } finally {
      loading.value = false
    }
  }

  return { user, loading, error, load }
}
