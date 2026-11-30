// 用户名规则跟后端一致（见 Profile::usernameError）：字母、数字、连字符，且不能是纯数字
const USERNAME_RE = /^[A-Za-z0-9-]+$/

function isUsername(value) {
  return USERNAME_RE.test(value) && !/^\d+$/.test(value)
}

// 地址栏路径 -> 页面和用户身份。
//
// 开发时是 /3、/RickyC、/3/profile、/RickyC/profile、/3/profile/rank、/3/profile/edit、/_me；
// 打包后站点挂在 /user/ 下，变成 /user/3、/user/RickyC、/user/3/profile、/user/RickyC/profile、
// /user/3/profile/rank、/user/3/profile/edit、/user/_me。
// 路径上没有身份时退回 ?user_id=，再没有就是 none（根路径什么都不显示）。
export function parseRoute(pathname = window.location.pathname, search = window.location.search) {
  const segments = pathname.split('/').filter(Boolean)

  // 打包后第一段是部署目录（user），去掉再认
  if (segments[0] === 'user') segments.shift()

  const last = segments[segments.length - 1] || ''
  const prev = segments[segments.length - 2] || ''

  // /_me：交给 App 拿到当前登录用户的 id 后再跳到 /{id}
  if (segments.length === 1 && last === '_me') {
    return { page: 'me', userId: 0, userName: '' }
  }

  // /{id}/profile/rank 和 /{username}/profile/rank：主页「喜欢」里的听歌排行子页
  if (segments.length === 3 && prev === 'profile' && last === 'rank') {
    const who = segments[0]
    if (/^\d+$/.test(who)) {
      return { page: 'rank', userId: Number(who), userName: '' }
    }
    if (isUsername(who)) {
      return { page: 'rank', userId: 0, userName: who }
    }
  }

  // /{id}/profile/edit 和 /{username}/profile/edit：主页底部「修改个人信息」
  if (segments.length === 3 && prev === 'profile' && last === 'edit') {
    const who = segments[0]
    if (/^\d+$/.test(who)) {
      return { page: 'edit', userId: Number(who), userName: '' }
    }
    if (isUsername(who)) {
      return { page: 'edit', userId: 0, userName: who }
    }
  }

  // /{id}/profile 和 /{username}/profile：主页按钮沿用访问时那一种写法
  if (last === 'profile') {
    if (/^\d+$/.test(prev)) {
      return { page: 'profile', userId: Number(prev), userName: '' }
    }
    if (segments.length === 2 && isUsername(prev)) {
      return { page: 'profile', userId: 0, userName: prev }
    }
  }

  // 路径上只有一段：纯数字是 id，其余按 vb_user.username 认
  if (segments.length === 1 && isUsername(last)) {
    return { page: 'user', userId: 0, userName: last }
  }

  // 兼容以数字 id 结尾的地址
  if (/^\d+$/.test(last)) {
    return { page: 'user', userId: Number(last), userName: '' }
  }

  const queryId = Number(new URLSearchParams(search).get('user_id'))
  if (Number.isInteger(queryId) && queryId > 0) {
    return { page: 'user', userId: queryId, userName: '' }
  }

  // 根路径（以及认不出身份的路径）什么都不显示，不再默认取当前登录用户
  return { page: 'none', userId: 0, userName: '' }
}
