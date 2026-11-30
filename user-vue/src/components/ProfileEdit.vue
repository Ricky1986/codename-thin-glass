<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { profileApi } from '../api/profile'

const props = defineProps({
  user: { type: Object, default: null },
  userId: { type: Number, default: 0 },
  userName: { type: String, default: '' },
})

// 返回这个用户的主页，身份写法沿用地址栏那一种
const backHref = computed(() => {
  if (props.userName) {
    return `${import.meta.env.BASE_URL}${props.userName}/profile`
  }
  const id = (props.user && props.user.id) || props.userId
  return id ? `${import.meta.env.BASE_URL}${id}/profile` : '#'
})

// ===== 标签页 =====
const tabs = [
  { key: 'basic', label: '基本资料' },
  { key: 'liked', label: '喜欢' },
  { key: 'jobs', label: '工作经历' },
  { key: 'edu', label: '教育经历' },
  { key: 'res', label: '居住历史' },
  { key: 'account', label: '账号' },
]

const activeTab = ref('basic')

function onTabKeydown(e) {
  const step = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0
  if (!step) return

  const i = tabs.findIndex((tab) => tab.key === activeTab.value)
  if (i < 0) return

  e.preventDefault()
  const next = tabs[(i + step + tabs.length) % tabs.length]
  activeTab.value = next.key

  nextTick(() => {
    const el = e.currentTarget.querySelector(`[data-tab="${next.key}"]`)
    if (el) el.focus()
  })
}

// ===== 轻提示 =====
const toastText = ref('')
let toastTimer = 0

function toast(msg) {
  toastText.value = msg
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toastText.value = ''
  }, 2000)
}

/**
 * 统一的接口调用：解析 { code, msg, data }，失败时 toast。
 * 成功返回 data（可能是 {} 或空数组），失败返回 null。
 */
async function run(request, failText) {
  try {
    const res = await request
    if (!res || Number(res.code) !== 200) {
      toast((res && res.msg) || failText)
      return null
    }
    return res.data
  } catch (err) {
    toast(failText)
    return null
  }
}

// ===== 确认框 =====
const confirm = reactive({
  open: false,
  title: '',
  text: '',
  okText: '',
  danger: false,
  run: null,
})

const confirmCancelEl = ref(null)
const confirmOkClass = computed(() => (confirm.danger ? 'btn btn-del' : 'btn btn-primary'))

/**
 * o: { title, text, okText, danger, onOk }
 */
function openConfirm(o) {
  confirm.title = o.title
  confirm.text = o.text
  confirm.okText = o.okText
  confirm.danger = !!o.danger
  confirm.run = o.onOk
  confirm.open = true

  // 焦点给「取消」：手一快敲了回车，是撤销不是确认
  nextTick(() => {
    if (confirmCancelEl.value) confirmCancelEl.value.focus()
  })
}

function closeConfirm() {
  confirm.open = false
  confirm.run = null
}

function runConfirm() {
  const fn = confirm.run
  closeConfirm()
  if (fn) fn()
}

// ===== 基本资料 =====
const basic = reactive({
  display_name: '',
  sign: '',
  sex: '0',
  birthday: '',
  age_is_public: false,
  avatar: '',
})

const basicSaving = ref(false)
const avatarFile = ref(null)
const avatarInput = ref(null)
const avatarPreviewUrl = ref('')
const avatarVersion = ref(0)

const avatarSrc = computed(() => {
  if (avatarPreviewUrl.value) return avatarPreviewUrl.value
  const name = basic.avatar || '0.jpg'
  const t = avatarVersion.value ? `?t=${avatarVersion.value}` : ''
  return `/api/avatar/${name}${t}`
})

// 生日空着就没有年龄可公开：勾选框置灰，而且必须是「未勾选」。
// 置灰还留着一个勾，用户点不动也去不掉，那块状态就是假的
watch(() => basic.birthday, (value) => {
  if (!value) basic.age_is_public = false
})

function onAvatarChange(e) {
  const file = e.target.files && e.target.files[0]
  if (!file) return

  if (avatarPreviewUrl.value) URL.revokeObjectURL(avatarPreviewUrl.value)
  avatarPreviewUrl.value = URL.createObjectURL(file)
  avatarFile.value = file
}

async function loadBasic() {
  const data = await run(profileApi.basic(), '基本资料加载失败')
  if (!data) return

  basic.display_name = data.display_name || ''
  basic.sign = data.sign || ''
  basic.sex = String(data.sex ?? 0)
  basic.birthday = data.birthday || ''
  basic.age_is_public = !!data.age_is_public
  basic.avatar = data.avatar || ''
}

function saveBasic() {
  if (basicSaving.value) return

  // 名字必填，后端也挡一道，这儿先拦下来省一次往返
  if (!basic.display_name.trim()) return toast('名字不能为空')

  openConfirm({
    title: '保存',
    text: '保存基本资料的修改？',
    okText: '确认保存',
    onOk: doSaveBasic,
  })
}

async function doSaveBasic() {
  const fd = new FormData()
  fd.append('display_name', basic.display_name.trim())
  fd.append('sign', basic.sign.trim())
  fd.append('sex', basic.sex)
  fd.append('birthday', basic.birthday)
  // 后端认 0 / 1 两个值
  fd.append('age_is_public', basic.age_is_public ? '1' : '0')

  // 没选新文件就不带这个键，后端那边就不动 avatar 那一列
  if (avatarFile.value) fd.append('avatar', avatarFile.value)

  basicSaving.value = true
  const data = await run(profileApi.saveBasic(fd), '保存失败')
  basicSaving.value = false

  if (!data) return

  // 存完把选中的清掉，预览换成服务端那张。文件名多半没变，加个时间戳免得显示缓存里那张旧的
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
    avatarPreviewUrl.value = ''
  }
  avatarFile.value = null
  if (avatarInput.value) avatarInput.value.value = ''

  basic.display_name = data.display_name || ''
  basic.avatar = data.avatar || ''
  avatarVersion.value = Date.now()
  toast('已保存')
}

// ===== 公开范围 =====
const scopes = reactive({
  liked: 'instance',
  audio: 'instance',
  jobs: 'instance',
  education: 'instance',
  residence: 'instance',
})

async function loadScopes() {
  const data = await run(profileApi.scopes(), '读取公开范围失败')
  if (!data || !data.scopes) return
  Object.assign(scopes, data.scopes)
}

async function saveScopes() {
  const data = await run(profileApi.saveScopes({ ...scopes }), '保存公开范围失败')
  if (!data) return
  if (data.scopes) Object.assign(scopes, data.scopes)
  toast('已保存')
}

function scopeHintStyle(value) {
  return { visibility: value === 'instance' ? 'visible' : 'hidden' }
}

// ===== 年月工具 =====
const monthOptions = Array.from({ length: 12 }, (_, i) => i + 1)

/**
 * 年份框 -> { year }。空着是 { year: null }，填了必须 4 位数字。
 */
function readYear(value, label) {
  const v = String(value || '').trim()
  if (!v) return { year: null }
  if (!/^\d{4}$/.test(v)) return { err: `${label}年份要写 4 位数字` }
  return { year: Number(v) }
}

/**
 * 年份框 + 月份下拉 -> { year, month }。年份是主开关：年份空着就当这段时间没填。
 * now 是结束那边的「至今」勾选框，开始那边不传。
 */
function readYm(value, month, label, now) {
  if (now) return { year: null, month: null }

  const y = String(value || '').trim()
  if (!y) return { year: null, month: null }
  if (!/^\d{4}$/.test(y)) return { err: `${label}时间：年份要写 4 位数字` }

  return { year: Number(y), month: Number(month) }
}

// 年份框只收数字
function onYearInput(e, key, form) {
  const value = e.target.value.replace(/\D/g, '').slice(0, 4)
  form[key] = value
  if (e.target.value !== value) e.target.value = value
}

function ymText(year, month) {
  return year ? `${year} 年 ${month} 月` : ''
}

function durationText(job) {
  if (!job.start_year) return ''

  let to
  if (job.still_this_job) {
    const now = new Date()
    to = { year: now.getFullYear(), month: now.getMonth() + 1 }
  } else if (job.end_year) {
    to = { year: job.end_year, month: job.end_month }
  } else {
    return ''
  }

  const n = (to.year - job.start_year) * 12 + (to.month - job.start_month) + 1
  if (n < 1) return ''

  const parts = []
  const y = Math.floor(n / 12)
  const m = n % 12
  if (y) parts.push(`${y}年`)
  if (m) parts.push(`${m}个月`)
  return parts.join('')
}

// ===== 工作经历 =====
const jobs = ref([])
const jobsError = ref('')
const jobsSaving = ref(false)
const jobsDialog = ref(false)
const jobsEditing = ref(-1)
const jobTitleInput = ref(null)

const jobForm = reactive({
  title: '',
  company: '',
  start_year: '',
  start_month: 1,
  end_year: '',
  end_month: 1,
  still_this_job: false,
  desc: '',
})

const hasJobs = computed(() => jobs.value.some((job) => !job.is_deleted))

async function loadJobs() {
  jobsError.value = ''
  try {
    const res = await profileApi.jobs()
    if (!res || Number(res.code) !== 200 || !Array.isArray(res.data)) {
      jobs.value = []
      jobsError.value = '工作经历加载失败，刷新重试。'
      return
    }
    // 软删的那些还在数组里（保存时整份传回去），只是不画出来
    jobs.value = res.data
  } catch (err) {
    jobs.value = []
    jobsError.value = '工作经历加载失败，刷新重试。'
  }
}

function openJob(index) {
  jobsEditing.value = index
  const job = index >= 0 ? jobs.value[index] : { title: '', company: '', desc: [] }

  jobForm.title = job.title || ''
  jobForm.company = job.company || ''
  jobForm.start_year = job.start_year ? String(job.start_year) : ''
  jobForm.start_month = job.start_month || 1
  jobForm.end_year = job.end_year ? String(job.end_year) : ''
  jobForm.end_month = job.end_month || 1
  jobForm.still_this_job = !!job.still_this_job
  jobForm.desc = (job.desc || []).join('\n')

  jobsDialog.value = true
  nextTick(() => {
    if (jobTitleInput.value) jobTitleInput.value.focus()
  })
}

function closeJob() {
  // 正在提交就先别关，不然响应回来时找不到该刷新的界面
  if (jobsSaving.value) return
  jobsDialog.value = false
  jobsEditing.value = -1
}

function submitJob() {
  if (jobsSaving.value) return

  // 校验不过就别弹框了，直接提示哪栏填错
  const title = jobForm.title.trim()
  if (!title) return toast('最后一个职位 不能为空')

  const start = readYm(jobForm.start_year, jobForm.start_month, '开始')
  if (start.err) return toast(start.err)

  const end = readYm(jobForm.end_year, jobForm.end_month, '结束', jobForm.still_this_job)
  if (end.err) return toast(end.err)

  const item = {
    title,
    company: jobForm.company.trim(),
    start_year: start.year,
    start_month: start.month,
    end_year: end.year,
    end_month: end.month,
    still_this_job: !!jobForm.still_this_job,
    desc: jobForm.desc.split('\n').map((s) => s.trim()).filter((s) => s !== ''),
  }

  const editing = jobsEditing.value >= 0
  const next = jobs.value.slice()

  if (editing) {
    // 整条换掉，软删标记得自己带上
    item.is_deleted = !!jobs.value[jobsEditing.value].is_deleted
    next[jobsEditing.value] = item
  } else {
    next.push(item)
  }

  openConfirm({
    title: editing ? '保存' : '新增',
    text: editing ? '保存对工作经历的修改？' : '新增一段工作经历？',
    okText: editing ? '确认保存' : '确认新增',
    onOk: () => persistJobs(next, editing ? '已保存' : '已新增'),
  })
}

async function persistJobs(next, okText) {
  jobsSaving.value = true
  const data = await run(profileApi.saveJobs(next), '保存失败')
  jobsSaving.value = false

  if (!data) return

  jobs.value = next
  jobsDialog.value = false
  jobsEditing.value = -1
  toast(`${okText}，共 ${data.count} 段`)
}

function askDeleteJob(index) {
  const job = jobs.value[index]
  if (!job) return

  openConfirm({
    title: '删除',
    text: `删除「${job.title}」这段经历？`,
    okText: '确认删除',
    danger: true,
    onOk: () => removeJob(index),
  })
}

function removeJob(index) {
  if (jobsSaving.value || index < 0) return

  // 软删：另造一个对象来打标记，不动 state 那份，请求失败时界面还是原来那份
  const next = jobs.value.slice()
  next[index] = { ...next[index], is_deleted: true }
  persistJobs(next, '已删除')
}

// ===== 教育经历 =====
const education = ref([])
const educationError = ref('')
const educationSaving = ref(false)
const educationDialog = ref(false)
const educationEditing = ref(-1)
const eduSchoolInput = ref(null)

const educationForm = reactive({
  school: '',
  major: '',
  degree: '',
  start_year: '',
  end_year: '',
})

const degrees = ['小学', '初中', '高中', '中专/职高/技校', '高职/高专', '本科', '硕士', '博士']
// 小学、初中、高中没有专业这一说
const NO_MAJOR_DEGREES = ['小学', '初中', '高中']
const hideEduMajor = computed(() => NO_MAJOR_DEGREES.includes(educationForm.degree))

const hasEducation = computed(() => education.value.some((item) => !item.is_deleted))

async function loadEducation() {
  educationError.value = ''
  try {
    const res = await profileApi.education()
    if (!res || Number(res.code) !== 200 || !Array.isArray(res.data)) {
      education.value = []
      educationError.value = '教育经历加载失败，刷新重试。'
      return
    }
    education.value = res.data
  } catch (err) {
    education.value = []
    educationError.value = '教育经历加载失败，刷新重试。'
  }
}

function openEducation(index) {
  educationEditing.value = index
  const item = index >= 0 ? education.value[index] : { school: '', major: '', degree: '', start_year: null, end_year: null }

  educationForm.school = item.school || ''
  educationForm.major = item.major || ''
  educationForm.degree = item.degree || ''
  educationForm.start_year = item.start_year ? String(item.start_year) : ''
  educationForm.end_year = item.end_year ? String(item.end_year) : ''

  educationDialog.value = true
  nextTick(() => {
    if (eduSchoolInput.value) eduSchoolInput.value.focus()
  })
}

function closeEducation() {
  if (educationSaving.value) return
  educationDialog.value = false
  educationEditing.value = -1
}

function submitEducation() {
  if (educationSaving.value) return

  const school = educationForm.school.trim()
  if (!school) return toast('学校不能为空')

  const start = readYear(educationForm.start_year, '入学')
  if (start.err) return toast(start.err)

  const end = readYear(educationForm.end_year, '毕业')
  if (end.err) return toast(end.err)

  const item = {
    school,
    major: educationForm.major.trim(),
    degree: educationForm.degree.trim(),
    start_year: start.year,
    end_year: end.year,
  }

  const editing = educationEditing.value >= 0
  const next = education.value.slice()

  if (editing) {
    item.is_deleted = !!education.value[educationEditing.value].is_deleted
    next[educationEditing.value] = item
  } else {
    next.push(item)
  }

  openConfirm({
    title: editing ? '保存' : '新增',
    text: editing ? '保存对教育经历的修改？' : '新增一条教育经历？',
    okText: editing ? '确认保存' : '确认新增',
    onOk: () => persistEducation(next, editing ? '已保存' : '已新增'),
  })
}

async function persistEducation(next, okText) {
  educationSaving.value = true
  const data = await run(profileApi.saveEducation(next), '保存失败')
  educationSaving.value = false

  if (!data) return

  education.value = next
  educationDialog.value = false
  educationEditing.value = -1
  toast(`${okText}，共 ${data.count} 条`)
}

function askDeleteEducation(index) {
  const item = education.value[index]
  if (!item) return

  openConfirm({
    title: '删除',
    text: `删除「${item.school}」这条教育经历？`,
    okText: '确认删除',
    danger: true,
    onOk: () => removeEducation(index),
  })
}

function removeEducation(index) {
  if (educationSaving.value || index < 0) return
  const next = education.value.slice()
  next[index] = { ...next[index], is_deleted: true }
  persistEducation(next, '已删除')
}

function eduSub(item) {
  return [item.major, item.degree].filter(Boolean).join(' ')
}

function eduYears(item) {
  const parts = []
  if (item.start_year) parts.push(`${item.start_year}年`)
  if (item.end_year) parts.push(`${item.end_year}年`)
  return parts.join(' - ')
}

// ===== 居住历史 =====
const residence = ref([])
const residenceError = ref('')
const residenceSaving = ref(false)
const residenceDialog = ref(false)
const residenceEditing = ref(-1)
const resDistrictInput = ref(null)

const residenceForm = reactive({
  district: '',
  city: '',
  start_year: '',
  end_year: '',
  still_living_here: false,
})

const hasResidence = computed(() => residence.value.some((item) => !item.is_deleted))

async function loadResidence() {
  residenceError.value = ''
  try {
    const res = await profileApi.residence()
    if (!res || Number(res.code) !== 200 || !Array.isArray(res.data)) {
      residence.value = []
      residenceError.value = '居住历史加载失败，刷新重试。'
      return
    }
    residence.value = res.data
  } catch (err) {
    residence.value = []
    residenceError.value = '居住历史加载失败，刷新重试。'
  }
}

function openResidence(index) {
  residenceEditing.value = index
  const item = index >= 0 ? residence.value[index] : { district: '', city: '', start_year: null, end_year: null, still_living_here: false }

  residenceForm.district = item.district || ''
  residenceForm.city = item.city || ''
  residenceForm.start_year = item.start_year ? String(item.start_year) : ''
  residenceForm.end_year = item.end_year ? String(item.end_year) : ''
  residenceForm.still_living_here = !!item.still_living_here

  residenceDialog.value = true
  nextTick(() => {
    if (resDistrictInput.value) resDistrictInput.value.focus()
  })
}

function closeResidence() {
  if (residenceSaving.value) return
  residenceDialog.value = false
  residenceEditing.value = -1
}

function submitResidence() {
  if (residenceSaving.value) return

  // 城市必填，乡/镇/街道可以空着
  const city = residenceForm.city.trim()
  if (!city) return toast('城市不能为空')

  // 入住年份必填：这一行整段就是「从哪年住到哪年」
  const start = readYear(residenceForm.start_year, '入住')
  if (start.err) return toast(start.err)
  if (!start.year) return toast('入住年份不能为空')

  const now = !!residenceForm.still_living_here
  const end = now ? { year: null } : readYear(residenceForm.end_year, '搬离')
  if (end.err) return toast(end.err)

  const item = {
    district: residenceForm.district.trim(),
    city,
    start_year: start.year,
    end_year: end.year,
    still_living_here: now,
  }

  const editing = residenceEditing.value >= 0
  const next = residence.value.slice()

  if (editing) {
    item.is_deleted = !!residence.value[residenceEditing.value].is_deleted
    next[residenceEditing.value] = item
  } else {
    next.push(item)
  }

  openConfirm({
    title: editing ? '保存' : '新增',
    text: editing ? '保存对居住历史的修改？' : '新增一条居住历史？',
    okText: editing ? '确认保存' : '确认新增',
    onOk: () => persistResidence(next, editing ? '已保存' : '已新增'),
  })
}

async function persistResidence(next, okText) {
  residenceSaving.value = true
  const data = await run(profileApi.saveResidence(next), '保存失败')
  residenceSaving.value = false

  if (!data) return

  residence.value = next
  residenceDialog.value = false
  residenceEditing.value = -1
  toast(`${okText}，共 ${data.count} 条`)
}

function askDeleteResidence(index) {
  const item = residence.value[index]
  if (!item) return

  const place = [item.district, item.city].filter(Boolean).join('·')

  openConfirm({
    title: '删除',
    text: `删除「${place}」这条居住历史？`,
    okText: '确认删除',
    danger: true,
    onOk: () => removeResidence(index),
  })
}

function removeResidence(index) {
  if (residenceSaving.value || index < 0) return
  const next = residence.value.slice()
  next[index] = { ...next[index], is_deleted: true }
  persistResidence(next, '已删除')
}

// 还住着：勾了「至今」就算；没勾但搬离年份空着的也算
function resLivingHere(item) {
  return !!item.still_living_here || !item.end_year
}

function resEndYear(item) {
  return resLivingHere(item) ? new Date().getFullYear() : Number(item.end_year)
}

function resPlace(item) {
  return [item.district, item.city].filter(Boolean).join('·')
}

function resSpan(item) {
  // 住了多久只按年份相减，两头不加一：1986 - 2004 = 18年
  const n = resEndYear(item) - Number(item.start_year)

  return `${item.start_year}年 ` +
    (resLivingHere(item) ? '至今' : `- ${item.end_year}年`) +
    (n > 0 ? ` · ${n}年` : '')
}

// ===== 账号 =====
const account = reactive({
  id: '',
  username: '',
  mobile: '',
  email: '',
  username_cooldown_days: 0,
  username_unlock_at: '',
})

const cooldownDays = computed(() => Number(account.username_cooldown_days) || 0)

async function loadAccount() {
  const data = await run(profileApi.account(), '账号信息加载失败')
  if (!data) return

  account.id = data.id ?? ''
  account.username = data.username || ''
  account.mobile = data.mobile || ''
  account.email = data.email || ''
  account.username_cooldown_days = Number(data.username_cooldown_days) || 0
  account.username_unlock_at = data.username_unlock_at || ''
}

// ----- 改名弹窗 -----
const userNameDialog = ref(false)
const userNameInput = ref('')
const userNameInputEl = ref(null)
const userNameSaving = ref(false)
const userNameLocked = computed(() => !!account.username_unlock_at)
const userNameSaveDisabled = computed(() => userNameSaving.value || userNameLocked.value)

function openUserName() {
  // 改名多半是在原名上修修补补，连内容一起选中，想整个换掉就是一键
  userNameInput.value = account.username
  userNameSaving.value = false
  userNameDialog.value = true

  nextTick(() => {
    if (!userNameInputEl.value || userNameLocked.value) return
    userNameInputEl.value.focus()
    userNameInputEl.value.select()
  })
}

function closeUserName() {
  if (userNameSaving.value) return
  userNameDialog.value = false
}

async function saveUserName() {
  if (userNameSaveDisabled.value) return

  userNameSaving.value = true
  const data = await run(profileApi.saveAccount(userNameInput.value.trim()), '保存失败')
  userNameSaving.value = false

  if (!data) return

  account.username = data.username || ''
  // 刚改完名这一下就进了冷静期，提示跟着换成解锁那天
  account.username_cooldown_days = Number(data.username_cooldown_days) || 0
  account.username_unlock_at = data.username_unlock_at || ''
  userNameDialog.value = false
  toast('已保存')
}

// ----- 绑定 / 修改安全邮箱 -----
const emailDialog = ref(false)
const emailWasBound = ref(false)
const emailInput = ref('')
const emailCode = ref('')
const emailInputEl = ref(null)
const emailCodeEl = ref(null)
const emailSaving = ref(false)
const emailSending = ref(false)
const emailCountdown = ref(0)
let emailTimer = 0

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

const emailTitle = computed(() => (emailWasBound.value ? '修改安全邮箱' : '绑定安全邮箱'))
const emailSaveText = computed(() => {
  if (emailSaving.value) return emailWasBound.value ? '保存中…' : '绑定中…'
  return emailWasBound.value ? '保存' : '绑定'
})
const emailSendText = computed(() => {
  if (emailCountdown.value > 0) return `${emailCountdown.value}s 后重发`
  return emailSending.value ? '发送中…' : '发送验证码'
})
const emailSendDisabled = computed(() => emailSending.value || emailCountdown.value > 0)

function stopEmailCountdown() {
  clearInterval(emailTimer)
  emailTimer = 0
  emailCountdown.value = 0
}

// 发成功后锁住按钮倒数，免得连点、也跟后端的冷却时间对上
function startEmailCountdown(seconds) {
  stopEmailCountdown()
  emailCountdown.value = Math.max(1, parseInt(seconds, 10) || 60)

  emailTimer = setInterval(() => {
    emailCountdown.value--
    if (emailCountdown.value <= 0) stopEmailCountdown()
  }, 1000)
}

function openEmail() {
  emailWasBound.value = !!account.email
  // 改绑也要走一遍验证码，所以不把旧地址填进去
  emailInput.value = ''
  emailCode.value = ''
  stopEmailCountdown()
  emailSending.value = false
  emailSaving.value = false
  emailDialog.value = true

  nextTick(() => {
    if (emailInputEl.value) emailInputEl.value.focus()
  })
}

function closeEmail() {
  if (emailSaving.value) return
  emailDialog.value = false
  stopEmailCountdown()
}

function onEmailCodeInput(e) {
  const value = e.target.value.replace(/\D/g, '').slice(0, 6)
  emailCode.value = value
  if (e.target.value !== value) e.target.value = value
}

async function sendEmailCode() {
  if (emailSendDisabled.value) return

  const email = emailInput.value.trim()
  if (!EMAIL_RE.test(email)) return toast('邮箱格式不对')

  emailSending.value = true
  try {
    const res = await profileApi.sendEmailCode(email)
    if (!res || Number(res.code) !== 200) {
      toast((res && res.msg) || '验证码发送失败')
      return
    }
    startEmailCountdown(res.data && res.data.cooldown)
    toast('验证码已发送')
  } catch (err) {
    toast('验证码发送失败')
  } finally {
    emailSending.value = false
  }
}

async function saveEmail() {
  if (emailSaving.value) return

  const email = emailInput.value.trim()
  if (!EMAIL_RE.test(email)) return toast('邮箱格式不对')

  const code = emailCode.value.trim()
  if (!/^\d{6}$/.test(code)) return toast('验证码要写 6 位数字')

  emailSaving.value = true
  const data = await run(profileApi.bindEmail(email, code), '绑定失败')
  emailSaving.value = false

  if (!data) return

  account.email = data.email || ''
  emailDialog.value = false
  stopEmailCountdown()
  toast(emailWasBound.value ? '已修改安全邮箱' : '已绑定安全邮箱')
}

// ===== 原始数据 =====
const rawDialog = ref(false)
const rawJson = ref('')
const rawSaving = ref(false)

async function openRaw() {
  const data = await run(profileApi.info(), '读取原始数据失败')
  if (data === null) return
  rawJson.value = JSON.stringify(data, null, 2)
  rawDialog.value = true
}

async function saveSnapshot() {
  if (rawSaving.value) return
  rawSaving.value = true
  const data = await run(profileApi.saveSnapshot(), '保存快照失败')
  rawSaving.value = false
  if (data) toast('已保存快照')
}

// ===== Esc =====
// 确认框和原始数据框吃 Esc；编辑弹窗不吃（只能按「取消」或「保存」走）
function onKeydown(e) {
  if (e.key !== 'Escape') return

  if (confirm.open) return closeConfirm()
  if (rawDialog.value) rawDialog.value = false
}

onMounted(() => {
  document.title = '修改个人信息'
  document.addEventListener('keydown', onKeydown)

  // 进来先把库里那几份填上，互不等待
  loadBasic()
  loadScopes()
  loadJobs()
  loadEducation()
  loadResidence()
  loadAccount()
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  clearTimeout(toastTimer)
  stopEmailCountdown()

  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
    avatarPreviewUrl.value = ''
  }
})
</script>

<template>
  <div class="wrap">
    <header class="topbar">
      <a class="back" :href="backHref" aria-label="退出修改">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M15 5 8 12l7 7" />
        </svg>
      </a>
      <h1 class="title">修改个人信息</h1>
    </header>

    <div class="content">
      <div class="tabs">
        <div class="tabs-nav" role="tablist" aria-label="资料编辑器" @keydown="onTabKeydown">
          <button v-for="tab in tabs" :key="tab.key" class="tab" type="button" role="tab"
            :data-tab="tab.key" :aria-selected="activeTab === tab.key"
            :tabindex="activeTab === tab.key ? 0 : -1" @click="activeTab = tab.key">
            {{ tab.label }}
          </button>
        </div>

        <div class="tabs-body">
          <!-- ===== 基本资料 ===== -->
          <section v-show="activeTab === 'basic'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-hd">基本资料</div>
              <div class="card-bd">
                <div class="fields fields-1col">
                  <!-- 头像这一栏没有标题：就一张能点的头像，下面跟一句说明 -->
                  <label class="avatar-pick">
                    <img class="avatar-preview" :src="avatarSrc" alt="">
                    <span class="avatar-tip">点击修改头像</span>
                    <input ref="avatarInput" type="file" accept="image/*" @change="onAvatarChange">
                  </label>

                  <label class="field"><span>名字</span>
                    <input v-model="basic.display_name" type="text" placeholder="张里琦">
                  </label>

                  <label class="field"><span>签名</span>
                    <input v-model="basic.sign" type="text" placeholder="做汉堡，送餐，做咖啡，写代码，装软件">
                  </label>

                  <!-- 性别和生日同一行 -->
                  <div class="field-row">
                    <label class="field"><span>性别</span>
                      <select v-model="basic.sex">
                        <option value="0">未填</option>
                        <option value="1">男</option>
                        <option value="2">女</option>
                      </select>
                    </label>

                    <div class="field"><span>生日</span>
                      <div class="birthday-row">
                        <input v-model="basic.birthday" type="date">
                        <!-- 生日空着就没有年龄可公开，所以默认禁用 -->
                        <label class="now">
                          <input v-model="basic.age_is_public" type="checkbox" :disabled="!basic.birthday">公开年龄
                        </label>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-ft">
                <button class="btn btn-primary" type="button" :disabled="basicSaving" @click="saveBasic">
                  {{ basicSaving ? '保存中…' : '保存' }}
                </button>
              </div>
            </div>
          </section>

          <!-- ===== 喜欢 ===== -->
          <section v-show="activeTab === 'liked'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-hd">喜欢</div>
              <div class="card-bd">
                <div class="setting">
                  <span>「喜欢」的内容的公开范围</span>
                  <select v-model="scopes.liked" @change="saveScopes">
                    <option value="instance">本实例:可类云</option>
                    <option value="private">不公开</option>
                  </select>
                </div>
                <p class="hint" :style="scopeHintStyle(scopes.liked)">将在您的主页显示您"喜欢"过的音频和视频</p>

                <div class="setting">
                  <span>「听过的音频」的公开范围</span>
                  <select v-model="scopes.audio" @change="saveScopes">
                    <option value="instance">本实例:可类云</option>
                    <option value="private">不公开</option>
                  </select>
                </div>
                <p class="hint" :style="scopeHintStyle(scopes.audio)">将在您的主页显示"近7日常听"和"历史最爱听"</p>
              </div>
            </div>
          </section>

          <!-- ===== 工作经历 ===== -->
          <section v-show="activeTab === 'jobs'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-bd">
                <div class="setting">
                  <span>「主要工作经历」的公开范围</span>
                  <select v-model="scopes.jobs" @change="saveScopes">
                    <option value="instance">本实例:可类云</option>
                    <option value="private">不公开</option>
                  </select>
                </div>
                <p class="hint" :style="scopeHintStyle(scopes.jobs)">将在您的主页显示您的主要工作经历</p>

                <div class="setting">
                  <span>选择一个在职的经历, 放在您主页的顶部卡片</span>
                  <select>
                    <option>不放</option>
                    <option>可类云 业务拓展专员</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="panel">
              <div class="card-hd">主要工作经历
                <button class="btn" type="button" @click="openJob(-1)">+ 新增一段</button>
              </div>
              <div class="card-bd">
                <div v-if="jobsError" class="empty">{{ jobsError }}</div>
                <div v-else-if="!hasJobs" class="empty">还没有工作经历，点下面「新增一段」。</div>

                <template v-for="(job, index) in jobs" :key="index">
                  <div v-if="!job.is_deleted" class="entry">
                    <div class="entry-btns">
                      <button type="button" title="编辑这段经历" @click="openJob(index)">编辑</button>
                      <button class="entry-del" type="button" title="删除这段经历" @click="askDeleteJob(index)">删除</button>
                    </div>
                    <div class="title">{{ job.title }}</div>
                    <div class="sub">{{ job.company }}</div>
                    <div class="sub">
                      {{ ymText(job.start_year, job.start_month) }} -
                      {{ job.still_this_job ? '至今' : ymText(job.end_year, job.end_month) }}
                      <template v-if="durationText(job)"> · {{ durationText(job) }}</template>
                    </div>
                    <div v-if="job.desc && job.desc.length" class="desc">
                      <div v-for="(line, i) in job.desc" :key="i">- {{ line }}</div>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </section>

          <!-- ===== 教育经历 ===== -->
          <section v-show="activeTab === 'edu'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-bd">
                <div class="setting">
                  <span>「教育经历」的公开范围</span>
                  <select v-model="scopes.education" @change="saveScopes">
                    <option value="instance">本实例:可类云</option>
                    <option value="private">不公开</option>
                  </select>
                </div>
                <p class="hint" :style="scopeHintStyle(scopes.education)">将在您的主页显示您的教育经历</p>

                <div class="setting">
                  <span>选择一个学校, 放在您主页的顶部卡片</span>
                  <select>
                    <option>不放</option>
                    <option>北京城市学院</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="panel">
              <div class="card-hd">教育经历
                <button class="btn" type="button" @click="openEducation(-1)">+ 新增一条</button>
              </div>
              <div class="card-bd">
                <div v-if="educationError" class="empty">{{ educationError }}</div>
                <div v-else-if="!hasEducation" class="empty">还没有教育经历，点下面「新增一条」。</div>

                <template v-for="(item, index) in education" :key="index">
                  <div v-if="!item.is_deleted" class="entry">
                    <div class="entry-btns">
                      <button type="button" title="编辑这条教育经历" @click="openEducation(index)">编辑</button>
                      <button class="entry-del" type="button" title="删除这条教育经历" @click="askDeleteEducation(index)">删除</button>
                    </div>
                    <div class="school">{{ item.school }}</div>
                    <div class="sub">{{ eduSub(item) }}</div>
                    <div class="sub">{{ eduYears(item) }}</div>
                  </div>
                </template>
              </div>
            </div>
          </section>

          <!-- ===== 居住历史 ===== -->
          <section v-show="activeTab === 'res'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-bd">
                <div class="setting">
                  <span>「居住历史」的公开范围</span>
                  <select v-model="scopes.residence" @change="saveScopes">
                    <option value="instance">本实例:可类云</option>
                    <option value="private">不公开</option>
                  </select>
                </div>
                <p class="hint" :style="scopeHintStyle(scopes.residence)">将在您的主页显示您的居住历史</p>
              </div>
            </div>

            <div class="panel">
              <div class="card-hd">居住历史
                <button class="btn" type="button" @click="openResidence(-1)">+ 新增一条</button>
              </div>
              <div class="card-bd">
                <div v-if="residenceError" class="empty">{{ residenceError }}</div>
                <div v-else-if="!hasResidence" class="empty">还没有居住历史，点下面「新增一条」。</div>

                <template v-for="(item, index) in residence" :key="index">
                  <div v-if="!item.is_deleted" class="entry">
                    <div class="entry-btns">
                      <button type="button" title="编辑这条居住历史" @click="openResidence(index)">编辑</button>
                      <button class="entry-del" type="button" title="删除这条居住历史" @click="askDeleteResidence(index)">删除</button>
                    </div>
                    <div class="school">{{ resPlace(item) }}</div>
                    <div class="sub">{{ resSpan(item) }}</div>
                  </div>
                </template>
              </div>
            </div>
          </section>

          <!-- ===== 账号 ===== -->
          <section v-show="activeTab === 'account'" class="tab-panel" role="tabpanel">
            <div class="panel">
              <div class="card-bd">
                <div class="setting setting-left">
                  <span>ID</span>
                  <span>{{ account.id }}</span>
                </div>
                <div class="setting setting-left">
                  <span>用户名</span>
                  <span>{{ account.username }}</span>
                  <button type="button" class="btn account-btn" @click="openUserName">修改</button>
                </div>
                <div class="setting setting-left">
                  <span>手机号</span>
                  <span>{{ account.mobile }}</span>
                </div>
                <div class="setting setting-left">
                  <span>安全邮箱</span>
                  <span class="email-text" :class="{ empty: !account.email }">{{ account.email || '未绑定' }}</span>
                  <button type="button" class="btn account-btn" @click="openEmail">
                    {{ account.email ? '修改' : '绑定' }}
                  </button>
                </div>
              </div>
            </div>
          </section>
        </div>
      </div>
    </div>

    <!-- ===== 工作经历弹窗 ===== -->
    <div v-if="jobsDialog" class="mask">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="dlg-hd">{{ jobsEditing >= 0 ? '编辑' : '新增' }}工作经历</div>
        <div class="dlg-bd">
          <div class="fields">
            <label class="field"><span>最后一个职位</span>
              <input ref="jobTitleInput" v-model="jobForm.title" type="text">
            </label>
            <label class="field"><span>公司/品牌</span>
              <input v-model="jobForm.company" type="text">
            </label>

            <div class="field"><span>入职时间</span>
              <div class="ym">
                <input :value="jobForm.start_year" type="text" inputmode="numeric" maxlength="4" placeholder="2025"
                  @input="onYearInput($event, 'start_year', jobForm)">
                <span class="unit">年</span>
                <select v-model="jobForm.start_month">
                  <option v-for="m in monthOptions" :key="m" :value="m">{{ m }}月</option>
                </select>
              </div>
            </div>

            <div class="field">
              <span>
                <span :hidden="jobForm.still_this_job">离职时间</span>
                <label class="now now-end">
                  <input v-model="jobForm.still_this_job" type="checkbox">工作到至今
                </label>
              </span>
              <div class="ym">
                <input :value="jobForm.end_year" type="text" inputmode="numeric" maxlength="4" placeholder="2025"
                  :hidden="jobForm.still_this_job" @input="onYearInput($event, 'end_year', jobForm)">
                <span class="unit" :hidden="jobForm.still_this_job">年</span>
                <select v-model="jobForm.end_month" :hidden="jobForm.still_this_job">
                  <option v-for="m in monthOptions" :key="m" :value="m">{{ m }}月</option>
                </select>
              </div>
            </div>
          </div>

          <label class="field"><span>工作内容（一行一条）</span>
            <textarea v-model="jobForm.desc"></textarea>
          </label>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="jobsSaving" @click="closeJob">取消</button>
          <button type="button" class="btn btn-primary" :disabled="jobsSaving" @click="submitJob">
            {{ jobsSaving ? '保存中…' : '保存' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== 教育经历弹窗 ===== -->
    <div v-if="educationDialog" class="mask">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="dlg-hd">{{ educationEditing >= 0 ? '编辑' : '新增' }}教育经历</div>
        <div class="dlg-bd">
          <label class="field"><span>学校</span>
            <input ref="eduSchoolInput" v-model="educationForm.school" type="text">
          </label>

          <div class="fields">
            <label class="field"><span>入学年份</span>
              <input :value="educationForm.start_year" type="text" inputmode="numeric" maxlength="4" placeholder="2004"
                @input="onYearInput($event, 'start_year', educationForm)">
            </label>
            <label class="field"><span>毕业年份</span>
              <input :value="educationForm.end_year" type="text" inputmode="numeric" maxlength="4" placeholder="2009"
                @input="onYearInput($event, 'end_year', educationForm)">
            </label>

            <!-- 没有「未填」那一项：值对不上选项时下拉一项都不选中 -->
            <label class="field" :class="{ 'field-full': hideEduMajor }"><span>学历</span>
              <select v-model="educationForm.degree">
                <option v-for="degree in degrees" :key="degree" :value="degree">{{ degree }}</option>
              </select>
            </label>

            <!-- 小学 / 初中 / 高中时这一栏收起来 -->
            <label v-show="!hideEduMajor" class="field"><span>专业</span>
              <input v-model="educationForm.major" type="text" placeholder="软件工程">
            </label>
          </div>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="educationSaving" @click="closeEducation">取消</button>
          <button type="button" class="btn btn-primary" :disabled="educationSaving" @click="submitEducation">
            {{ educationSaving ? '保存中…' : '保存' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== 居住历史弹窗 ===== -->
    <div v-if="residenceDialog" class="mask">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="dlg-hd">{{ residenceEditing >= 0 ? '编辑' : '新增' }}居住历史</div>
        <div class="dlg-bd">
          <div class="fields">
            <label class="field"><span>乡/镇/街道</span>
              <input ref="resDistrictInput" v-model="residenceForm.district" type="text" placeholder="西三旗街道">
            </label>
            <label class="field"><span>城市</span>
              <input v-model="residenceForm.city" type="text" placeholder="北京">
            </label>
            <label class="field"><span>入住年份</span>
              <input :value="residenceForm.start_year" type="text" inputmode="numeric" maxlength="4" placeholder="2004"
                @input="onYearInput($event, 'start_year', residenceForm)">
            </label>

            <label class="field">
              <span>
                <span :hidden="residenceForm.still_living_here">搬离年份</span>
                <label class="now now-end">
                  <input v-model="residenceForm.still_living_here" type="checkbox">至今仍在
                </label>
              </span>
              <input :value="residenceForm.end_year" :hidden="residenceForm.still_living_here"
                type="text" inputmode="numeric" maxlength="4" placeholder="2004"
                @input="onYearInput($event, 'end_year', residenceForm)">
            </label>
          </div>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="residenceSaving" @click="closeResidence">取消</button>
          <button type="button" class="btn btn-primary" :disabled="residenceSaving" @click="submitResidence">
            {{ residenceSaving ? '保存中…' : '保存' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== 改名弹窗 ===== -->
    <div v-if="userNameDialog" class="mask" @click.self="closeUserName">
      <div class="dialog dialog-sm" role="dialog" aria-modal="true">
        <div class="dlg-hd">修改用户名</div>
        <div class="dlg-bd">
          <label class="field"><span>用户名</span>
            <input ref="userNameInputEl" v-model="userNameInput" type="text" placeholder="ricky"
              :disabled="userNameLocked">
          </label>

          <!-- 改名冷静期。天数没配（0）就整句藏掉 -->
          <p v-if="cooldownDays > 0" class="hint">
            每{{ cooldownDays }}天只能修改1次<template v-if="account.username_unlock_at">, <span
                class="hint-warn">{{ account.username_unlock_at }}后可修改</span></template>
          </p>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="userNameSaving" @click="closeUserName">取消</button>
          <button type="button" class="btn btn-primary" :disabled="userNameSaveDisabled" @click="saveUserName">
            {{ userNameSaving ? '保存中…' : '保存' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== 绑定 / 改绑安全邮箱 ===== -->
    <div v-if="emailDialog" class="mask" @click.self="closeEmail">
      <div class="dialog dialog-sm" role="dialog" aria-modal="true">
        <div class="dlg-hd">{{ emailTitle }}</div>
        <div class="dlg-bd">
          <div class="email-fields">
            <label class="field"><span>邮箱</span>
              <input ref="emailInputEl" v-model="emailInput" type="email" placeholder="name@example.com"
                autocomplete="email">
            </label>

            <div class="field"><span>验证码</span>
              <div class="code-row">
                <input ref="emailCodeEl" :value="emailCode" type="text" inputmode="numeric" maxlength="6"
                  placeholder="6 位验证码" autocomplete="one-time-code" @input="onEmailCodeInput">
                <button type="button" class="btn" :disabled="emailSendDisabled" @click="sendEmailCode">
                  {{ emailSendText }}
                </button>
              </div>
            </div>
          </div>
          <p class="hint">绑定后可用于找回密码、接收账号安全提醒。</p>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="emailSaving" @click="closeEmail">取消</button>
          <button type="button" class="btn btn-primary" :disabled="emailSaving" @click="saveEmail">
            {{ emailSaveText }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== 确认框 ===== -->
    <div v-if="confirm.open" class="mask" @click.self="closeConfirm">
      <div class="dialog dialog-sm" role="dialog" aria-modal="true">
        <div class="dlg-hd">{{ confirm.title }}</div>
        <div class="dlg-bd">{{ confirm.text }}</div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button ref="confirmCancelEl" type="button" class="btn" @click="closeConfirm">取消</button>
          <button type="button" :class="confirmOkClass" @click="runConfirm">{{ confirm.okText }}</button>
        </div>
      </div>
    </div>

    <!-- ===== 原始数据 ===== -->
    <button class="btn raw-btn" type="button" @click="openRaw">原始数据</button>

    <div v-if="rawDialog" class="mask" @click.self="rawDialog = false">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="dlg-hd">vb_user 原始数据</div>
        <div class="dlg-bd">
          <pre class="raw-json">{{ rawJson }}</pre>
        </div>
        <div class="dlg-ft">
          <span class="spacer"></span>
          <button type="button" class="btn" :disabled="rawSaving" @click="saveSnapshot">
            {{ rawSaving ? '保存中…' : '保存快照' }}
          </button>
          <button type="button" class="btn" @click="rawDialog = false">关闭</button>
        </div>
      </div>
    </div>

    <div v-if="toastText" class="toast">{{ toastText }}</div>
  </div>
</template>

<style scoped>
[hidden] {
  display: none !important;
}

.wrap {
  /* 这个页面的告警色；base.css 里只有品牌色，没有红色那一对 */
  --danger: #ff6b6b;
  --danger-soft: rgba(255, 107, 107, .12);

  max-width: 640px;
  min-height: 100vh;
  margin: 0 auto;
  background: var(--bg);
}

/* ---------- 顶栏 ---------- */
.topbar {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 56px;
  background: var(--bg);
}

.back {
  position: absolute;
  left: 8px;
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  color: var(--ink);
  text-decoration: none;
}

.back:active {
  opacity: 0.6;
}

.title {
  margin: 0;
  padding: 0 52px;
  font-size: 18px;
  font-weight: 600;
  line-height: 24px;
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.content {
  padding: 0 10px 24px;
}

/* ---------- tabs ---------- */
.tabs-nav {
  display: flex;
  overflow-x: auto;
  background: var(--bg);
  border: 1px solid var(--line);
  border-radius: 6px;
  margin: 0;
  padding: 0 8px;
  scrollbar-width: thin;
}

.tab {
  flex: 0 0 auto;
  padding: 12px 18px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: none;
  color: var(--ink-2);
  font: inherit;
  cursor: pointer;
  white-space: nowrap;
  transition: color .15s ease;
}

.tab:hover {
  color: var(--ink);
}

.tab[aria-selected="true"] {
  border-bottom-color: var(--brand);
  color: var(--ink);
}

.tabs-body {
  margin-top: 10px;
}

.tab-panel:focus-visible {
  outline: 2px solid var(--brand-ink);
  outline-offset: 2px;
}

/* ---------- 卡片 ---------- */
.panel {
  position: relative;
  background: var(--bg);
  border: 1px solid var(--line);
  border-radius: 6px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, .6);
}

.panel + .panel {
  margin-top: 10px;
}

.card-hd {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--line);
  font-weight: 600;
  color: var(--ink);
}

.card-hd .btn {
  margin-left: auto;
  padding: 4px 12px;
  font-size: 12px;
}

.card-bd {
  padding: 16px;
}

.card-ft {
  padding: 12px 16px;
  border-top: 1px solid var(--line);
}

/* ---------- 列表条目 ---------- */
.entry {
  position: relative;
  margin: 0 -10px 4px;
  /* 右边留宽点：给那对「编辑 / 删除」按钮让位 */
  padding: 8px 68px 8px 10px;
  border-radius: 6px;
  transition: background .15s ease;
}

.entry:first-child {
  margin-top: -8px;
}

.entry:last-child {
  margin-bottom: -8px;
}

.entry:hover {
  background: var(--page);
}

.entry .title,
.entry .school {
  font-weight: 900;
  color: var(--ink);
}

.entry .sub {
  color: var(--ink-2);
}

.entry .desc {
  margin-top: 2px;
}

.entry-btns {
  position: absolute;
  right: 10px;
  top: 8px;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}

.entry-btns button {
  padding: 3px 10px;
  font-family: inherit;
  font-size: 12px;
  line-height: 1.4;
  color: var(--ink-2);
  border: 1px solid var(--line-2);
  border-radius: 5px;
  background: var(--page);
  cursor: pointer;
  transition: border-color .15s ease, color .15s ease;
}

.entry-btns button:hover {
  border-color: var(--brand);
  color: var(--ink);
}

.entry-btns .entry-del:hover {
  border-color: var(--danger);
  color: var(--danger);
}

.empty {
  color: var(--ink-3);
}

/* ---------- 按钮 ---------- */
.btn {
  padding: 7px 16px;
  border: 1px solid var(--line-2);
  border-radius: 6px;
  background: var(--page);
  color: var(--ink);
  font: inherit;
  font-size: 13px;
  line-height: 1.4;
  cursor: pointer;
  transition: border-color .15s ease, background .15s ease;
}

.btn:hover {
  border-color: var(--brand);
}

.btn-primary {
  border-color: var(--brand);
  background: var(--brand);
  color: #fff;
}

.btn-primary:hover {
  border-color: var(--brand-ink);
}

.btn-del {
  border-color: var(--danger);
  color: var(--danger);
}

.btn-del:hover {
  background: var(--danger-soft);
}

.btn:disabled {
  opacity: .5;
  cursor: default;
}

.btn:disabled:hover {
  border-color: var(--line-2);
}

.btn-primary:disabled:hover {
  border-color: var(--brand);
}

/* ---------- 弹窗 ---------- */
.mask {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(0, 0, 0, .6);
}

.dialog {
  width: 100%;
  max-width: 520px;
  max-height: 100%;
  overflow-y: auto;
  background: var(--bg);
  border: 1px solid var(--line-2);
  border-radius: 8px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, .6);
}

.dlg-hd {
  padding: 13px 18px;
  border-bottom: 1px solid var(--line);
  font-weight: 600;
}

.dialog-sm {
  max-width: 360px;
}

.dlg-bd {
  padding: 18px;
}

.dlg-ft {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 13px 18px;
  border-top: 1px solid var(--line);
}

.spacer {
  flex: 1;
}

.raw-json {
  margin: 0;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 12px;
  line-height: 1.5;
  white-space: pre-wrap;
  word-break: break-all;
  color: var(--ink-2);
}

/* ---------- 表单 ---------- */
.field {
  display: block;
}

.field > span {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 4px;
  color: var(--ink-3);
  font-size: 12px;
}

.fields + .field {
  margin-top: 12px;
}

.field + .fields {
  margin-top: 12px;
}

.field-full {
  grid-column: 1 / -1;
}

.fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.fields-1col {
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
}

.field-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

@media (max-width: 640px) {
  .field-row {
    grid-template-columns: minmax(0, 1fr);
  }
}

.setting {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.setting + .setting,
.hint + .setting {
  margin-top: 12px;
}

.setting > select {
  width: auto;
  min-width: 180px;
}

.setting-left {
  justify-content: flex-start;
}

.setting-left > span:first-child {
  flex: none;
  width: 4.5em;
}

.account-btn {
  padding: 3px 10px;
  font-size: 12px;
  color: var(--ink-2);
}

.account-btn:hover {
  color: var(--ink);
}

.email-text {
  min-width: 0;
  overflow-wrap: anywhere;
}

.email-fields > .field + .field {
  margin-top: 12px;
}

.code-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.code-row input {
  flex: 1;
  min-width: 0;
}

.code-row .btn {
  flex: none;
  white-space: nowrap;
}

.hint {
  margin: 6px 0 0;
  color: var(--ink-3);
  font-size: 12px;
}

.hint .hint-warn {
  color: var(--danger);
}

input:not([type="checkbox"]),
select,
textarea {
  width: 100%;
  padding: 7px 10px;
  border: 1px solid var(--line-2);
  border-radius: 5px;
  background: #0b0b0d;
  color: var(--ink);
  font: inherit;
  font-size: 13px;
  line-height: 1.5;
}

input:not([type="checkbox"]):focus,
select:focus,
textarea:focus {
  outline: none;
  border-color: var(--brand);
}

textarea {
  min-height: 70px;
  resize: vertical;
}

input[type="file"]::file-selector-button {
  margin-right: 10px;
  padding: 5px 12px;
  border: 1px solid var(--line-2);
  border-radius: 5px;
  background: var(--page);
  color: var(--ink);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

input[type="file"]::file-selector-button:hover {
  border-color: var(--brand);
}

/* ---------- 头像 ---------- */
.avatar-pick {
  position: relative;
  display: block;
  width: 96px;
  margin: 0 auto;
  cursor: pointer;
}

.avatar-preview {
  display: block;
  width: 100%;
  aspect-ratio: 1;
  border: 1px solid var(--line-2);
  border-radius: 50%;
  background: var(--page);
  object-fit: cover;
}

.avatar-tip {
  display: block;
  margin-top: 4px;
  color: var(--ink-3);
  font-size: 12px;
  text-align: center;
}

.avatar-pick input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 0;
  border: 0;
  opacity: 0;
  cursor: pointer;
}

.avatar-pick:focus-within .avatar-preview {
  outline: 2px solid var(--brand-ink);
  outline-offset: 2px;
}

.birthday-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

#f-birthday {
  flex: 1 1 auto;
  width: auto;
  min-width: 180px;
  height: 38px;
}

/* ---------- 年月 ---------- */
.ym {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  gap: 6px;
}

.unit {
  align-self: center;
  color: var(--ink-2);
  font-size: 13px;
}

.ym > input[hidden] + .unit {
  display: none;
}

.now {
  display: flex;
  align-items: center;
  gap: 5px;
  white-space: nowrap;
  color: var(--ink-2);
}

.now input {
  margin: 0;
  accent-color: var(--brand);
}

.now-end {
  margin-left: auto;
}

/* ---------- 浮动的「原始数据」 ---------- */
.raw-btn {
  position: fixed;
  right: 12px;
  bottom: calc(12px + env(safe-area-inset-bottom));
  z-index: 10;
}

/* ---------- 轻提示 ---------- */
.toast {
  position: fixed;
  left: 50%;
  bottom: 40px;
  z-index: 1100;
  transform: translateX(-50%);
  padding: 9px 16px;
  font-size: 13px;
  color: var(--ink);
  border: 1px solid var(--line-2);
  border-radius: 8px;
  background: var(--page);
  box-shadow: 0 8px 24px rgba(0, 0, 0, .45);
  pointer-events: none;
}
</style>
