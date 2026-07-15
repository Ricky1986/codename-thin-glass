<!-- 工作空间 - GitHub 风格贡献图 -->
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>工作空间</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    background: #0d1117;
    color: #c9d1d9;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 40px 20px;
  }

  .container {
    width: 100%;
    max-width: 1020px;
  }

  .header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
  }

  .header h2 {
    font-size: 18px;
    font-weight: 600;
    color: #e6edf3;
  }

  .header .total {
    font-size: 14px;
    color: #8b949e;
  }

  .header .total strong {
    color: #58a6ff;
  }

  .graph-wrapper {
    border: 1px solid #30363d;
    border-radius: 8px;
    padding: 20px 24px 16px;
    background: #161b22;
    overflow-x: auto;
  }

  .graph-inner {
    display: flex;
    min-width: fit-content;
  }

  .day-labels {
    display: flex;
    flex-direction: column;
    gap: 3px;
    margin-right: 8px;
    padding-top: 20px;  /* align below month labels */
  }

  .day-labels span {
    width: 28px;
    height: 14px;
    line-height: 14px;
    font-size: 10px;
    color: #8b949e;
    text-align: right;
    display: block;
  }

  .day-labels span.hidden-label {
    visibility: hidden;
  }

  .main-grid {
    display: flex;
    flex-direction: column;
  }

  .month-row {
    display: flex;
    height: 20px;
    position: relative;
  }

  .month-row span {
    font-size: 10px;
    color: #8b949e;
    position: absolute;
    white-space: nowrap;
  }

  .grid {
    display: grid;
    grid-template-rows: repeat(7, 14px);
    grid-auto-flow: column;
    gap: 3px;
  }

  .cell {
    width: 14px;
    height: 14px;
    border-radius: 3px;
    background: #161b22;
    border: 1px solid rgba(48, 54, 61, 0.4);
    cursor: pointer;
    position: relative;
    transition: transform 0.12s ease;
  }

  .cell.future {
    visibility: hidden;
  }

  .cell:hover {
    transform: scale(1.5);
    z-index: 2;
    outline: 2px solid #58a6ff;
    border-radius: 3px;
  }

  .cell[data-level="0"] { background: #161b22; border-color: rgba(48, 54, 61, 0.4); }
  .cell[data-level="1"] { background: #0e4429; border-color: rgba(14, 68, 41, 0.6); }
  .cell[data-level="2"] { background: #006d32; border-color: rgba(0, 109, 50, 0.6); }
  .cell[data-level="3"] { background: #26a641; border-color: rgba(38, 166, 65, 0.6); }
  .cell[data-level="4"] { background: #39d353; border-color: rgba(57, 211, 83, 0.6); }

  /* Tooltip */
  .tooltip {
    display: none;
    position: fixed;
    pointer-events: none;
    background: #21262d;
    border: 1px solid #30363d;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 12px;
    color: #c9d1d9;
    z-index: 1000;
    white-space: nowrap;
    box-shadow: 0 8px 24px rgba(0,0,0,.4);
  }

  .tooltip strong {
    color: #e6edf3;
  }

  /* Legend */
  .legend {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
    margin-top: 14px;
    font-size: 11px;
    color: #8b949e;
  }

  .legend .cell { width: 12px; height: 12px; cursor: default; }
  .legend .cell:hover { transform: none; outline: none; }
</style>
</head>
<body>

<div class="container">
  <div class="header">
    <h2>📊 提交记录</h2>
    <div class="total" id="total-info"></div>
  </div>

  <div class="graph-wrapper">
    <div class="graph-inner">
      <div class="day-labels" id="day-labels"></div>
      <div class="main-grid">
        <div class="month-row" id="month-row"></div>
        <div class="grid" id="grid"></div>
      </div>
    </div>
    <div class="legend">
      <span>少</span>
      <div class="cell" data-level="0"></div>
      <div class="cell" data-level="1"></div>
      <div class="cell" data-level="2"></div>
      <div class="cell" data-level="3"></div>
      <div class="cell" data-level="4"></div>
      <span>多</span>
    </div>
  </div>
</div>

<div class="tooltip" id="tooltip"></div>

<script>
(async function () {
  const DAY_LABELS = ['日', '一', '二', '三', '四', '五', '六'];
  const MONTH_LABELS = ['1月','2月','3月','4月','5月','6月','7月','8月','9月','10月','11月','12月'];
  const MS_PER_DAY = 86400000;

  // ── fetch data ──────────────────────────────────
  const res = await fetch('/json/git-updates.json');
  const raw = await res.json();

  const dataMap = {};
  let totalCommits = 0;
  for (const {date, count} of raw) {
    dataMap[date] = count;
    totalCommits += count;
  }

  document.getElementById('total-info').innerHTML =
    `<strong>${Object.keys(dataMap).length}</strong> 天 · <strong>${totalCommits}</strong> 次提交`;

  // ── date range: last year's today → today ────────
  // round to complete weeks (Sun–Sat), pad one extra week on each side
  const today = new Date();
  const oneYearAgo = new Date(today);
  oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);

  const start = new Date(oneYearAgo);
  start.setDate(start.getDate() - start.getDay() - 7); // back to previous Sunday, then one more week
  const end = new Date(today);
  end.setDate(end.getDate() + (6 - end.getDay())); // forward to Saturday

  const totalDays = Math.floor((end - start) / MS_PER_DAY) + 1;
  const weeks = Math.ceil(totalDays / 7);

  // ── level from count ───────────────────────────
  function getLevel(count) {
    if (!count || count === 0) return 0;
    if (count <= 1) return 1;
    if (count <= 3) return 2;
    if (count <= 6) return 3;
    return 4;
  }

  // ── format date ─────────────────────────────────
  function fmtDate(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  // ── build day labels ────────────────────────────
  const dl = document.getElementById('day-labels');
  for (let r = 0; r < 7; r++) {
    const s = document.createElement('span');
    s.textContent = DAY_LABELS[r];
    // GitHub hides Tue/Thu/Sun labels by default
    if (r === 0 || r === 2 || r === 4) s.classList.add('hidden-label');
    dl.appendChild(s);
  }

  // ── build month row ─────────────────────────────
  const monthRow = document.getElementById('month-row');
  // For each week, check if the first day of that week falls in a new month
  const cellWidthWithGap = 14 + 3; // 14px cell + 3px gap
  // Actually simpler: iterate weeks, track month changes
  let lastMonth = -1;
  const monthPositions = []; // {colIndex, label}
  for (let w = 0; w < weeks; w++) {
    const d = new Date(start);
    d.setDate(d.getDate() + w * 7);
    const m = d.getMonth();
    if (m !== lastMonth) {
      monthPositions.push({ col: w, label: MONTH_LABELS[m] });
      lastMonth = m;
    }
  }
  monthRow.style.position = 'relative';
  monthRow.style.width = (weeks * cellWidthWithGap - 3) + 'px';
  for (const {col, label} of monthPositions) {
    const s = document.createElement('span');
    s.textContent = label;
    s.style.left = (col * cellWidthWithGap) + 'px';
    monthRow.appendChild(s);
  }

  // ── build grid ──────────────────────────────────
  const grid = document.getElementById('grid');
  grid.style.gridTemplateColumns = `repeat(${weeks}, 14px)`;
  const tooltip = document.getElementById('tooltip');

  for (let col = 0; col < weeks; col++) {
    for (let row = 0; row < 7; row++) {
      const d = new Date(start);
      d.setDate(d.getDate() + col * 7 + row);

      const key = fmtDate(d);
      // 未来日期不显示数据，但保留空位
      const isFuture = d > today;
      const count = isFuture ? 0 : (dataMap[key] || 0);
      const level = isFuture ? 0 : getLevel(count);

      const cell = document.createElement('div');
      cell.className = 'cell' + (isFuture ? ' future' : '');
      cell.dataset.level = level;
      cell.dataset.date = key;
      cell.dataset.count = count;

      // tooltips
      cell.addEventListener('mouseenter', (e) => {
        const txt = isFuture
          ? `${key}`
          : (count > 0
            ? `<strong>${count} 次提交</strong> · ${key}`
            : `无提交 · ${key}`);
        tooltip.innerHTML = txt;
        tooltip.style.display = 'block';
      });
      cell.addEventListener('mousemove', (e) => {
        tooltip.style.left = (e.clientX + 12) + 'px';
        tooltip.style.top  = (e.clientY - 36) + 'px';
      });
      cell.addEventListener('mouseleave', () => {
        tooltip.style.display = 'none';
      });

      grid.appendChild(cell);
    }
  }
})();
</script>

</body>
</html>
