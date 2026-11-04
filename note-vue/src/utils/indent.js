// 编辑区的缩进规则：Tab / Shift+Tab 都是 6 个空格。
const INDENT = '      '
const INDENT_LENGTH = 6

// 统计一行行首可删除的空格数：最多 6 个，不足则取实际数量（只算空格）
function countLeadingSpaces(str) {
  let n = 0
  while (n < INDENT_LENGTH && n < str.length && str[n] === ' ') n++
  return n
}

// Tab 缩进：
//  - 没有多行选中：在光标处插入 6 个空格（替换掉当前选中内容）
//  - 选中多行：给每一行行首增加 6 个空格，并保持整块仍被选中，方便连续缩进
// 返回新的 value 和选区；不适用时也总会给出一个可用的结果。
export function indentSelection(value, start, end) {
  // ---- 单行（含未选中）：光标处插入 6 个空格 ----
  if (value.slice(start, end).indexOf('\n') === -1) {
    return {
      value: value.slice(0, start) + INDENT + value.slice(end),
      start: start + INDENT.length,
      end: start + INDENT.length,
    }
  }

  // ---- 多行选中：给每一行行首加 6 个空格 ----

  // 选中区域涉及的第一行行首
  const blockStart = value.lastIndexOf('\n', start) + 1

  // 选区结束（不含）。若选区恰好停在换行符之后（即把整行连同换行都选上了），
  // 下一行并不属于选中范围，先回退一格，避免误给下一行也加空格
  let blockEnd = end
  if (blockEnd > 0 && value[blockEnd - 1] === '\n') {
    blockEnd = blockEnd - 1
  }

  // 找到最后一行的行尾换行符位置（该换行符保留在 after 里，不参与缩进）
  const nl = value.indexOf('\n', blockEnd)
  blockEnd = nl === -1 ? value.length : nl

  // 边界保护：极端情况（如只选中了换行符）下按普通 Tab 处理
  if (blockEnd <= blockStart) {
    return {
      value: value.slice(0, end) + INDENT + value.slice(end),
      start: end + INDENT.length,
      end: end + INDENT.length,
    }
  }

  const before = value.slice(0, blockStart)
  const block = value.slice(blockStart, blockEnd)
  const after = value.slice(blockEnd)

  // 块首、以及块内每个换行符之后各插入 6 个空格
  const indented = INDENT + block.replace(/\n/g, '\n' + INDENT)

  return {
    value: before + indented + after,
    // 缩进后保持整块仍处于选中状态，方便连续按 Tab 多次缩进
    start: blockStart,
    end: blockStart + indented.length,
  }
}

// Shift+Tab 减少缩进：
//  - 没有多行选中：删除光标所在行行首的空格（最多 6 个，不足 6 个则现有的全删）
//  - 选中多行：对选中的每一行行首都做同样操作，并保持整块仍被选中
// 没有任何可删的空格时返回 null，调用方保持原样。
export function outdentSelection(value, start, end) {
  // 是否跨行选中
  const isMultiLine = value.slice(start, end).indexOf('\n') !== -1

  if (!isMultiLine) {
    // ---- 仅当前一行 ----
    const lineStart = value.lastIndexOf('\n', start) + 1
    const nl = value.indexOf('\n', start)
    const lineEnd = nl === -1 ? value.length : nl

    const removeCount = countLeadingSpaces(value.slice(lineStart, lineEnd))
    if (removeCount === 0) return null

    // 删除行首 removeCount 个空格，其余字符（含剩余空格）位置不变
    const next = value.slice(0, lineStart) + value.slice(lineStart + removeCount, lineEnd) + value.slice(lineEnd)

    // 光标/选区随删除的前导空格前移，但不越过行首
    const mapPos = (p) => Math.max(0, p - removeCount)

    return {
      value: next,
      start: lineStart + mapPos(start - lineStart),
      end: lineStart + mapPos(end - lineStart),
    }
  }

  // ---- 多行：先算对齐到整行的范围（逻辑同缩进） ----
  const blockStart = value.lastIndexOf('\n', start) + 1
  let blockEnd = end
  if (blockEnd > 0 && value[blockEnd - 1] === '\n') {
    blockEnd = blockEnd - 1
  }
  const nl = value.indexOf('\n', blockEnd)
  blockEnd = nl === -1 ? value.length : nl

  // 极端情况（如只选中了换行符）直接忽略
  if (blockEnd <= blockStart) return null

  const block = value.slice(blockStart, blockEnd)
  const out = block.split('\n').map((line) => line.slice(countLeadingSpaces(line))).join('\n')

  // 没有任何一行有可删空格则不改动
  if (out === block) return null

  return {
    value: value.slice(0, blockStart) + out + value.slice(blockEnd),
    // 保持整块处于选中状态，方便连续按 Shift+Tab 减少缩进
    start: blockStart,
    end: blockStart + out.length,
  }
}
