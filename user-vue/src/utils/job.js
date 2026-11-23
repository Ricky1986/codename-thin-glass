// 2025, 1 -> "2025 年 1 月"；年份是主开关，没填（null）就是空串
export function ymText(year, month) {
  return year ? `${year} 年 ${month} 月` : ''
}

// 起止时间；还在职的写成「2025 年 1 月 - 现在」
export function spanText(job) {
  return ymText(job.start_year, job.start_month) +
    (job.still_this_job ? ' - 现在' : ' - ' + ymText(job.end_year, job.end_month))
}

// 干了多久。首尾两个月都算（+1），所以 2021 年 11 月 - 2024 年 12 月 = 38 个月 = 3 年 2 个月；
// 勾了「至今」时结束那头按当前月算。
export function durationText(job) {
  if (!job.start_year) return ''

  let to
  if (job.still_this_job) {
    const now = new Date()
    to = { year: now.getFullYear(), month: now.getMonth() + 1 }
  } else if (job.end_year) {
    to = { year: job.end_year, month: job.end_month }
  } else {
    return ''
  }

  const n = (to.year - job.start_year) * 12 + (to.month - job.start_month) + 1
  if (n < 1) return '' // 结束早于开始，不显示

  const parts = []
  const y = Math.floor(n / 12)
  const m = n % 12
  if (y) parts.push(`${y} 年`)
  if (m) parts.push(`${m} 个月`)
  return parts.join(' ')
}
