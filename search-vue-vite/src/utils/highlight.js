// 关键字来自 URL，可能含 a/b、C++、( 这类字符，不转义会把拼出来的正则弄坏
function escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

// 用 v-html 注入命中词；.hl 定义在 styles/theme.css 里（全局，scoped 管不到）
export function highlight(str, keywords) {
  // 歌词可能为 null，兜底成空串
  if (!str) return ''

  const words = (keywords || []).filter(Boolean)

  if (words.length === 0) return str

  const pattern = new RegExp(`(${words.map(escapeRegExp).join('|')})`, 'gi')

  return str.replace(pattern, '<span class="hl">$&</span>')
}
