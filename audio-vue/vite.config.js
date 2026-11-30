import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'

// 打包产物直接输出到前端站点的静态目录，访问 /app/audio/ 即可
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // 本地开发时后端的地址；生产环境同源，不需要代理
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://127.0.0.1:8000'

  return {
    // 站点挂在 /app/audio/ 这样的子目录下，用相对路径最稳
    base: './',
    plugins: [vue()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      port: 5304,
      proxy: {
        // 和线上 nginx 一致：/api/music/list -> http://backend/music/list
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
          rewrite: (path) => path.replace(/^\/api/, ''),
        },
      },
    },
    build: {
      outDir: '../nas-web/app/audio',
      emptyOutDir: true,
    },
  }
})
