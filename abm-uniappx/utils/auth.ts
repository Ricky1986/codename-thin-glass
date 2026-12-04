/**
 * 登录态：token 存在本地，键名与其它端（web / note / tiku）保持一致，便于点赞等需要鉴权的接口直接复用。
 */

export const STORAGE_KEY_TOKEN = 'access_token'
export const STORAGE_KEY_USERNAME = 'login_username'
export const STORAGE_KEY_MOBILE = 'login_mobile'

// 读取登录 token，未登录返回空串
export function getToken(): string {
	const token = uni.getStorageSync(STORAGE_KEY_TOKEN)
	return typeof token === 'string' ? token : ''
}

// 是否已登录
export function isLoggedIn(): boolean {
	return getToken().length > 0
}

// 保存登录信息
export function setLogin(token: string, username: string, mobile: string) {
	uni.setStorageSync(STORAGE_KEY_TOKEN, token)
	uni.setStorageSync(STORAGE_KEY_USERNAME, username)
	uni.setStorageSync(STORAGE_KEY_MOBILE, mobile)
}

// 清除登录信息
export function clearLogin() {
	uni.removeStorageSync(STORAGE_KEY_TOKEN)
	uni.removeStorageSync(STORAGE_KEY_USERNAME)
	uni.removeStorageSync(STORAGE_KEY_MOBILE)
}

// 读取登录用户名
export function getLoginUsername(): string {
	const value = uni.getStorageSync(STORAGE_KEY_USERNAME)
	return typeof value === 'string' ? value : ''
}

// 页面守卫：未登录则跳转登录页并返回 false；已登录返回 true
export function requireLogin(): boolean {
	if (isLoggedIn()) return true
	uni.reLaunch({ url: '/pages/login/login' })
	return false
}
