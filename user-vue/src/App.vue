<script setup>
import { watch } from 'vue'
import { authed } from './composables/useAuth'
import { useUserProfile } from './composables/useUserProfile'
import { parseRoute } from './utils/route'

import LoginGate from './components/LoginGate.vue'
import User from './components/User.vue'
import HomePage from './components/HomePage.vue'
import AudioRank from './components/AudioRank.vue'
import ProfileEdit from './components/ProfileEdit.vue'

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

// /_me：拿到当前登录用户后跳到 /{id}；打包后在 /user/ 下就是 /user/{id}
watch(user, (u) => {
  if (route.page === 'me' && u && u.id) {
    window.location.replace(`${import.meta.env.BASE_URL}${u.id}`)
  }
}, { immediate: true })
</script>

<template>
  <template v-if="route.page !== 'none'">
    <LoginGate v-if="!authed" />
    <div v-else-if="route.page === 'me'" class="me-status">
      <p v-if="error" class="is-error">{{ error }}</p>
      <p v-else>正在跳转…</p>
    </div>
    <HomePage
      v-else-if="route.page === 'profile'"
      :user="user"
      :user-id="route.userId"
      :user-name="route.userName"
      :error="error"
    />
    <AudioRank
      v-else-if="route.page === 'rank'"
      :user="user"
      :user-id="route.userId"
      :user-name="route.userName"
      :error="error"
    />
    <ProfileEdit
      v-else-if="route.page === 'edit'"
      :user="user"
      :user-id="route.userId"
      :user-name="route.userName"
    />
    <User v-else :user="user" :user-name="route.userName" :loading="loading" :error="error" />
  </template>
</template>

<style scoped>
/* /_me 拿到 id 前的一小段占位 */
.me-status {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  padding: 24px;
  color: var(--ink-2);
  font-size: 14px;
  text-align: center;
}

.me-status .is-error {
  color: #ff8a80;
}
</style>
