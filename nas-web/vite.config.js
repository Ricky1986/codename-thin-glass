import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'

// 前后端分离后的前端站点：桌面页 + 登录页。
// 页面本身是静态的，开发服务器只负责把后端接口代理到 nas-php，避免跨域。
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://127.0.0.1:8000'

  // 前端所有接口都走 /api/*，页面和 static 目录留在前端自己这里。
  // nas-php 的路由本身在根路径（/users/info、/desktop/...），
  // 所以转发时把 /api 这一层去掉。
  const proxy = {
    '/api': {
      target: proxyTarget,
      changeOrigin: true,
      rewrite: function (path) { return path.replace(/^\/api/, '') },
    },
  }

  return {
    // 产物要能挂在任意子目录下
    base: './',
    server: {
      port: 5175,
      proxy,
    },
    build: {
      outDir: 'dist',
      emptyOutDir: true,
      rollupOptions: {
        input: {
          index: fileURLToPath(new URL('./index.html', import.meta.url)),
          login: fileURLToPath(new URL('./login.html', import.meta.url)),
        },
      },
    },
  }
})
