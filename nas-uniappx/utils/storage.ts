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

// 主页地址；默认 josephbee.cn
export const STORAGE_KEY_HOME_URL = 'home_url'
const HOME_URL_DEFAULT = 'http://josephbee.cn'

// 读取“主页地址”，未设置时返回默认值
export function getHomeUrl(): string {
	const value = uni.getStorageSync(STORAGE_KEY_HOME_URL)
	if (typeof value === 'string' && value.length > 0) {
		return value
	}
	return HOME_URL_DEFAULT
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
