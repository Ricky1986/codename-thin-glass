<!DOCTYPE html>
<html lang="zh">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ClayCMS 量子镀色系统 v3.2</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'SF Mono', 'Menlo', 'Consolas', 'PingFang SC', monospace;
      background: #0a0a0a;
      color: #ccc;
      height: 100vh;
      overflow: hidden;
      user-select: none;
      transition: background 1.2s ease;
    }

    /* ── 全局环境光 ── */
    .ambient-glow {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      pointer-events: none;
      z-index: 0;
      background: radial-gradient(ellipse at 50% 50%, var(--glow-color, transparent) 0%, transparent 70%);
      opacity: 0;
      transition: opacity 1.5s, background 1.5s;
    }
    .ambient-glow.active { opacity: 0.5; }

    /* ── 扫描线 ── */
    .scanlines {
      position: fixed; top: 0; left: 0;
      width: 100%; height: 100%;
      pointer-events: none; z-index: 10;
      background: repeating-linear-gradient(0deg, transparent, transparent 2px, rgba(0,0,0,0.04) 2px, rgba(0,0,0,0.04) 4px);
    }

    .container {
      position: relative;
      z-index: 2;
      max-width: 700px;
      margin: 0 auto;
      padding: 30px 20px;
      height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ── 顶部状态栏 ── */
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 16px;
      background: #111;
      border: 1px solid #222;
      border-radius: 8px;
      font-size: 12px;
      color: #666;
    }
    .status-dot {
      display: inline-block;
      width: 8px; height: 8px;
      border-radius: 50%;
      margin-right: 6px;
      background: #00ff88;
      box-shadow: 0 0 6px #00ff88;
      animation: dotPulse 2s infinite;
    }
    @keyframes dotPulse {
      0%,100% { opacity: 1; } 50% { opacity: 0.3; }
    }
    .status-dot.processing {
      background: #ffaa00;
      box-shadow: 0 0 8px #ffaa00;
      animation: dotBlink 0.3s infinite;
    }
    @keyframes dotBlink {
      0%,100% { opacity: 1; } 50% { opacity: 0; }
    }

    /* ── 主面板 ── */
    .main-panel {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 24px;
    }

    /* ── 外壳状态模拟视图 ── */
    .case-view {
      position: relative;
      width: 340px;
      height: 200px;
      border-radius: 16px;
      overflow: hidden;
      border: 2px solid #2a2a2a;
      background: #111;
      box-shadow: 0 0 40px rgba(0,0,0,0.6);
      transition: border-color 1.2s, box-shadow 1.2s;
    }
    .case-view .label {
      position: absolute;
      top: 8px;
      left: 12px;
      font-size: 10px;
      color: #555;
      letter-spacing: 1px;
      z-index: 2;
    }
    .case-view .reticle {
      position: absolute;
      top: 50%; left: 50%;
      transform: translate(-50%,-50%);
      width: 60px; height: 60px;
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 4px;
      pointer-events: none;
      z-index: 2;
    }
    .case-view .reticle::before,
    .case-view .reticle::after {
      content: '';
      position: absolute;
      background: rgba(255,255,255,0.15);
    }
    .case-view .reticle::before {
      top: 50%; left: -20px; width: 100px; height: 1px;
    }
    .case-view .reticle::after {
      left: 50%; top: -20px; width: 1px; height: 100px;
    }
    .case-surface {
      width: 100%; height: 100%;
      background: var(--case-color, #1a1a2e);
      transition: background 1.2s ease;
      position: relative;
    }
    /* 表面纹理噪点 */
    .case-surface::after {
      content: '';
      position: absolute;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
      background-size: 128px 128px;
      pointer-events: none;
    }
    .specular-highlight {
      position: absolute;
      top: 10%; left: 15%;
      width: 40%; height: 25%;
      background: linear-gradient(135deg, rgba(255,255,255,0.06) 0%, transparent 100%);
      border-radius: 50%;
      pointer-events: none;
      transition: background 1.2s;
    }

    /* ── 信息行 ── */
    .info-row {
      display: flex;
      gap: 24px;
      font-size: 11px;
      color: #555;
    }
    .info-row span {
      color: #888;
    }

    /* ── 日志区 ── */
    .log-area {
      width: 100%;
      max-width: 500px;
      height: 100px;
      background: #0d0d0d;
      border: 1px solid #1a1a1a;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 11px;
      font-family: 'SF Mono', 'Menlo', 'Consolas', monospace;
      overflow-y: auto;
      color: #444;
      line-height: 1.6;
    }
    .log-area .log-line {
      opacity: 0;
      animation: logFadeIn 0.3s forwards;
    }
    @keyframes logFadeIn {
      to { opacity: 1; }
    }
    .log-line.ok { color: #00aa55; }
    .log-line.warn { color: #cc8800; }
    .log-line.info { color: #4488cc; }
    .log-line.highlight { color: #00d4aa; font-weight: bold; }
    .log-line .blink { animation: dotBlink 0.5s infinite; }

    /* ── 按钮区 ── */
    .btn-row {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
      justify-content: center;
    }

    .btn {
      padding: 14px 36px;
      font-size: 16px;
      font-weight: 600;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      letter-spacing: 1px;
      transition: all 0.25s;
      font-family: inherit;
      position: relative;
      overflow: hidden;
    }
    .btn:active { transform: scale(0.94); }
    .btn:disabled {
      opacity: 0.4;
      cursor: not-allowed;
      pointer-events: none;
    }

    .btn-primary {
      background: #1a1a1a;
      color: #00d4aa;
      border: 1px solid #00d4aa44;
      box-shadow: 0 0 24px rgba(0,212,170,0.1);
    }
    .btn-primary:hover:not(:disabled) {
      background: #0f2a25;
      border-color: #00d4aa88;
      box-shadow: 0 0 36px rgba(0,212,170,0.25);
    }

    .btn-secondary {
      background: #1a1a1a;
      color: #888;
      border: 1px solid #333;
    }
    .btn-secondary:hover:not(:disabled) {
      color: #fff;
      border-color: #555;
    }

    /* ── 进度条 ── */
    .progress-wrap {
      width: 100%;
      max-width: 400px;
      display: none;
    }
    .progress-wrap.active {
      display: block;
    }
    .progress-bar {
      height: 4px;
      border-radius: 2px;
      background: #1a1a1a;
      overflow: hidden;
    }
    .progress-fill {
      height: 100%;
      width: 0%;
      background: #00d4aa;
      transition: width 0.1s;
      border-radius: 2px;
    }
    .progress-label {
      font-size: 10px;
      color: #555;
      margin-top: 4px;
      text-align: right;
    }

    /* ── 闪光覆盖层 ── */
    .flash-overlay {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      pointer-events: none;
      z-index: 100;
      opacity: 0;
      transition: opacity 0.08s;
    }
    .flash-overlay.fire {
      opacity: 1;
      transition: opacity 0s;
    }

    /* ── 响应式 ── */
    @media (max-width: 500px) {
      .case-view { width: 280px; height: 160px; }
      .log-area { height: 70px; font-size: 10px; }
      .btn { padding: 12px 24px; font-size: 14px; }
    }
  </style>
</head>
<body id="bodyEl">

  <div class="ambient-glow" id="ambientGlow"></div>
  <div class="scanlines"></div>
  <div class="flash-overlay" id="flashOverlay"></div>

  <div class="container">
    <div class="top-bar">
      <span><span class="status-dot" id="statusDot"></span><span id="statusText">就绪</span></span>
      <span id="colorLabel">当前: 暗夜黑</span>
      <span id="hwInfo">--</span>
    </div>

    <div class="main-panel">
      <!-- 外壳实时视图 -->
      <div class="case-view" id="caseView">
        <div class="label">LIVE — 外壳表面光学采样</div>
        <div class="reticle"></div>
        <div class="case-surface" id="caseSurface">
          <div class="specular-highlight" id="specular"></div>
        </div>
      </div>

      <!-- 硬件信息 -->
      <div class="info-row">
        <span>设备: <span id="devName">检测中...</span></span>
        <span>材质: <span id="matType">铝合金+阳极氧化</span></span>
        <span>镀层: <span id="coatType">第 <span id="coatGen">3</span> 代量子点</span></span>
      </div>

      <!-- 日志 -->
      <div class="log-area" id="logArea">
        <div class="log-line ok">[BOOT] 量子镀色控制器 v3.2 已启动</div>
        <div class="log-line info">[INIT] 正在校准色度计...</div>
        <div class="log-line ok">[INIT] 校准完成，ΔE &lt; 0.3</div>
        <div class="log-line info">[HW] 检测到外壳镀层：兼容</div>
      </div>

      <!-- 进度条 -->
      <div class="progress-wrap" id="progressWrap">
        <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
        <div class="progress-label" id="progressLabel"></div>
      </div>

      <!-- 按钮 -->
      <div class="btn-row">
        <button class="btn btn-primary" id="btnChange">⚡ 注入量子色素</button>
        <button class="btn btn-secondary" id="btnReset">↺ 还原出厂镀层</button>
      </div>
    </div>
  </div>

  <script>
  (() => {
    const bodyEl = document.getElementById('bodyEl');
    const ambientGlow = document.getElementById('ambientGlow');
    const flashOverlay = document.getElementById('flashOverlay');
    const caseView = document.getElementById('caseView');
    const caseSurface = document.getElementById('caseSurface');
    const specular = document.getElementById('specular');
    const logArea = document.getElementById('logArea');
    const progressWrap = document.getElementById('progressWrap');
    const progressFill = document.getElementById('progressFill');
    const progressLabel = document.getElementById('progressLabel');
    const statusDot = document.getElementById('statusDot');
    const statusText = document.getElementById('statusText');
    const colorLabel = document.getElementById('colorLabel');
    const hwInfo = document.getElementById('hwInfo');
    const devName = document.getElementById('devName');
    const matType = document.getElementById('matType');
    const coatGen = document.getElementById('coatGen');
    const btnChange = document.getElementById('btnChange');
    const btnReset = document.getElementById('btnReset');

    let isProcessing = false;
    let currentColorName = '暗夜黑';
    let coatGeneration = 3;

    // ── 颜色方案 ──
    const schemes = [
      { name: '暗夜黑',   hex: '#1a1a2e', glow: '#1a1a2e', border: '#2a2a3e' },
      { name: '极地白',   hex: '#e8e8e8', glow: '#cccccc', border: '#bbbbbb' },
      { name: '法拉利红', hex: '#cc0000', glow: '#ff2020', border: '#ff3333' },
      { name: '赛博蓝',   hex: '#0055cc', glow: '#0066ee', border: '#0077ff' },
      { name: '暗夜紫',   hex: '#6622aa', glow: '#8833dd', border: '#9955ee' },
      { name: '荧光绿',   hex: '#00bb33', glow: '#00dd44', border: '#00ee55' },
      { name: '猛男粉',   hex: '#ee3377', glow: '#ff5599', border: '#ff66aa' },
      { name: '爱马仕橙', hex: '#ee5500', glow: '#ff7711', border: '#ff8833' },
      { name: '液态金',   hex: '#bb9900', glow: '#ddbb00', border: '#eecc22' },
      { name: '蒂芙尼蓝', hex: '#00aaaa', glow: '#00cccc', border: '#33dddd' },
    ];

    let currentIdx = 0;

    // ── 检测设备信息 ──
    function detectDevice() {
      const ua = navigator.userAgent;
      const cores = navigator.hardwareConcurrency || '?';
      const mem = navigator.deviceMemory || '?';

      let name = '未知设备';
      if (ua.includes('Mac')) {
        name = 'Apple Mac';
      } else if (ua.includes('Windows')) {
        name = 'Windows PC';
      } else if (ua.includes('Linux')) {
        name = 'Linux 工作站';
      }

      devName.textContent = `${name} (${cores}核 / ${mem}GB)`;
      hwInfo.textContent = `PID: ${cores}核 | MEM: ${mem}GB`;

      // 假的材质检测
      const materials = ['铝合金+阳极氧化', '镁铝合金+微弧氧化', '钛合金+离子镀', '碳纤维+纳米涂层', '不锈钢+电泳'];
      matType.textContent = materials[Math.floor(Math.random() * materials.length)];
    }

    // ── 日志 ──
    function log(msg, cls = '') {
      const div = document.createElement('div');
      div.className = 'log-line ' + (cls || '');
      div.textContent = msg;
      logArea.appendChild(div);
      logArea.scrollTop = logArea.scrollHeight;

      // 限制日志行数
      while (logArea.children.length > 30) {
        logArea.removeChild(logArea.firstChild);
      }
    }

    // ── 音效 (Web Audio) ──
    function playBeep(freq, duration, type = 'sine', vol = 0.03) {
      try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(vol, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + duration);
      } catch(e) { /* 静默处理 */ }
    }

    function soundSequence() {
      playBeep(800, 0.08, 'square', 0.02);
      setTimeout(() => playBeep(1200, 0.06, 'square', 0.02), 80);
      setTimeout(() => playBeep(1600, 0.1, 'sawtooth', 0.015), 150);
      setTimeout(() => playBeep(2400, 0.15, 'sine', 0.02), 250);
    }

    function soundComplete() {
      playBeep(1200, 0.2, 'sine', 0.04);
      setTimeout(() => playBeep(1600, 0.3, 'sine', 0.05), 150);
    }

    // ── 闪光 ──
    function flash(color) {
      flashOverlay.style.background = color;
      flashOverlay.classList.add('fire');
      setTimeout(() => flashOverlay.classList.remove('fire'), 100);
    }

    // ── 设置状态 ──
    function setProcessing(v) {
      isProcessing = v;
      btnChange.disabled = v;
      btnReset.disabled = v;
      if (v) {
        statusDot.classList.add('processing');
        statusText.textContent = '注入中...';
      } else {
        statusDot.classList.remove('processing');
        statusText.textContent = '就绪';
      }
    }

    // ── 应用颜色 ──
    function applyColor(scheme, instant = false) {
      const dur = instant ? '0s' : '1.2s';

      caseSurface.style.transition = `background ${dur} ease`;
      caseSurface.style.background = scheme.hex;
      caseView.style.transition = `border-color ${dur}, box-shadow ${dur}`;
      caseView.style.borderColor = scheme.border;
      caseView.style.boxShadow = `0 0 60px ${scheme.glow}44`;

      ambientGlow.style.setProperty('--glow-color', scheme.glow);
      ambientGlow.style.transition = `opacity ${dur}, background ${dur}`;
      ambientGlow.classList.add('active');

      bodyEl.style.transition = `background ${dur} ease`;
      bodyEl.style.background = scheme.hex + '11'; // very subtle tint

      colorLabel.textContent = `当前: ${scheme.name}`;
      currentColorName = scheme.name;
      currentIdx = schemes.indexOf(scheme);
    }

    // ── 进度条动画 ──
    function runProgress(duration, steps, cb) {
      return new Promise(resolve => {
        progressWrap.classList.add('active');
        let i = 0;
        const labels = [
          '正在对准量子谐振腔...',
          '激发色素前体分子...',
          '注入纳米镀层粒子...',
          '固化阳极氧化层...',
          '校准表面反射率...',
          '完成 ✓',
        ];
        const interval = setInterval(() => {
          i++;
          const pct = Math.min(100, Math.round((i / steps) * 100));
          progressFill.style.width = pct + '%';
          const li = Math.min(labels.length - 1, Math.floor((i / steps) * labels.length));
          progressLabel.textContent = labels[li] + ` (${pct}%)`;

          if (i >= steps) {
            clearInterval(interval);
            setTimeout(() => {
              progressWrap.classList.remove('active');
              progressFill.style.width = '0%';
              progressLabel.textContent = '';
              resolve();
            }, 200);
          }
        }, duration / steps);
      });
    }

    // ── 主流程：换色 ──
    async function changeColor() {
      if (isProcessing) return;
      setProcessing(true);

      // 选一个不同的颜色
      let nextIdx;
      do {
        nextIdx = Math.floor(Math.random() * schemes.length);
      } while (nextIdx === currentIdx && schemes.length > 1);

      const scheme = schemes[nextIdx];

      coatGeneration++;
      coatGen.textContent = coatGeneration;

      log(`[CMD] 收到换色指令 → ${scheme.name}`, 'highlight');
      log(`[SEQ] 启动第 ${coatGeneration} 代量子点注入序列...`, 'info');

      // 阶段 1: 准备
      await new Promise(r => setTimeout(r, 200));
      log('[CHROMA] 解锁色素注入通道...', 'warn');
      playBeep(400, 0.1, 'square', 0.02);
      await new Promise(r => setTimeout(r, 300));

      // 阶段 2: 进度条
      log('[CHROMA] 正在注入量子色素...', 'info');
      soundSequence();
      await runProgress(1800, 30);

      // 阶段 3: 闪光 + 变色
      log(`[DONE] 外壳镀层已更新 → ${scheme.name}`, 'ok');
      flash(scheme.glow);
      applyColor(scheme);

      // 阶段 4: 振动反馈
      try { navigator.vibrate?.([30, 50, 30]); } catch(e) {}

      soundComplete();
      log(`[SYS] ΔE 色差: ${(Math.random() * 0.5).toFixed(2)} — 合格`, 'ok');
      log('[SYS] 等待下次指令...', 'info');

      setProcessing(false);
    }

    // ── 还原 ──
    async function resetColor() {
      if (isProcessing) return;
      setProcessing(true);

      log('[CMD] 收到还原指令 → 出厂镀层 (暗夜黑)', 'warn');
      log('[SEQ] 启动色素回收序列...', 'info');

      await new Promise(r => setTimeout(r, 300));
      playBeep(600, 0.15, 'triangle', 0.03);
      await runProgress(1200, 20);

      coatGeneration = 3;
      coatGen.textContent = coatGeneration;

      const scheme = schemes[0];
      log('[DONE] 镀层已还原至出厂状态', 'ok');
      flash('#1a1a2e');
      applyColor(scheme);

      try { navigator.vibrate?.([20, 30, 20]); } catch(e) {}
      playBeep(800, 0.3, 'sine', 0.04);
      log('[SYS] 色素回收率: 99.7%', 'ok');

      setProcessing(false);
    }

    // ── 事件绑定 ──
    btnChange.addEventListener('click', changeColor);
    btnReset.addEventListener('click', resetColor);

    // 键盘快捷键: Enter 换色, R 还原
    document.addEventListener('keydown', e => {
      if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
      if (e.key === 'Enter') {
        e.preventDefault();
        changeColor();
      } else if (e.key === 'r' || e.key === 'R') {
        e.preventDefault();
        resetColor();
      }
    });

    // ── 初始化 ──
    detectDevice();
    applyColor(schemes[0], true);
    log('[SYS] 系统就绪，按下按钮或 Enter 键开始换色', 'info');
  })();
  </script>
</body>
</html>
