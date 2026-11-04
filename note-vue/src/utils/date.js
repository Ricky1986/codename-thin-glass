// 后端给的是毫秒时间戳，原样交给 Date 即可。
export function formatDate(format, unixtime) {
  const t = new Date(unixtime)
  const Y = t.getFullYear()
  const m = (t.getMonth() + 1) < 10 ? ('0' + (t.getMonth() + 1)) : (t.getMonth() + 1)
  const d = t.getDate() < 10 ? ('0' + t.getDate()) : t.getDate()
  const H = t.getHours() < 10 ? '0' + t.getHours() : t.getHours()
  const i = t.getMinutes() < 10 ? '0' + t.getMinutes() : t.getMinutes()
  const s = t.getSeconds() < 10 ? '0' + t.getSeconds() : t.getSeconds()

  return format
    .replace(/Y/g, Y)
    .replace(/m/g, m)
    .replace(/d/g, d)
    .replace(/H/g, H)
    .replace(/i/g, i)
    .replace(/s/g, s)
}
