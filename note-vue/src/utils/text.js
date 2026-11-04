// 搜索词按空格（含全角空格）切开，多个词是「与」关系，跟后端同一套规则。
export function splitKeywords(keyword) {
  return (keyword || '').split(/[\s　]+/).filter(Boolean)
}

export function escapeHtml(text) {
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
}

// 把搜索词里会被正则当成元字符的字符转义，用户输入 . * ( 之类也能按字面搜
export function escapeRegExp(text) {
  return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

// 把一段纯文本里的关键词都包成 <mark>，返回可直接 v-html 的字符串。
// 先转义再拼，正文里带 < 或 & 不会把结构冲掉。
export function highlightText(text, keyword) {
  const keywords = splitKeywords(keyword)
  const source = text || ''

  if (!keywords.length) return escapeHtml(source)

  // 长的排前面：有「王」和「王迪」两个词时，正则先试长的，整段一起标，不会碎成两截
  const pattern = keywords
    .slice()
    .sort((a, b) => b.length - a.length)
    .map(escapeRegExp)
    .join('|')

  const re = new RegExp(pattern, 'gi')
  let out = ''
  let last = 0
  let match

  while ((match = re.exec(source)) !== null) {
    out += escapeHtml(source.slice(last, match.index))
    out += '<mark>' + escapeHtml(match[0]) + '</mark>'
    last = match.index + match[0].length
  }

  return out + escapeHtml(source.slice(last))
}

export function previewLineOne(content) {
  return (content || '').split('\n')[0] || ''
}

export function previewLineTwo(content, keyword) {
  const source = content || ''

  // 搜索时：从最早命中的那个关键词往前推 5 个字符开始，让命中的词尽量落在可见的那一截里
  const keywords = splitKeywords(keyword)

  if (keywords.length) {
    let hit = -1

    keywords.forEach((kw) => {
      const i = source.toLowerCase().indexOf(kw.toLowerCase())
      if (i !== -1 && (hit === -1 || i < hit)) hit = i
    })

    if (hit !== -1) {
      // 不是从文档开头截的，前面补个省略号，免得看着像正文第一句
      const start = Math.max(0, hit - 5)
      return (start > 0 ? '...' : '') + source.slice(start)
    }
  }

  const lines = source.split('\n')
  for (let i = 1; i < lines.length; i++) {
    if (lines[i].trim()) return lines[i]
  }
  return ''
}
