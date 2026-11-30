// 库里的 lyric 两种都有：带 [mm:ss] 时间轴的 LRC，和不带时间轴的纯文本
// （有的还用 [Verse 1:] 这种段落标记，别当成时间轴）。这里只解析带时间轴的那种，
// 行数够多才由调用方决定按 LRC 处理。
export function parseLrc(text) {
  const out = []

  text.split('\n').forEach((line) => {
    const match = line.match(/^\s*((?:\[\d{1,2}:\d{1,2}(?:\.\d{1,3})?\])+)\s*(.*)$/)
    if (!match) return

    const content = match[2].trim()
    const tags = match[1].match(/\[\d{1,2}:\d{1,2}(?:\.\d{1,3})?\]/g) || []

    tags.forEach((tag) => {
      const t = tag.match(/\[(\d{1,2}):(\d{1,2}(?:\.\d{1,3})?)\]/)
      out.push({
        time: parseInt(t[1], 10) * 60 + parseFloat(t[2]),
        text: content,
      })
    })
  })

  return out.sort((a, b) => a.time - b.time)
}
