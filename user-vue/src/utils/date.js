// 'YYYY-MM-DD'（库里是 date 列，取出来可能是 '1995-03-02 00:00:00'，
// 后面的时分秒不管）-> 年龄那截文字：满一岁给「40岁」，不满一岁给「6个月」。
// 生日空着、认不出来、或者填到未来去了，都给空串，调用方拿它当「没有年龄」。
//
// 不建 Date 对象：new Date('1995-03-02') 是按 UTC 零点解的，
// 在 UTC- 的时区里本地那侧会退回 3 月 1 日，生日当天能少算一岁。
// 光比年月日的数字就没这问题。
export function ageTextOf(birthday) {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(birthday)
  if (!m) return ''

  const today = new Date()
  const year = today.getFullYear()
  const month = today.getMonth() + 1
  const day = today.getDate()

  // 生日在后头就没年龄可算。比大小用 20261009 这样的数字，比三段分开比省事
  if (Number(m[1] + m[2] + m[3]) > year * 10000 + month * 100 + day) return ''

  // 一共过了多少个月。整月才算数：今年的生日日还没到就再减一个月
  let months = (year - Number(m[1])) * 12 + (month - Number(m[2]))
  if (day < Number(m[3])) months--

  // 满 12 个月就是 1 岁；不满的（含刚出生那个月）按月说
  return months < 12 ? months + '个月' : Math.floor(months / 12) + '岁'
}
