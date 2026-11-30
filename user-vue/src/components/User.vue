<script setup>
import { computed, watch } from 'vue'

const props = defineProps({
  user: { type: Object, default: null },
  userName: { type: String, default: '' },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

// 展示名按主页那份规矩退回：显示名没设过用 username，都没设过用 #id
const displayName = computed(() => {
  const u = props.user
  if (!u) return ''
  return (u.display_name || '').trim()
    || (u.username || '').trim()
    || (u.id ? `#${u.id}` : '')
})

// 页面上那个「ID」标签：设过用户名的就显示用户名，没设过才退回数字 id
const idText = computed(() => {
  const u = props.user
  if (!u) return ''
  return (u.username || '').trim() || String(u.id ?? '')
})

// 名字右边的性别符号：0 未填 / 1 男 / 2 女，没填就不显示
const sexText = computed(() => ({ 1: '♂️', 2: '♀️' }[Number(props.user?.sex)] || ''))

const sign = computed(() => ((props.user && props.user.sign) || '').trim())

// avatar 存的是 public/avatar/ 下的文件名，空（没传过）就用 0.jpg。
// 走 /api/avatar/ 和接口同一条反代，开发时由 vite 代理到后端。
const avatarSrc = computed(() => `/api/avatar/${(props.user && props.user.avatar) || '0.jpg'}`)

// 「主页」指向这个用户的主页，沿用访问时的写法：
// /ricky -> /ricky/profile，/3 -> /3/profile。打包后在 /user/ 下同理。
const profileHref = computed(() => {
  if (props.userName) {
    return `${import.meta.env.BASE_URL}${props.userName}/profile`
  }
  return props.user && props.user.id
    ? `${import.meta.env.BASE_URL}${props.user.id}/profile`
    : '#'
})

watch(displayName, (name) => {
  if (name) document.title = name
}, { immediate: true })
</script>

<template>
  <div v-if="loading && !user" class="status">加载中…</div>
  <div v-else-if="error" class="status is-error">{{ error }}</div>

  <template v-else>
    <!-- 头像在左，资料在右 -->
    <div class="card">
      <div class="head">
        <div class="avatar">
          <img :src="avatarSrc" :alt="displayName">
        </div>

        <div class="profile">
          <h1 class="name">
            <span>{{ displayName }}</span>
            <span v-if="sexText" class="sex">{{ sexText }}</span>
          </h1>
          <p class="headline">可类云 业务拓展专员</p>
          <p class="id">ID: {{ idText }}</p>
        </div>
      </div>
    </div>

    <!-- 个人简介 -->
    <div class="card">
      <h2>个人简介</h2>
      <p class="bio">{{ sign }}</p>
    </div>

    <!-- 主页 -->
    <div class="actions">
      <a class="btn btn-outline" :href="profileHref">主页</a>
    </div>
  </template>
</template>

<style scoped>
/* 一页三块，各是一张独立的卡：黑底，卡与卡之间露出 --page 那道灰。
   上限 640 是给在桌面浏览器里打开时兜底的，不设的话整页会被拉成一整条 */
.card {
  max-width: 640px;
  margin: 0 auto;
  padding: 16px;
  background: var(--bg);
}

.card + .card {
  margin-top: 12px;
}

.card h2 {
  margin: 0 0 8px;
  font-size: 20px;
  font-weight: 600;
}

/* ---------- 头像在左，资料在右 ---------- */
.head {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.avatar {
  width: 92px;
  height: 92px;
  border-radius: 50%;
  border: 3px solid var(--bg);
  background: linear-gradient(160deg, #b9c2cc, #6b7785);
  color: #fff;
  display: grid;
  place-items: center;
  font-size: 30px;
  font-weight: 600;
  letter-spacing: 1px;
  overflow: hidden;
}

.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

/* ---------- 资料 ---------- */
.profile {
  flex: 1;
  min-width: 0;
}

/* 名字和性别符号用 flex 排，两者垂直居中对齐（符号和文字的基线对不齐） */
.name {
  margin: 0;
  font-size: 23px;
  font-weight: 600;
  line-height: 1.25;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* 名字右边那截性别，比名字小一号、灰一点 */
.sex {
  font-size: 14px;
  font-weight: 400;
  color: var(--ink-2);
}

.headline {
  margin: 6px 0 0;
  font-size: 14px;
  color: var(--ink-2);
}

/* ID 就是一行灰字，不做成小药丸徽章 */
.id {
  margin: 8px 0 0;
  font-size: 13px;
  color: var(--ink-2);
}

/* ---------- 主页按钮 ---------- */
.actions {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px 18px;
  max-width: 640px;
  margin: 0 auto;
}

.btn {
  height: 38px;
  border-radius: 999px;
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  /* 「主页」那个是 a，别带下划线 */
  text-decoration: none;
}

.btn-outline {
  flex: 1;
  border: 1px solid var(--brand);
  background: transparent;
  color: var(--brand-ink);
}

.bio {
  margin: 0;
  font-size: 15px;
  line-height: 1.55;
}

/* 加载中 / 出错时的占位 */
.status {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  padding: 24px;
  color: var(--ink-2);
  font-size: 14px;
  text-align: center;
}

.status.is-error {
  color: #ff8a80;
}
</style>
