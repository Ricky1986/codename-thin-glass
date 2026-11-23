<script setup>
import { loginError, loginPending, requestTokenFromParent } from '../composables/useAuth'
</script>

<template>
  <div class="login-gate">
    <div class="login-card">
      <div class="login-icon">🔒</div>
      <h2 class="login-title">未登录</h2>
      <p class="login-desc">
        查看用户资料需要登录。如果页面是从桌面窗口打开的，可以直接取用桌面的登录状态。
      </p>

      <button
        class="login-btn"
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
/* 未登录时盖住整个应用：没有 token 拿不到资料，登录成功后由 App 移除这一层 */
.login-gate {
  position: fixed;
  inset: 0;
  z-index: 120;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(18, 18, 20, .88);
  backdrop-filter: blur(3px);
}

.login-card {
  width: 100%;
  max-width: 360px;
  padding: 28px 26px 24px;
  text-align: center;
  background: var(--bg);
  border: 1px solid var(--line-2);
  border-radius: 16px;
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
  color: var(--ink);
}

.login-desc {
  margin: 0 0 20px;
  font-size: 13px;
  line-height: 1.7;
  color: var(--ink-2);
}

.login-btn {
  width: 100%;
  height: 38px;
  border: 1px solid var(--brand);
  border-radius: 999px;
  background: var(--brand);
  color: #fff;
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
}

.login-btn:disabled {
  opacity: .65;
  cursor: wait;
}

.login-error {
  margin: 12px 0 0;
  font-size: 12px;
  line-height: 1.6;
  color: #ff8a80;
}
</style>
