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
    max-width: 1240px;
  }

  /* 左侧窄栏 + 右侧主区 */
  .layout {
    display: flex;
    align-items: flex-start;
    gap: 16px;
  }

  /* 右侧内容列：方格图和提交详情同宽同起点，纵向排列 */
  .content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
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

  /* 左侧仓库窄栏 */
  .repo-panel {
    flex: none;
    width: 190px;
    border: 1px solid #30363d;
    border-radius: 8px;
    padding: 14px 16px;
    background: #161b22;
  }

  .repo-panel h3 {
    font-size: 13px;
    font-weight: 600;
    color: #e6edf3;
  }

  .repo-panel .repo-total {
    display: block;
    margin-top: 3px;
    font-size: 11px;
    color: #58a6ff;
  }

  .repo-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    margin-top: 10px;
  }

  /* 窄栏里一行放不下名字和统计，改为上下堆叠 */
  .repo-item {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 9px 0;
    border-bottom: 1px solid #21262d;
  }

  .repo-item:first-child {
    padding-top: 0;
  }

  .repo-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }

  .repo-name {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    color: #e6edf3;
    word-break: break-all;
  }

  /* 状态圆点：绿=正常，红=读取失败 */
  .repo-dot {
    flex: none;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #3fb950;
  }

  .repo-item.error .repo-dot {
    background: #f85149;
  }

  .repo-meta {
    padding-left: 14px;  /* 与仓库名对齐，避开圆点 */
    font-size: 10px;
    line-height: 1.5;
    color: #8b949e;
  }

  .repo-item.error .repo-meta {
    color: #f85149;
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

  .cell.selected {
    transform: scale(1.3);
    z-index: 3;
    outline: 2px solid #58a6ff;
  }

  /* Day detail panel */
  .day-panel {
    border: 1px solid #30363d;
    border-radius: 8px;
    padding: 16px 24px;
    background: #161b22;
  }

  .day-panel h3 {
    font-size: 15px;
    font-weight: 600;
    color: #e6edf3;
    margin-bottom: 12px;
  }

  .day-panel h3 .day-count {
    font-size: 12px;
    font-weight: 400;
    color: #58a6ff;
    margin-left: 8px;
  }

  .day-status {
    font-size: 13px;
    color: #8b949e;
    padding: 4px 0;
  }

  .day-status.error { color: #f85149; }

  .commit-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .commit-item {
    padding: 10px 12px;
    background: #0d1117;
    border: 1px solid #30363d;
    border-radius: 6px;
    cursor: pointer;
    transition: border-color .12s ease;
  }

  .commit-item:hover {
    border-color: #58a6ff;
  }

  .commit-subject {
    font-size: 13px;
    color: #e6edf3;
    margin-bottom: 4px;
    word-break: break-word;
  }

  .commit-meta {
    font-size: 11px;
    color: #8b949e;
  }

  .commit-repo {
    display: inline-block;
    padding: 1px 7px;
    margin-right: 6px;
    border-radius: 999px;
    background: rgba(31, 111, 235, .2);
    border: 1px solid rgba(31, 111, 235, .4);
    color: #58a6ff;
    font-size: 10px;
  }

  .commit-meta code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: #58a6ff;
  }

  /* ── 提交内容模态框 ───────────────────────────── */
  .modal-mask {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: rgba(1, 4, 9, .8);
  }

  .modal {
    width: 100%;
    max-width: 900px;
    max-height: 100%;
    display: flex;
    flex-direction: column;
    background: #161b22;
    border: 1px solid #30363d;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 16px 48px rgba(0, 0, 0, .5);
  }

  .modal-head {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    padding: 16px 20px 12px;
  }

  .modal-head h3 {
    flex: 1;
    font-size: 14px;
    font-weight: 600;
    color: #e6edf3;
    word-break: break-word;
  }

  .modal-close {
    flex: none;
    padding: 2px 4px;
    background: none;
    border: none;
    color: #8b949e;
    font-size: 15px;
    line-height: 1;
    cursor: pointer;
  }

  .modal-close:hover { color: #e6edf3; }

  .modal-meta {
    padding: 0 20px 12px;
    font-size: 11px;
    color: #8b949e;
    border-bottom: 1px solid #30363d;
  }

  .modal-meta code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: #58a6ff;
  }

  .modal-body {
    overflow-y: auto;
    padding: 16px 20px 20px;
  }

  /* diff */
  .diff-file {
    border: 1px solid #30363d;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 12px;
  }

  .diff-file:last-child { margin-bottom: 0; }

  .diff-file-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 12px;
    background: #1c2128;
    font-size: 12px;
  }

  .diff-file-path {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: #e6edf3;
    word-break: break-all;
  }

  .diff-file-stat { flex: none; font-size: 11px; }
  .diff-file-stat .add { color: #3fb950; }
  .diff-file-stat .del { color: #f85149; }

  .diff-body {
    background: #0d1117;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11px;
    line-height: 1.55;
    overflow-x: auto;
  }

  .diff-line {
    white-space: pre;
    padding: 0 12px;
    color: #8b949e;
  }

  .diff-line.add { background: rgba(63, 185, 80, .15); color: #7ee787; }
  .diff-line.del { background: rgba(248, 81, 73, .15); color: #ffa198; }
  .diff-line.hunk { background: rgba(56, 139, 253, .12); color: #79c0ff; }

  .diff-note {
    padding: 8px 12px;
    font-size: 11px;
    color: #8b949e;
  }

  .diff-note.error { color: #f85149; }
</style>
</head>
<body>

<div class="container">
  <div class="header">
    <h2>📊 提交记录</h2>
    <div class="total" id="total-info"></div>
  </div>

  <div class="layout">
    <div class="repo-panel" id="repo-panel" style="display:none">
      <h3>📦 跟踪的仓库</h3>
      <span class="repo-total" id="repo-total"></span>
      <ul class="repo-list" id="repo-list"></ul>
    </div>

    <div class="content">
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

      <div class="day-panel" id="day-panel">
        <h3>提交详情</h3>
        <div class="day-status">👆 点击某一天的格子，查看当天的更新记录</div>
      </div>
    </div>
  </div>
</div>

<div class="tooltip" id="tooltip"></div>

<div class="modal-mask" id="commit-modal" style="display:none">
  <div class="modal">
    <div class="modal-head">
      <h3 id="modal-subject"></h3>
      <button class="modal-close" id="modal-close" title="关闭 (Esc)">✕</button>
    </div>
    <div class="modal-meta" id="modal-meta"></div>
    <div class="modal-body" id="modal-body"></div>
  </div>
</div>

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
  const panel = document.getElementById('day-panel');
  let selectedCell = null;

  // ── 当天提交详情 ─────────────────────────────────
  function esc(s) {
    return String(s).replace(/[&<>"']/g,
      c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  // ── 提交内容模态框 ───────────────────────────────
  const modal = document.getElementById('commit-modal');
  const $subject = document.getElementById('modal-subject');
  const $meta = document.getElementById('modal-meta');
  const $body = document.getElementById('modal-body');

  function closeModal() {
    modal.style.display = 'none';
  }

  document.getElementById('modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  function renderDiff(files) {
    if (!files.length) return '<div class="diff-note">这次提交没有文件改动</div>';

    return files.map(f => {
      const head = `<div class="diff-file-head">
          <span class="diff-file-path">${esc(f.path)}</span>
          <span class="diff-file-stat">${f.binary
            ? '二进制文件'
            : `<span class="add">+${f.additions}</span> <span class="del">-${f.deletions}</span>`}</span>
        </div>`;

      if (f.binary) return `<div class="diff-file">${head}</div>`;

      // 逐行染色：@@ 是分节头，+ 新增，- 删除，其余是上下文
      const lines = f.patch.split('\n').map(line => {
        const cls = line.startsWith('@@') ? 'hunk'
          : line.startsWith('+') ? 'add'
          : line.startsWith('-') ? 'del'
          : 'ctx';
        return `<div class="diff-line ${cls}">${esc(line) || '&nbsp;'}</div>`;
      }).join('');

      return `<div class="diff-file">${head}<div class="diff-body">${lines}</div></div>`;
    }).join('');
  }

  async function openCommit(c) {
    modal.style.display = 'flex';
    $subject.textContent = c.subject || '(无主题)';
    $meta.innerHTML = `<code>${esc(c.hash)}</code> · ${esc(c.author)} · ${esc(c.date.slice(11))}`;
    $body.innerHTML = '<div class="diff-note">加载中…</div>';

    try {
      const res = await fetch('/workspace/commit?repo=' + encodeURIComponent(c.repo)
        + '&hash=' + encodeURIComponent(c.hash));
      const json = await res.json();
      if (json.code !== 200) throw new Error(json.msg || '加载失败');

      const d = json.data;
      $subject.textContent = d.subject || '(无主题)';
      $meta.innerHTML = `<code>${esc(d.short)}</code> · ${esc(d.author)} · ${esc(d.date)} · ${esc(d.repo)}`;
      $body.innerHTML = renderDiff(d.files)
        + (d.truncated ? '<div class="diff-note">⚠ 改动过大，内容已截断</div>' : '');
    } catch (e) {
      $meta.innerHTML = '';
      $body.innerHTML = `<div class="diff-note error">${esc(e.message)}</div>`;
    }
  }

  // ── 仓库面板 ────────────────────────────────────
  (async function renderRepos() {
    try {
      const res = await fetch('/json/repos.json');
      const list = await res.json();
      if (!list.length) return;

      document.getElementById('repo-total').textContent = '共 ' + list.length + ' 个';
      document.getElementById('repo-list').innerHTML = list.map(r => `
        <li class="repo-item${r.ok ? '' : ' error'}">
          <span class="repo-name"><span class="repo-dot"></span>${esc(r.name)}</span>
          <span class="repo-meta">${r.ok
            ? `${r.count} 次提交${r.last ? ' · 最近 ' + esc(r.last) : ''}`
            : '读取失败，详见 runtime 日志'}</span>
        </li>`).join('');

      document.getElementById('repo-panel').style.display = 'block';
    } catch (e) {
      // 拿不到列表就整块隐藏，不占位
    }
  })();

  async function loadDay(date, cell) {
    if (selectedCell) selectedCell.classList.remove('selected');
    selectedCell = cell;
    cell.classList.add('selected');

    panel.innerHTML = `<h3>📅 ${date} 的更新</h3><div class="day-status">加载中…</div>`;
    try {
      const res = await fetch(`/workspace/day?date=${date}`);
      const json = await res.json();
      if (json.code !== 200) throw new Error(json.msg || '加载失败');
      renderCommits(date, json.data || []);
    } catch (e) {
      panel.innerHTML =
        `<h3>📅 ${date} 的更新</h3><div class="day-status error">${esc(e.message)}</div>`;
    }
  }

  function renderCommits(date, commits) {
    if (!commits.length) {
      panel.innerHTML =
        `<h3>📅 ${date} 的更新</h3><div class="day-status">该日没有提交记录</div>`;
      return;
    }
    const items = commits.map(c => `
      <li class="commit-item">
        <div class="commit-subject">${esc(c.subject)}</div>
        <div class="commit-meta"><span class="commit-repo">${esc(c.repo || '')}</span><code>${esc(c.hash)}</code> · ${esc(c.author)} · ${esc(c.date.slice(11))}</div>
      </li>`).join('');
    panel.innerHTML =
      `<h3>📅 ${date} 的更新 <span class="day-count">${commits.length} 条</span></h3>
       <ul class="commit-list">${items}</ul>`;

    // 条目是 innerHTML 生成的，渲染完再挂点击事件
    panel.querySelectorAll('.commit-item').forEach((el, i) => {
      el.addEventListener('click', () => openCommit(commits[i]));
    });
  }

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

      // click → 查看当天更新
      cell.addEventListener('click', () => {
        if (isFuture) return;
        loadDay(key, cell);
      });

      grid.appendChild(cell);
    }
  }
})();
</script>

</body>
</html>
