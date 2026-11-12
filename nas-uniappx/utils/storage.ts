/**
 * 本地存储统一入口（key-value）。
 * 注意：key 需避开系统保留前缀 uni-、uni_、dcloud-、dcloud_。
 */

// 是否显示底部地址栏；默认显示
export const STORAGE_KEY_SHOW_BOTTOM_BAR = 'show_bottom_bar'
const SHOW_BOTTOM_BAR_DEFAULT = true

// 读取“是否显示底部地址栏”，未设置时返回默认值 true
export function getShowBottomBar(): boolean {
	const value = uni.getStorageSync(STORAGE_KEY_SHOW_BOTTOM_BAR)
	if (value === '' || value == null) {
		return SHOW_BOTTOM_BAR_DEFAULT
	}
	return value as boolean
}

// 写入“是否显示底部地址栏”
export function setShowBottomBar(visible: boolean) {
	uni.setStorageSync(STORAGE_KEY_SHOW_BOTTOM_BAR, visible)
}

// 主页地址；默认内置首页 nas://home
export const STORAGE_KEY_HOME_URL = 'home_url'
export const HOME_URL_DEFAULT = 'nas://home'

// 读取“主页地址”，未设置时返回默认值
export function getHomeUrl(): string {
	const value = uni.getStorageSync(STORAGE_KEY_HOME_URL)
	if (typeof value === 'string' && value.length > 0) {
		return value
	}
	return HOME_URL_DEFAULT
}

// 读取“自定义主页地址”，未设置时返回空串（表示使用默认主页）
export function getCustomHomeUrl(): string {
	const value = uni.getStorageSync(STORAGE_KEY_HOME_URL)
	if (typeof value === 'string' && value.length > 0) {
		return value
	}
	return ''
}

// 写入“主页地址”；传入空串时清除记录，恢复默认
export function setHomeUrl(url: string) {
	const value = url.trim()
	if (value.length === 0) {
		uni.removeStorageSync(STORAGE_KEY_HOME_URL)
		return
	}
	uni.setStorageSync(STORAGE_KEY_HOME_URL, value)
}

// 浏览器页显示模式：bar=顶栏模式1，bar2=顶栏模式2（浅色），fullscreen1/2/3=全屏模式1/2/3
export const STORAGE_KEY_WEB_MODE = 'web_mode'
export const WEB_MODE_BAR = 'bar'
export const WEB_MODE_BAR_2 = 'bar2'
export const WEB_MODE_FULLSCREEN_1 = 'fullscreen1'
export const WEB_MODE_FULLSCREEN_2 = 'fullscreen2'
export const WEB_MODE_FULLSCREEN_3 = 'fullscreen3'
const WEB_MODE_DEFAULT = WEB_MODE_FULLSCREEN_3

// 读取“浏览器页显示模式”，未设置或值非法时返回默认值（全屏模式3）
export function getWebMode(): string {
	const value = uni.getStorageSync(STORAGE_KEY_WEB_MODE)
	if (
		value === WEB_MODE_BAR ||
		value === WEB_MODE_BAR_2 ||
		value === WEB_MODE_FULLSCREEN_1 ||
		value === WEB_MODE_FULLSCREEN_2 ||
		value === WEB_MODE_FULLSCREEN_3
	) {
		return value as string
	}
	return WEB_MODE_DEFAULT
}

// 写入“浏览器页显示模式”
export function setWebMode(mode: string) {
	uni.setStorageSync(STORAGE_KEY_WEB_MODE, mode)
}
