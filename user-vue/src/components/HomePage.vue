<script setup>
import { computed, ref, watch } from 'vue'
import { useProfileList } from '../composables/useProfileList'
import { ageTextOf } from '../utils/date'
import { durationText, spanText } from '../utils/job'

const props = defineProps({
  user: { type: Object, default: null },
  userId: { type: Number, default: 0 },
  userName: { type: String, default: '' },
  error: { type: String, default: '' },
})

const { items: jobs, load: loadJobs } = useProfileList('jobs')
const { items: residence, load: loadResidence } = useProfileList('residence')
const { items: education, load: loadEducation } = useProfileList('education')

// 路径上可能只有用户名，工作经历得等 /users/info 回来拿到 id 再读
const profileUserId = computed(() => (props.user && props.user.id) || props.userId || 0)

watch(profileUserId, (id) => {
  if (id) {
    loadJobs(id)
    loadResidence(id)
    loadEducation(id)
  }
}, { immediate: true })

const displayName = computed(() => ((props.user && props.user.display_name) || '').trim())

// 空（没传过）就用 0.jpg
const avatarSrc = computed(() => `/api/avatar/${(props.user && props.user.avatar) || '0.jpg'}`)

// 返回这个用户的资料卡（User.vue），沿用访问时的写法：
// /ricky/profile -> /ricky，/3/profile -> /3。打包后在 /user/ 下同理。
const backHref = computed(() => {
  if (props.userName) {
    return `${import.meta.env.BASE_URL}${props.userName}`
  }
  return props.user && props.user.id
    ? `${import.meta.env.BASE_URL}${props.user.id}`
    : '#'
})

// 性别：1 男 / 2 女，0（没填）不给这截
const sexText = computed(() => {
  const sex = Number(props.user && props.user.sex)
  return sex === 1 ? '♂️男' : sex === 2 ? '♀️女' : ''
})

// 年龄由生日算出来，还得「公开年龄」开着（age_is_public=1）才露
const ageText = computed(() => {
  if (!props.user || Number(props.user.age_is_public) !== 1) return ''
  return ageTextOf(String(props.user.birthday || ''))
})

// 两截拼一条，「·」只在两截都有的时候出来
const sexAgeText = computed(
  () => sexText.value + (sexText.value && ageText.value ? '·' : '') + ageText.value
)

const jobItems = computed(() => jobs.value.map((job) => ({
  title: job.title,
  company: job.company,
  initial: (job.company || '').slice(0, 1),
  span: spanText(job),
  duration: durationText(job),
  desc: (job.desc || []).join('、'),
})))

// 居住历史：「西三旗街道·北京」；只写得出城市的，就只显示城市
const residenceItems = computed(() => residence.value.map((item) => {
  // 还住着：勾了「至今」就算；没勾但搬离年份空着的也算
  // （手写数据时只留了 end_year: null，没补 still_living_here 这个字段）
  const still = !!item.still_living_here || !item.end_year
  // 住到哪年：还住着的就算到今年
  const endYear = still ? new Date().getFullYear() : Number(item.end_year)
  // 住了多久只按年份相减，两头不加一：2004 - 1986 = 18 年
  const years = endYear - Number(item.start_year)

  const start = item.start_year ? `${item.start_year} 年 ` : ''
  const end = still ? '至今' : (item.end_year ? `- ${item.end_year} 年` : '')

  return {
    place: [item.district, item.city].filter(Boolean).join('·'),
    span: start + end + (years > 0 ? ` · ${years} 年` : ''),
  }
}))

// 教育经历：第一行「软件工程 本科」，只填了学历（高中）时就是「高中」；
// 年份只填了一头就只显示一头
const educationItems = computed(() => education.value.map((item) => {
  const years = []
  if (item.start_year) years.push(`${item.start_year} 年`)
  if (item.end_year) years.push(`${item.end_year} 年`)

  return {
    school: item.school,
    major: [item.major, item.degree].filter(Boolean).join(' '),
    years: years.join(' - '),
  }
}))

const bioExpanded = ref(false)

// 上面的两个 tab：动态（个人简介）/ 资料（工作、居住、教育）
const activeTab = ref('posts')

watch(displayName, (name) => {
  if (name) document.title = name
}, { immediate: true })
</script>

<template>
  <div v-if="error" class="status is-error">{{ error }}</div>

  <template v-else>
    <div class="wrap">

      <!-- 头图：公司 logo。真实素材应该换成一张 img，这里用字拼了个近似的 -->
      <div class="banner">
        <!-- 左上角返回资料卡 -->
        <a class="back" :href="backHref" aria-label="返回">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 5 8 12l7 7" />
          </svg>
        </a>
        <div class="logo">
          <span class="logo-mark"><span class="k">K</span><span class="b">B</span></span>
          <span class="logo-bar"></span>
          <span class="logo-text"><span>KINGBO</span><span>PHARMATECH</span></span>
        </div>
      </div>

      <!-- 头像压着头图，右边一个铃铛 -->
      <div class="avatar-row">
        <div class="avatar">
          <img :src="avatarSrc" alt="">
        </div>
        <button class="bell" type="button" aria-label="通知">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path
              d="M12 2a6 6 0 0 0-6 6v3.6L4.3 15a1 1 0 0 0 .9 1.5h13.6a1 1 0 0 0 .9-1.5L18 11.6V8a6 6 0 0 0-6-6Zm0 20a3 3 0 0 0 2.8-2H9.2A3 3 0 0 0 12 22Z" />
          </svg>
        </button>
      </div>

      <!-- 资料 -->
      <div class="profile">
        <h1 class="name">{{ displayName }}</h1>
        <p class="headline">可类云 业务拓展专员</p>
        <div class="tags">
          <!-- 性别（vb_user.sex）跟年龄（vb_user.birthday 算出来的）合成这一条；
               两截都没填就整条收起来 -->
          <span v-if="sexAgeText" class="tag">{{ sexAgeText }}</span>
          <span class="tag">北京城市学院</span>
          <span class="tag">获赞: 222</span>
        </div>
        <p class="conn">500+ 好友</p>
      </div>

      <!-- 更多 -->
      <div class="actions">
        <button class="btn btn-more" type="button" aria-label="更多">···</button>
      </div>

      <!-- 动态 / 资料 切换 -->
      <div class="section-tabs" role="tablist">
        <button class="section-tab" :class="{ active: activeTab === 'posts' }" type="button" role="tab"
          :aria-selected="activeTab === 'posts'" @click="activeTab = 'posts'">动态</button>
        <button class="section-tab" :class="{ active: activeTab === 'info' }" type="button" role="tab"
          :aria-selected="activeTab === 'info'" @click="activeTab = 'info'">资料</button>
      </div>

      <!-- 动态：个人简介 -->
      <div v-show="activeTab === 'posts'">
        <div class="card">
          <h2>个人简介</h2>
          <p class="bio" :class="{ expanded: bioExpanded }">
            Kingbo shareholder, "API + Industry Solutions," a one-stop solution provider for the pharmaceutical
            industry, specializing in API + Pharmaceutical Equipment + Engineering Services + Medical Devices +
            Technology Transfer<span class="ellipsis">...</span><span class="more-text">, serving clients across
            China, Europe and Southeast Asia. We help partners move from lab-scale process to commercial
            production, covering route development, equipment supply, plant engineering and regulatory
            documentation.</span><button class="toggle" type="button" @click="bioExpanded = !bioExpanded">{{ bioExpanded ? '收起' : '更多' }}</button>
          </p>

          <!-- 热门技能 -->
          <a class="skill-card" href="#">
            <svg class="skill-card-icon" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
              <path d="M7 3h10l4 5-9 13L3 8l4-5Z" />
              <path d="M3 8h18M9.5 3 8 8l4 13M14.5 3 16 8l-4 13" />
            </svg>
            <span class="skill-card-body">
              <span class="skill-card-title">热门技能</span>
              <span class="skill-card-sub">企业管理 · 项目管理 · 心理咨询 · 国际市场营销</span>
            </span>
            <svg class="skill-card-arrow" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
          </a>
        </div>
      </div>

      <!-- 资料：工作经历 / 居住历史 / 教育经历 -->
      <div v-show="activeTab === 'info'">
        <!-- 工作经历：内容跟 homepage.html 的「主要工作经历」是同一份 -->
        <div class="card">
          <h2>主要工作经历 ({{ jobItems.length }})</h2>
          <div>
            <article v-for="(job, index) in jobItems" :key="index" class="job">
              <div class="job-logo job-logo-blank" aria-hidden="true">{{ job.initial }}</div>
              <div class="job-body">
                <h3 class="job-title">{{ job.title }}</h3>
                <p class="job-org">{{ job.company }}</p>
                <p class="job-meta">
                  {{ job.span }}<template v-if="job.duration"> · {{ job.duration }}</template>
                </p>
                <p class="job-loc">中国 北京市</p>
                <p class="job-desc">{{ job.desc }}</p>
              </div>
            </article>
          </div>
        </div>

        <!-- 居住历史：内容跟 homepage.html 的「居住历史」是同一份 -->
        <div class="card">
          <h2>居住历史</h2>
          <div>
            <article v-for="(item, index) in residenceItems" :key="index" class="entry">
              <p class="entry-title">{{ item.place }}</p>
              <p class="entry-sub">{{ item.span }}</p>
            </article>
          </div>
        </div>

        <!-- 教育经历：内容跟 homepage.html 的「教育经历」是同一份 -->
        <div class="card">
          <h2>教育经历</h2>
          <div>
            <article v-for="(item, index) in educationItems" :key="index" class="entry">
              <p class="entry-title">{{ item.school }}</p>
              <p v-if="item.major" class="entry-sub">{{ item.major }}</p>
              <p v-if="item.years" class="entry-sub">{{ item.years }}</p>
            </article>
          </div>
        </div>
      </div>

    </div>

    <!-- 底部 tabbar -->
    <nav class="tabbar">
      <button class="tab active" type="button">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <circle cx="12" cy="7.5" r="4" />
          <path d="M4 20c0-3.9 3.6-6.5 8-6.5s8 2.6 8 6.5H4Z" />
        </svg>
        我的主页
      </button>
      <button class="tab" type="button">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M3 17.25V21h3.75L17.8 9.94l-3.75-3.75L3 17.25Z" />
          <path d="M20.7 7.04a1 1 0 0 0 0-1.41l-2.33-2.33a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.82-1.84Z" />
        </svg>
        修改个人信息
      </button>
    </nav>
  </template>
</template>

<style scoped>
/* 手机上就是一整屏宽。上限 640 是给在桌面浏览器里打开时兜底的 */
.wrap {
  max-width: 640px;
  margin: 0 auto;
  background: var(--bg);
  min-height: 100vh;
  /* 底部有固定 tabbar，给正文让出它的高度。
     不写回 body：base.css 的 body padding 简写排在组件样式后面，会把 padding-bottom 盖掉 */
  padding-bottom: calc(58px + env(safe-area-inset-bottom));
}

/* ---------- 头图：logo 是横着的，右边超出就裁掉 ---------- */
.banner {
  position: relative;
  height: 96px;
  overflow: hidden;
  background: var(--bg);
  border-bottom: 1px solid var(--line);
}

/* ---------- 左上角返回 ---------- */
.back {
  position: absolute;
  top: 10px;
  left: 12px;
  z-index: 1;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1px solid var(--line);
  border-radius: 50%;
  background: var(--bg);
  color: var(--ink);
  text-decoration: none;
}

.back:active {
  background: var(--line);
}

.logo {
  position: absolute;
  left: 56px;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  align-items: center;
  gap: 10px;
  /* logo 比屏幕宽，右边那句 PHARMATECH 会被切一半，跟原图一样 */
  white-space: nowrap;
}

/* KB 两个字母压在一起，K 亮蓝、B 深蓝 */
.logo-mark {
  position: relative;
  flex: none;
  font-weight: 800;
  font-size: 62px;
  line-height: 1;
  letter-spacing: -14px;
  font-family: Georgia, "Times New Roman", serif;
}

.logo-mark .k {
  color: var(--blue);
}

.logo-mark .b {
  color: var(--navy);
}

.logo-bar {
  flex: none;
  width: 6px;
  height: 60px;
  background: var(--navy);
}

.logo-text {
  display: flex;
  flex-direction: column;
  color: var(--navy);
  font-weight: 800;
  font-size: 30px;
  line-height: 1.05;
  letter-spacing: 1px;
}

/* ---------- 头像 + 铃铛 ---------- */
.avatar-row {
  position: relative;
  padding: 0 16px;
  /* 头像往上压进头图 40px */
  margin-top: -40px;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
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

.bell {
  border: 0;
  background: none;
  padding: 6px;
  margin-bottom: 6px;
  color: var(--ink);
}

/* ---------- 资料 ---------- */
.profile {
  padding: 10px 16px 0;
}

.name {
  margin: 0;
  font-size: 23px;
  font-weight: 600;
  line-height: 1.25;
}

.headline {
  margin: 6px 0 0;
  font-size: 16px;
}

/* 挪的 homepage.html 那套 .tags，只把配色换成本页的浅色 */
.tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.tag {
  padding: 1px 9px;
  border: 1px solid var(--line-2);
  border-radius: 999px;
  background: var(--page);
  color: var(--ink-2);
  font-size: 12px;
  line-height: 18px;
}

.conn {
  margin: 8px 0 0;
  font-size: 14px;
  font-weight: 600;
  color: var(--ink-2);
}

/* ---------- 更多按钮 ---------- */
.actions {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px 18px;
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
}

.btn-more {
  flex: none;
  width: 38px;
  padding: 0;
  border: 1px solid var(--ink-2);
  background: transparent;
  color: var(--ink);
  letter-spacing: 1px;
}

/* ---------- 动态 / 资料 切换 ---------- */
.section-tabs {
  display: flex;
  padding: 0 16px;
  border-bottom: 1px solid var(--line);
}

.section-tab {
  flex: 1;
  margin-bottom: -1px;
  padding: 10px 0;
  border: 0;
  border-bottom: 2px solid transparent;
  background: none;
  color: var(--ink-2);
  font: inherit;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
}

.section-tab.active {
  color: var(--ink);
  border-bottom-color: var(--blue);
}

/* ---------- 分区块 ---------- */
.card {
  border-top: 8px solid var(--page);
  padding: 16px;
}

.card h2 {
  margin: 0 0 8px;
  font-size: 20px;
  font-weight: 600;
}

.bio {
  margin: 0;
  font-size: 15px;
  line-height: 1.55;
}

/* 「更多」展开前把后面的行裁掉 */
.bio .more-text {
  display: none;
}

.bio.expanded .more-text {
  display: inline;
}

.bio:not(.expanded) .ellipsis {
  display: inline;
}

.bio.expanded .ellipsis {
  display: none;
}

.toggle {
  border: 0;
  background: none;
  padding: 0;
  font: inherit;
  color: var(--ink-2);
  cursor: pointer;
}

/* ---------- 工作经历 ---------- */
/* 这整段是从 jobs-card.html 搬的。那边公司 logo 叫 .logo，跟本页头图那个重名，
   这里统一改成 .job-logo*，其余类名和值都没动 */
/* 头像是 48 的方图，右边一栏文字从 72 起（16 + 48 + 8），
   所以整页正文的右边距也是 16，分隔线跟它一样宽 */
.job {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 12px 0 20px;
}

.job + .job {
  border-top: 1px solid var(--divider);
}

.job-body {
  flex: 1;
  min-width: 0;
}

.job-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  line-height: 20px;
}

.job-org,
.job-meta,
.job-loc {
  margin: 0;
  font-size: 14px;
  line-height: 18px;
}

/* 公司名是黑的，日期和城市是灰的，这一段连着排，中间不留空 */
.job-meta,
.job-loc {
  color: var(--ink-2);
}

.job-desc {
  margin: 6px 0 0;
  font-size: 14px;
  line-height: 19px;
}

/* ---------- 公司 logo ---------- */
.job-logo {
  position: relative;
  flex: none;
  width: 48px;
  height: 48px;
  border-radius: 4px;
  overflow: hidden;
}

/* /profile/jobs 里没有 logo 这一项，不论哪家公司都拿这个通用方块顶上，
   里面放公司名的第一个字。真实素材应该换成一张 <img> */
.job-logo-blank {
  display: grid;
  place-items: center;
  background: var(--page);
  color: var(--ink-3);
  font-size: 20px;
  font-weight: 600;
}

/* ---------- 居住历史 / 教育经历 ---------- */
/* 跟 homepage.html 的 .entry 一样：一条一条往下排，最后一条不留底空 */
.entry {
  margin-bottom: 20px;
}

.entry:last-child {
  margin-bottom: 0;
}

.entry-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  line-height: 20px;
}

.entry-sub {
  margin: 0;
  font-size: 14px;
  line-height: 18px;
  color: var(--ink-2);
}

/* ---------- 热门技能那张卡 ---------- */
.skill-card {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 14px;
  padding: 14px 16px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--bg);
  text-decoration: none;
  color: inherit;
}

.skill-card-icon {
  flex: none;
  color: var(--ink-2);
}

.skill-card-body {
  flex: 1;
  min-width: 0;
}

.skill-card-title {
  font-size: 16px;
  font-weight: 600;
}

.skill-card-sub {
  font-size: 14px;
  color: var(--ink-2);
}

.skill-card-arrow {
  flex: none;
  color: var(--ink);
}

/* ---------- 底部 tabbar ---------- */
.tabbar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 30;
  display: flex;
  background: var(--bg);
  border-top: 1px solid var(--line);
  padding-bottom: env(safe-area-inset-bottom);
  /* 跟 .wrap 一样居中，宽屏下别把两个图标摊到整屏 */
  max-width: 640px;
  margin: 0 auto;
}

.tab {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 7px 0 6px;
  border: 0;
  background: none;
  color: var(--ink-3);
  font-size: 12px;
  font-family: inherit;
  cursor: pointer;
}

.tab.active {
  color: var(--ink);
}

/* 加载出错时的占位 */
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
