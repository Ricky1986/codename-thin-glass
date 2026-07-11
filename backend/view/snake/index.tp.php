<!DOCTYPE html>
<html lang="zh">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>贪吃蛇</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: #1a1a2e;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      font-family: 'PingFang SC', 'Microsoft YaHei', sans-serif;
      overflow: hidden;
      user-select: none;
    }

    .game-wrapper {
      text-align: center;
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      color: #eee;
    }

    .score-board {
      font-size: 20px;
      font-weight: bold;
      color: #00d4aa;
    }

    .best-score {
      font-size: 14px;
      color: #aaa;
    }

    .restart-btn {
      background: #00d4aa;
      color: #1a1a2e;
      border: none;
      padding: 8px 24px;
      border-radius: 6px;
      font-size: 15px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.2s;
    }

    .restart-btn:hover {
      background: #00e8bb;
    }

    .restart-btn:active {
      transform: scale(0.96);
    }

    canvas {
      border-radius: 8px;
      box-shadow: 0 0 30px rgba(0, 212, 170, 0.15);
      background: #16213e;
    }

    .controls {
      margin-top: 12px;
      color: #666;
      font-size: 12px;
    }

    .mobile-controls {
      display: none;
      margin-top: 16px;
    }

    .mobile-row {
      display: flex;
      justify-content: center;
      gap: 8px;
      margin-bottom: 8px;
    }

    .mobile-btn {
      width: 60px;
      height: 60px;
      border-radius: 12px;
      border: none;
      background: #16213e;
      color: #00d4aa;
      font-size: 24px;
      cursor: pointer;
      transition: background 0.15s;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .mobile-btn:active {
      background: #0f3460;
    }

    @media (max-width: 768px) {
      .mobile-controls {
        display: block;
      }
    }

    .game-over-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.65);
      justify-content: center;
      align-items: center;
      z-index: 10;
    }

    .game-over-overlay.active {
      display: flex;
    }

    .game-over-box {
      background: #1a1a2e;
      padding: 36px 48px;
      border-radius: 16px;
      text-align: center;
      border: 1px solid #333;
    }

    .game-over-box h2 {
      color: #ff4757;
      font-size: 28px;
      margin-bottom: 8px;
    }

    .game-over-box .final-score {
      color: #eee;
      font-size: 18px;
      margin-bottom: 20px;
    }

    .game-over-box button {
      background: #00d4aa;
      color: #1a1a2e;
      border: none;
      padding: 10px 32px;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
    }

    .game-over-box button:hover {
      background: #00e8bb;
    }
  </style>
</head>

<body>

  <div class="game-wrapper">
    <div class="header">
      <div>
        <div class="score-board">🍎 分数：<span id="score">0</span></div>
        <div class="best-score">🏆 最高：<span id="bestScore">0</span></div>
      </div>
      <button class="restart-btn" id="restartBtn">🔄 重新开始</button>
    </div>

    <canvas id="canvas"></canvas>

    <p class="controls">⬆️⬇️⬅️➡️ 方向键控制 | 空格键暂停</p>

    <div class="mobile-controls">
      <div class="mobile-row">
        <button class="mobile-btn" data-dir="up">⬆️</button>
      </div>
      <div class="mobile-row">
        <button class="mobile-btn" data-dir="left">⬅️</button>
        <button class="mobile-btn" data-dir="down">⬇️</button>
        <button class="mobile-btn" data-dir="right">➡️</button>
      </div>
    </div>
  </div>

  <div class="game-over-overlay" id="gameOverOverlay">
    <div class="game-over-box">
      <h2>游戏结束！</h2>
      <p class="final-score">最终得分：<strong id="finalScore">0</strong></p>
      <button id="playAgainBtn">🔁 再来一局</button>
    </div>
  </div>

  <script>
    (function() {
      const canvas = document.getElementById('canvas');
      const ctx = canvas.getContext('2d');

      // ---- 游戏配置 ----
      const GRID = 20;           // 每格像素
      const COLS = 30;           // 列数
      const ROWS = 25;           // 行数
      const COLORS = {
        bg: '#16213e',
        grid: 'rgba(255,255,255,0.03)',
        snakeHead: '#00d4aa',
        snakeBody: '#009d7f',
        snakeTail: '#006d58',
        food: '#ff6b6b',
        foodGlow: 'rgba(255,107,107,0.4)',
      };

      canvas.width = COLS * GRID;
      canvas.height = ROWS * GRID;

      // ---- 游戏状态 ----
      let snake = [];
      let food = { x: 0, y: 0 };
      let direction = { x: 1, y: 0 };
      let nextDirection = { x: 1, y: 0 };
      let score = 0;
      let bestScore = 0;
      let gameLoop = null;
      let waiting = true;
      let paused = false;
      let gameOver = false;
      let speed = 120;
      let particles = [];

      // 读取最高分
      try {
        bestScore = parseInt(localStorage.getItem('snake_best') || '0');
        document.getElementById('bestScore').textContent = bestScore;
      } catch (e) {}

      // ---- 初始化 ----
      function init() {
        const startX = Math.floor(COLS / 2);
        const startY = Math.floor(ROWS / 2);
        snake = [
          { x: startX, y: startY },
          { x: startX - 1, y: startY },
          { x: startX - 2, y: startY },
        ];
        direction = { x: 1, y: 0 };
        nextDirection = { x: 1, y: 0 };
        score = 0;
        waiting = true;
        paused = false;
        gameOver = false;
        speed = 120;
        particles = [];
        document.getElementById('score').textContent = '0';
        document.getElementById('gameOverOverlay').classList.remove('active');
        spawnFood();
      }

      // ---- 食物生成 ----
      function spawnFood() {
        const occupied = new Set(snake.map(s => `${s.x},${s.y}`));
        const free = [];
        for (let x = 0; x < COLS; x++) {
          for (let y = 0; y < ROWS; y++) {
            if (!occupied.has(`${x},${y}`)) {
              free.push({ x, y });
            }
          }
        }
        if (free.length === 0) {
          // 胜利！
          gameOver = true;
          return;
        }
        food = free[Math.floor(Math.random() * free.length)];
      }

      // ---- 粒子特效 ----
      function spawnParticles(x, y) {
        for (let i = 0; i < 8; i++) {
          particles.push({
            x: x * GRID + GRID / 2,
            y: y * GRID + GRID / 2,
            vx: (Math.random() - 0.5) * 4,
            vy: (Math.random() - 0.5) * 4,
            life: 1,
            decay: 0.03 + Math.random() * 0.04,
            size: 2 + Math.random() * 3,
            color: COLORS.food,
          });
        }
      }

      function updateParticles() {
        for (let i = particles.length - 1; i >= 0; i--) {
          const p = particles[i];
          p.x += p.vx;
          p.y += p.vy;
          p.life -= p.decay;
          if (p.life <= 0) {
            particles.splice(i, 1);
          }
        }
      }

      // ---- 游戏逻辑 ----
      function update() {
        if (paused || gameOver) return;

        direction = { ...nextDirection };

        const head = { x: snake[0].x + direction.x, y: snake[0].y + direction.y };

        // 穿墙：从另一侧出现
        if (head.x < 0) head.x = COLS - 1;
        if (head.x >= COLS) head.x = 0;
        if (head.y < 0) head.y = ROWS - 1;
        if (head.y >= ROWS) head.y = 0;

        // 撞自己检测（不包括尾巴，因为尾巴即将移走）
        for (let i = 0; i < snake.length - 1; i++) {
          if (snake[i].x === head.x && snake[i].y === head.y) {
            endGame();
            return;
          }
        }

        snake.unshift(head);

        // 吃食物判断
        if (head.x === food.x && head.y === food.y) {
          score += 10;
          document.getElementById('score').textContent = score;
          spawnParticles(food.x, food.y);
          spawnFood();
          // 加速
          if (speed > 55) {
            speed -= 2;
            clearInterval(gameLoop);
            gameLoop = setInterval(gameTick, speed);
          }
        } else {
          snake.pop();
        }
      }

      function endGame() {
        gameOver = true;
        clearInterval(gameLoop);
        gameLoop = null;
        document.getElementById('finalScore').textContent = score;
        document.getElementById('gameOverOverlay').classList.add('active');

        if (score > bestScore) {
          bestScore = score;
          document.getElementById('bestScore').textContent = bestScore;
          try {
            localStorage.setItem('snake_best', bestScore);
          } catch (e) {}
        }
      }

      // ---- 渲染 ----
      function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // 背景
        ctx.fillStyle = COLORS.bg;
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // 网格线
        ctx.strokeStyle = COLORS.grid;
        ctx.lineWidth = 0.5;
        for (let x = 0; x <= COLS; x++) {
          ctx.beginPath();
          ctx.moveTo(x * GRID, 0);
          ctx.lineTo(x * GRID, ROWS * GRID);
          ctx.stroke();
        }
        for (let y = 0; y <= ROWS; y++) {
          ctx.beginPath();
          ctx.moveTo(0, y * GRID);
          ctx.lineTo(COLS * GRID, y * GRID);
          ctx.stroke();
        }

        // 食物发光
        const fx = food.x * GRID + GRID / 2;
        const fy = food.y * GRID + GRID / 2;
        const glow = ctx.createRadialGradient(fx, fy, GRID * 0.3, fx, fy, GRID * 1.2);
        glow.addColorStop(0, COLORS.foodGlow);
        glow.addColorStop(1, 'transparent');
        ctx.fillStyle = glow;
        ctx.fillRect(food.x * GRID - GRID, food.y * GRID - GRID, GRID * 3, GRID * 3);

        // 食物
        const foodBounce = Math.sin(Date.now() / 200) * 2;
        ctx.fillStyle = COLORS.food;
        ctx.beginPath();
        ctx.arc(fx, fy + foodBounce, GRID * 0.38, 0, Math.PI * 2);
        ctx.fill();

        // 蛇身
        const len = snake.length;
        for (let i = len - 1; i >= 0; i--) {
          const seg = snake[i];
          const ratio = len === 1 ? 0 : i / (len - 1);

          // 颜色渐变
          const r = Math.floor(0 + ratio * 0);
          const g = Math.floor(212 - ratio * 80);
          const b = Math.floor(170 - ratio * 90);
          ctx.fillStyle = `rgb(${r},${g},${b})`;

          const shrink = ratio * 3;
          const pad = shrink / 2;

          // 圆角矩形
          const rx = seg.x * GRID + pad;
          const ry = seg.y * GRID + pad;
          const rw = GRID - shrink;
          const rh = GRID - shrink;
          const radius = i === 0 ? 6 : i === len - 1 ? 4 : 2;

          ctx.beginPath();
          ctx.moveTo(rx + radius, ry);
          ctx.arcTo(rx + rw, ry, rx + rw, ry + rh, radius);
          ctx.arcTo(rx + rw, ry + rh, rx, ry + rh, radius);
          ctx.arcTo(rx, ry + rh, rx, ry, radius);
          ctx.arcTo(rx, ry, rx + rw, ry, radius);
          ctx.closePath();
          ctx.fill();

          // 蛇头眼睛
          if (i === 0) {
            ctx.fillStyle = '#fff';
            const eyeR = 3;
            const cx = seg.x * GRID + GRID / 2;
            const cy = seg.y * GRID + GRID / 2;
            const ex = direction.x;
            const ey = direction.y;

            if (ex === 0) {
              // 垂直方向
              ctx.beginPath();
              ctx.arc(cx - 4, cy + ey * 3, eyeR, 0, Math.PI * 2);
              ctx.fill();
              ctx.beginPath();
              ctx.arc(cx + 4, cy + ey * 3, eyeR, 0, Math.PI * 2);
              ctx.fill();
            } else {
              // 水平方向
              ctx.beginPath();
              ctx.arc(cx + ex * 3, cy - 4, eyeR, 0, Math.PI * 2);
              ctx.fill();
              ctx.beginPath();
              ctx.arc(cx + ex * 3, cy + 4, eyeR, 0, Math.PI * 2);
              ctx.fill();
            }

            // 瞳孔
            ctx.fillStyle = '#1a1a2e';
            if (ex === 0) {
              ctx.beginPath();
              ctx.arc(cx - 4, cy + ey * 4, 1.5, 0, Math.PI * 2);
              ctx.fill();
              ctx.beginPath();
              ctx.arc(cx + 4, cy + ey * 4, 1.5, 0, Math.PI * 2);
              ctx.fill();
            } else {
              ctx.beginPath();
              ctx.arc(cx + ex * 4, cy - 4, 1.5, 0, Math.PI * 2);
              ctx.fill();
              ctx.beginPath();
              ctx.arc(cx + ex * 4, cy + 4, 1.5, 0, Math.PI * 2);
              ctx.fill();
            }
          }
        }

        // 粒子
        for (const p of particles) {
          ctx.fillStyle = p.color.replace(')', `,${p.life})`).replace('rgb', 'rgba');
          ctx.beginPath();
          ctx.arc(p.x, p.y, p.size * p.life, 0, Math.PI * 2);
          ctx.fill();
        }

        // 等待开始覆盖
        if (waiting && !gameOver) {
          ctx.fillStyle = 'rgba(0,0,0,0.45)';
          ctx.fillRect(0, 0, canvas.width, canvas.height);
          ctx.fillStyle = '#00d4aa';
          ctx.font = 'bold 24px "PingFang SC", "Microsoft YaHei", sans-serif';
          ctx.textAlign = 'center';
          ctx.fillText('按方向键开始', canvas.width / 2, canvas.height / 2 - 6);
          ctx.textAlign = 'start';
        }

        // 暂停覆盖
        if (paused && !waiting && !gameOver) {
          ctx.fillStyle = 'rgba(0,0,0,0.5)';
          ctx.fillRect(0, 0, canvas.width, canvas.height);
          ctx.fillStyle = '#fff';
          ctx.font = '28px "PingFang SC", "Microsoft YaHei", sans-serif';
          ctx.textAlign = 'center';
          ctx.fillText('⏸️ 已暂停', canvas.width / 2, canvas.height / 2);
          ctx.textAlign = 'start';
        }
      }

      function gameTick() {
        if (!waiting) {
          update();
          updateParticles();
        }
        draw();
      }

      // ---- 开始游戏 ----
      function startGame() {
        if (waiting) {
          waiting = false;
        }
      }

      // ---- 键盘控制 ----
      document.addEventListener('keydown', function(e) {
        if (e.code === 'Space') {
          e.preventDefault();
          if (gameOver) return;
          if (waiting) return;
          paused = !paused;
          return;
        }

        if (gameOver) return;
        if (paused && !waiting) return;

        // 首次按方向键开始游戏
        if (waiting) {
          startGame();
        }

        switch (e.key) {
          case 'ArrowUp':
          case 'w':
          case 'W':
            e.preventDefault();
            if (direction.y !== 1) {
              nextDirection = { x: 0, y: -1 };
            }
            break;
          case 'ArrowDown':
          case 's':
          case 'S':
            e.preventDefault();
            if (direction.y !== -1) {
              nextDirection = { x: 0, y: 1 };
            }
            break;
          case 'ArrowLeft':
          case 'a':
          case 'A':
            e.preventDefault();
            if (direction.x !== 1) {
              nextDirection = { x: -1, y: 0 };
            }
            break;
          case 'ArrowRight':
          case 'd':
          case 'D':
            e.preventDefault();
            if (direction.x !== -1) {
              nextDirection = { x: 1, y: 0 };
            }
            break;
        }
      });

      // ---- 触屏控制 ----
      document.querySelectorAll('.mobile-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
          if (gameOver) return;
          if (paused && !waiting) return;

          // 首次点击开始游戏
          if (waiting) {
            startGame();
          }

          const dir = this.dataset.dir;
          switch (dir) {
            case 'up':
              if (direction.y !== 1) nextDirection = { x: 0, y: -1 };
              break;
            case 'down':
              if (direction.y !== -1) nextDirection = { x: 0, y: 1 };
              break;
            case 'left':
              if (direction.x !== 1) nextDirection = { x: -1, y: 0 };
              break;
            case 'right':
              if (direction.x !== -1) nextDirection = { x: 1, y: 0 };
              break;
          }
        });
      });

      // ---- 按键 ----
      document.getElementById('restartBtn').addEventListener('click', restart);
      document.getElementById('playAgainBtn').addEventListener('click', restart);

      function restart() {
        clearInterval(gameLoop);
        init();
        gameLoop = setInterval(gameTick, speed);
      }

      // ---- 开始游戏 ----
      init();
      gameLoop = setInterval(gameTick, speed);
    })();
  </script>
</body>
</html>
