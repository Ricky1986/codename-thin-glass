// 不在当前这批随机歌里的歌（喜欢 / 最近播放），按 id 算一个稳定的封面，
// 免得全都挤在第一张渐变上。
export function hashCover(id, covers) {
  let h = 0
  const text = String(id || '')

  for (let i = 0; i < text.length; i++) {
    h = (h * 31 + text.charCodeAt(i)) >>> 0
  }

  return covers[h % covers.length]
}
