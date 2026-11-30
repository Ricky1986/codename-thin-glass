// 秒数格式化成 mm:ss。没拿到时长（NaN / Infinity）时按 0 处理。
export function fmtTime(sec) {
  let value = sec
  if (!isFinite(value) || value < 0) value = 0

  const m = Math.floor(value / 60)
  const s = Math.floor(value % 60)
  return `${m < 10 ? `0${m}` : m}:${s < 10 ? `0${s}` : s}`
}

// 列表序号补两位：1 -> 01
export function pad2(n) {
  return n < 10 ? `0${n}` : String(n)
}
