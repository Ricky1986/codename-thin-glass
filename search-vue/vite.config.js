import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // 本地开发时后端的地址：默认指向本机 nas-php（php think run 的默认端口）
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://127.0.0.1:8000'

  // 线上挂在 /app/search/ 子目录；路由是 history 模式，base 必须写死这个路径，
  // 用 './' 的话 vue-router 拿不到前缀，首屏匹配不到路由。本地开发仍在根路径。
  const base = mode === 'production' ? '/app/search/' : '/'

  return {
    base,
    plugins: [vue()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      port: 5275,
      proxy: {
        // 和线上 nginx 一致：/api/search/index -> http://backend/search/index
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
          rewrite: (path) => path.replace(/^\/api/, ''),
        },
      },
    },
    build: {
      // 打包产物直接输出到前端站点的静态目录
      outDir: '../nas-web/app/search',
      emptyOutDir: true,
    },
  }
})
