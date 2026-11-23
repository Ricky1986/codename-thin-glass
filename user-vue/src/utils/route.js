// 地址栏路径 -> 页面和用户 id。
//
// 开发时是 /3、/3/profile；打包后站点挂在 /user/ 下，变成 /user/3、/user/3/profile。
// 路径上没有 id 时退回 ?user_id=，再没有就是 0（由接口认当前登录用户）。
export function parseRoute(pathname = window.location.pathname, search = window.location.search) {
  const segments = pathname.split('/').filter(Boolean)

  // 打包后第一段是部署目录（user），去掉再认
  if (segments[0] === 'user') segments.shift()

  const last = segments[segments.length - 1] || ''
  const prev = segments[segments.length - 2] || ''

  if (last === 'profile' && /^\d+$/.test(prev)) {
    return { page: 'profile', userId: Number(prev) }
  }

  if (/^\d+$/.test(last)) {
    return { page: 'user', userId: Number(last) }
  }

  const queryId = Number(new URLSearchParams(search).get('user_id'))
  return {
    page: 'user',
    userId: Number.isInteger(queryId) && queryId > 0 ? queryId : 0,
  }
}
