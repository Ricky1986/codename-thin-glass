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
