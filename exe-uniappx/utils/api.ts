import { getUseLocalApi } from './storage'

/**
 * 后端地址：H5 页用的是同源 /api，App 里必须写完整地址。
 * 线上接口：https://www.class4ever.com/api
 * 设置页打开“使用本地接口”后改走局域网：http://192.168.31.57:9527/api
 */
export const API_BASE_REMOTE = 'https://www.class4ever.com/api'
export const API_BASE_LOCAL = 'http://192.168.31.57:9527/api'

// 读取设置页开关，实时决定接口域名
export function getApiBase(): string {
	return getUseLocalApi() ? API_BASE_LOCAL : API_BASE_REMOTE
}

// 拼接完整接口地址，path 以 / 开头
export function getApiUrl(path: string): string {
	return getApiBase() + path
}

// 根地址（去掉末尾 /api），登录等接口挂在根域 /login 下
export function getApiRoot(): string {
	const base = getApiBase()
	if (base.endsWith('/api')) {
		return base.substring(0, base.length - 4)
	}
	return base
}
