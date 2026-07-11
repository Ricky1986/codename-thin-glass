<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>登录</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      background: #f5f5f5;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }

    .login-box {
      width: 360px;
      padding: 40px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
    }

    .login-box h2 {
      text-align: center;
      margin-bottom: 30px;
      color: #333;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 6px;
      color: #666;
      font-size: 14px;
    }

    .form-group input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
    }

    .form-group input:focus {
      border-color: #4a90d9;
    }

    .btn-login {
      width: 100%;
      padding: 10px;
      background: #4a90d9;
      color: #fff;
      border: none;
      border-radius: 4px;
      font-size: 16px;
      cursor: pointer;
      transition: background 0.2s;
    }

    .btn-login:hover {
      background: #357abd;
    }

    .msg {
      margin-top: 16px;
      text-align: center;
      font-size: 14px;
    }

    .msg.error {
      color: #e74c3c;
    }

    .msg.success {
      color: #27ae60;
    }
  </style>
</head>

<body>
  <div class="login-box">
    <h2>登录</h2>
    <form id="loginForm">
      <div class="form-group">
        <label for="username">用户名</label>
        <input type="text" id="username" name="username" placeholder="请输入用户名" required>
      </div>
      <div class="form-group">
        <label for="password">密码</label>
        <input type="password" id="password" name="password" placeholder="请输入密码" required>
      </div>
      <button type="submit" class="btn-login">登 录</button>
    </form>
    <div id="msg" class="msg"></div>
  </div>

  <script>
    document.getElementById('loginForm').addEventListener('submit', async function (e) {
      e.preventDefault();

      const username = document.getElementById('username').value;
      const password = document.getElementById('password').value;
      const msgEl = document.getElementById('msg');

      msgEl.textContent = '';
      msgEl.className = 'msg';

      try {
        const formData = new URLSearchParams();
        formData.append('username', username);
        formData.append('password', password);

        const res = await fetch('/login/doLogin', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: formData.toString()
        });

        const data = await res.json();

        if (data.code === 200) {
          msgEl.textContent = data.msg;
          msgEl.className = 'msg success';
          setTimeout(() => {
            window.location.href = '/';
          }, 1000);
        } else {
          msgEl.textContent = data.msg;
          msgEl.className = 'msg error';
        }
      } catch (err) {
        msgEl.textContent = '请求失败，请重试';
        msgEl.className = 'msg error';
      }
    });
  </script>
</body>

</html>
