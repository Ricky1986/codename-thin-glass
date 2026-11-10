// 关键字来自 URL，可能含 a/b、C++、( 这类字符，不转义会把拼出来的正则弄坏
function escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

// 结果内容来自文件索引，可能含 < > 这类字符；下面要用 v-html，先把 HTML 转义掉
function escapeHtml(str) {
  return String(str).replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]
  )
}

// 用 v-html 注入命中词；.hl 定义在 styles/theme.css 里（全局，scoped 管不到）
export function highlight(str, keywords) {
  // 内容可能为 null，兜底成空串
  if (!str) return ''

  const text = escapeHtml(str)
  // 关键词也按同样的规则转义，才能和转义后的正文对上
  const words = (keywords || []).filter(Boolean).map((word) => escapeRegExp(escapeHtml(word)))

  if (words.length === 0) return text

  const pattern = new RegExp(`(${words.join('|')})`, 'gi')

  return text.replace(pattern, '<span class="hl">$&</span>')
}
