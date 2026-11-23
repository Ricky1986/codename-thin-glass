<script setup>
import { watch } from 'vue'
import { authed } from './composables/useAuth'
import { useUserProfile } from './composables/useUserProfile'
import { parseRoute } from './utils/route'

import LoginGate from './components/LoginGate.vue'
import UserProfile from './components/UserProfile.vue'
import UserProfilePage from './components/UserProfilePage.vue'

const route = parseRoute()

const { user, loading, error, load } = useUserProfile({
  userId: route.userId,
  userName: route.userName,
})

// 根路径什么都不显示，也就不去拉当前用户；有身份时才发请求。
// 有 token（本地已有，或刚从父窗口要回来）才去拉资料；接口回 401 会把 authed 打回 false
if (route.page !== 'none') {
  watch(authed, (yes) => {
    if (yes) load()
  }, { immediate: true })
}
</script>

<template>
  <template v-if="route.page !== 'none'">
    <LoginGate v-if="!authed" />
    <UserProfilePage
      v-else-if="route.page === 'profile'"
      :user="user"
      :user-id="route.userId"
      :error="error"
    />
    <UserProfile v-else :user="user" :user-name="route.userName" :loading="loading" :error="error" />
  </template>
</template>
