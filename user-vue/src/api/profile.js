import { get, post, postForm } from './http'

// 用户主页（简历）相关接口。响应统一是 { code, msg, data }。
export const profileApi = {
  // 不带 user_id 就是当前登录用户（见 Profile::readUserId）
  jobs(userId) {
    return get('/api/profile/jobs', userId ? { user_id: userId } : {})
  },
  residence(userId) {
    return get('/api/profile/residence', userId ? { user_id: userId } : {})
  },
  education(userId) {
    return get('/api/profile/education', userId ? { user_id: userId } : {})
  },

  // ===== 编辑器 =====
  // 读对应条目的 userId 参数规则跟上面一样；写的一律是当前登录用户。

  // 基本资料：名字 / 签名 / 性别 / 生日 / 公开年龄 / 头像
  basic() {
    return get('/api/profile/basic')
  },
  saveBasic(formData) {
    return postForm('/api/profile/basic', formData)
  },

  // 账号：id / username / mobile / email 只读，改 username 走 POST
  account() {
    return get('/api/profile/account')
  },
  saveAccount(username) {
    return post('/api/profile/account', { username })
  },

  // 五条公开范围一次读写整份
  scopes() {
    return get('/api/profile/scopes')
  },
  saveScopes(scopes) {
    return post('/api/profile/scopes', scopes)
  },

  // 三个列表：保存时把整份数组塞进一个 JSON 字符串字段
  saveJobs(list) {
    return post('/api/profile/saveJobs', { jobs: JSON.stringify(list) })
  },
  saveEducation(list) {
    return post('/api/profile/saveEducation', { education: JSON.stringify(list) })
  },
  saveResidence(list) {
    return post('/api/profile/saveResidence', { residence: JSON.stringify(list) })
  },

  // 原始数据（vb_user 整行）与快照
  info() {
    return get('/api/profile/info')
  },
  saveSnapshot() {
    return post('/api/profile/saveSnapshot', {})
  },

  // 安全邮箱：验证码发到新地址，验过才写库
  sendEmailCode(email) {
    return post('/api/profile/sendEmailCode', { email })
  },
  bindEmail(email, code) {
    return post('/api/profile/bindEmail', { email, code })
  },
}
