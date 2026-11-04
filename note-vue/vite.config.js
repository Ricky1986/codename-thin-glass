import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'

// 打包产物直接输出到 PHP 站点的静态目录，访问 /app/note-vue/ 即可
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // 本地开发时后端的地址；生产环境同源，不需要代理
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://127.0.0.1:8000'

  return {
    // 站点挂在 /app/note-vue/ 这样的子目录下，用相对路径最稳
    base: './',
    plugins: [vue()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      port: 5274,
      proxy: {
        '/note': {
          target: proxyTarget,
          changeOrigin: true,
        },
      },
    },
    build: {
      outDir: '../nas-php/public/app/note-vue',
      emptyOutDir: true,
    },
  }
})
