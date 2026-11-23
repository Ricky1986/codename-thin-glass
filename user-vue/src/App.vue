<script setup>
import { watch } from 'vue'
import { authed } from './composables/useAuth'
import { useUserProfile } from './composables/useUserProfile'

import LoginGate from './components/LoginGate.vue'
import UserProfile from './components/UserProfile.vue'

const { user, loading, error, load } = useUserProfile()

// 有 token（本地已有，或刚从父窗口要回来）才去拉资料；接口回 401 会把 authed 打回 false
watch(authed, (yes) => {
  if (yes) load()
}, { immediate: true })
</script>

<template>
  <LoginGate v-if="!authed" />
  <UserProfile v-else :user="user" :loading="loading" :error="error" />
</template>
