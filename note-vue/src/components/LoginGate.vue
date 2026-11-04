<script setup>
import { loginError, loginPending, requestTokenFromParent } from '../composables/useAuth'
</script>

<template>
  <div class="login-gate">
    <div class="login-card">
      <div class="login-icon">🔒</div>
      <h2 class="login-title">未登录</h2>
      <p class="login-desc">
        笔记需要登录后才能使用。如果页面是从桌面窗口打开的，可以直接取用桌面的登录状态。
      </p>

      <button
        class="btn login-btn"
        type="button"
        :disabled="loginPending"
        @click="requestTokenFromParent"
      >
        {{ loginPending ? '正在获取…' : '从父窗口登录' }}
      </button>

      <p v-if="loginError" class="login-error">{{ loginError }}</p>
    </div>
  </div>
</template>

<style scoped>
/* 未登录时盖住整个应用：没有 token 时列表和编辑区都是空的，
   留着也别扭，登录成功后由 App 移除这一层 */
.login-gate {
  position: fixed;
  inset: 0;
  z-index: 120; /* 高过右键菜单(52)和弹窗(100) */
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(13, 16, 23, .88);
  backdrop-filter: blur(3px);
}

.login-card {
  width: 100%;
  max-width: 360px;
  padding: 28px 26px 24px;
  text-align: center;
  background: var(--panel-2);
  border: 1px solid var(--border-strong);
  border-radius: var(--radius);
  box-shadow: 0 18px 50px rgba(0, 0, 0, .5);
}

.login-icon {
  font-size: 30px;
  line-height: 1;
}

.login-title {
  margin: 12px 0 8px;
  font-size: 17px;
  font-weight: 600;
  color: var(--text);
}

.login-desc {
  margin: 0 0 20px;
  font-size: 13px;
  line-height: 1.7;
  color: var(--muted);
}

.login-btn {
  width: 100%;
}

.login-btn:disabled {
  opacity: .65;
  cursor: wait;
  box-shadow: none;
  filter: none;
}

.login-error {
  margin: 12px 0 0;
  font-size: 12px;
  line-height: 1.6;
  color: var(--danger);
}
</style>
