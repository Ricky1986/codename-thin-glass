// localStorage 在无痕模式下可能直接抛错，全部包一层。
// 前缀保持和原来的单文件页面一致，用户已有的播放记录、音量、时长缓存都能接着用。
const PREFIX = 'h5music.'

export const store = {
  get(key, fallback) {
    try {
      const value = localStorage.getItem(PREFIX + key)
      return value === null ? fallback : JSON.parse(value)
    } catch (err) {
      return fallback
    }
  },

  set(key, value) {
    try {
      localStorage.setItem(PREFIX + key, JSON.stringify(value))
    } catch (err) {
      // 存不进去就算了，不影响本次会话
    }
  },
}
