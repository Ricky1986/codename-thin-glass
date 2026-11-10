/**
 * nas:// 内置地址统一解析。
 * 把内置协议地址映射到对应的原生页面路由，未命中返回空串。
 */

// 多个内置地址可指向同一原生页面
export function resolveNasRoute(input: string): string {
	let target = input.trim().toLowerCase()
	if (target.endsWith('/')) {
		target = target.substring(0, target.length - 1)
	}

	if (target === 'nas://home' || target === 'nas://newtab') {
		return '/pages/home/home'
	}
	if (target === 'nas://settings') {
		return '/pages/settings/settings'
	}
	if (target === 'nas://videos') {
		return '/pages/videos/videos'
	}
	if (target === 'nas://apps') {
		return '/pages/apps/apps'
	}
	return ''
}
