// 用户名规则跟后端一致（见 Profile::usernameError）：字母、数字、连字符，且不能是纯数字
const USERNAME_RE = /^[A-Za-z0-9-]+$/

// 地址栏路径 -> 页面和用户身份。
//
// 开发时是 /3、/RickyC、/3/profile；打包后站点挂在 /user/ 下，
// 变成 /user/3、/user/RickyC、/user/3/profile。
// 路径上没有身份时退回 ?user_id=，再没有就是 0（由接口认当前登录用户）。
export function parseRoute(pathname = window.location.pathname, search = window.location.search) {
  const segments = pathname.split('/').filter(Boolean)

  // 打包后第一段是部署目录（user），去掉再认
  if (segments[0] === 'user') segments.shift()

  const last = segments[segments.length - 1] || ''
  const prev = segments[segments.length - 2] || ''

  if (last === 'profile' && /^\d+$/.test(prev)) {
    return { page: 'profile', userId: Number(prev), userName: '' }
  }

  // 路径上只有一段：纯数字是 id，其余按 vb_user.username 认
  if (segments.length === 1 && USERNAME_RE.test(last) && !/^\d+$/.test(last)) {
    return { page: 'user', userId: 0, userName: last }
  }

  // 兼容以数字 id 结尾的地址
  if (/^\d+$/.test(last)) {
    return { page: 'user', userId: Number(last), userName: '' }
  }

  const queryId = Number(new URLSearchParams(search).get('user_id'))
  return {
    page: 'user',
    userId: Number.isInteger(queryId) && queryId > 0 ? queryId : 0,
    userName: '',
  }
}
