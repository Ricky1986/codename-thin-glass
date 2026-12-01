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

// 显示模式档案：默认档案与其他网页共享全局模式，音频等应用可保存独立模式
export const WEB_PROFILE_DEFAULT = ''
export const WEB_PROFILE_AUDIO = 'audio'

// 判断是否为合法显示模式
function isValidWebMode(value: string): boolean {
	return (
		value === WEB_MODE_BAR ||
		value === WEB_MODE_BAR_2 ||
		value === WEB_MODE_FULLSCREEN_1 ||
		value === WEB_MODE_FULLSCREEN_2 ||
		value === WEB_MODE_FULLSCREEN_3
	)
}

// 依据网址判断显示模式档案；独立应用（如音频）使用各自档案
export function resolveWebProfile(url: string): string {
	let rest = url.trim()
	if (rest.startsWith('https://')) {
		rest = rest.substring(8)
	} else if (rest.startsWith('http://')) {
		rest = rest.substring(7)
	}
	if (rest.length === 0) {
		return WEB_PROFILE_DEFAULT
	}

	// 去掉可能存在的 user:pass@ 前缀
	const atIndex = rest.lastIndexOf('@')
	if (atIndex >= 0) {
		rest = rest.substring(atIndex + 1)
	}

	const slashIndex = rest.indexOf('/')
	let host = slashIndex >= 0 ? rest.substring(0, slashIndex) : rest
	const path = slashIndex >= 0 ? rest.substring(slashIndex) : ''
	host = host.toLowerCase()
	// 去掉端口
	const portIndex = host.lastIndexOf(':')
	if (portIndex > 0 && host.indexOf(']') < 0) {
		host = host.substring(0, portIndex)
	}

	// 音频应用：class4ever.com 下的 /app/audio 路径（含其子路径）
	if (
		(host === 'class4ever.com' || host.endsWith('.class4ever.com')) &&
		(path === '/app/audio' || path.startsWith('/app/audio/'))
	) {
		return WEB_PROFILE_AUDIO
	}
	return WEB_PROFILE_DEFAULT
}

// 显示模式存储 key；默认档案沿用原 key，独立档案追加后缀
function webModeStorageKey(profile: string): string {
	return profile.length > 0 ? STORAGE_KEY_WEB_MODE + '_' + profile : STORAGE_KEY_WEB_MODE
}

// 读取“浏览器页显示模式”；独立档案未单独设置时继承全局模式，非法值回退默认值（全屏模式3）
export function getWebMode(profile: string = WEB_PROFILE_DEFAULT): string {
	const value = uni.getStorageSync(webModeStorageKey(profile))
	if (isValidWebMode(value as string)) {
		return value as string
	}
	if (profile.length > 0) {
		return getWebMode(WEB_PROFILE_DEFAULT)
	}
	return WEB_MODE_DEFAULT
}

// 写入“浏览器页显示模式”
export function setWebMode(mode: string, profile: string = WEB_PROFILE_DEFAULT) {
	uni.setStorageSync(webModeStorageKey(profile), mode)
}

// 是否使用本地接口（局域网 API）；默认关闭，走线上地址
export const STORAGE_KEY_USE_LOCAL_API = 'use_local_api'
const USE_LOCAL_API_DEFAULT = false

// 读取“是否使用本地接口”，未设置时返回默认值 false
export function getUseLocalApi(): boolean {
	const value = uni.getStorageSync(STORAGE_KEY_USE_LOCAL_API)
	if (value === '' || value == null) {
		return USE_LOCAL_API_DEFAULT
	}
	return value as boolean
}

// 写入“是否使用本地接口”
export function setUseLocalApi(enabled: boolean) {
	uni.setStorageSync(STORAGE_KEY_USE_LOCAL_API, enabled)
}
