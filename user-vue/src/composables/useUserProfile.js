import { ref } from 'vue'
import { userApi } from '../api/user'

// 用户 id 优先取地址栏 ?user_id=，其次取路径末尾的数字段：
// 开发时 /3，打包后 /app/user/3。都不带就是当前登录用户
// （接口那边不传 user_id 时的默认行为）。
function userIdFromUrl() {
  const queryId = Number(new URLSearchParams(window.location.search).get('user_id'))
  if (Number.isInteger(queryId) && queryId > 0) return queryId

  const match = window.location.pathname.match(/\/(\d+)\/?$/)
  return match ? Number(match[1]) : 0
}

export function useUserProfile({ api = userApi } = {}) {
  const user = ref(null)
  const loading = ref(false)
  const error = ref('')

  async function load() {
    loading.value = true
    error.value = ''

    try {
      const res = await api.info(userIdFromUrl() || undefined)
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
