import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'

// 打包产物直接输出到前端站点的静态目录，访问 /user/ 即可
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // 本地开发时后端的地址；生产环境同源，不需要代理
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://127.0.0.1:8000'

  // 线上挂在 /user/ 子目录，且有 /user/3 这类深路径：base 写死这个路径，
  // 否则带尾斜杠的 /user/3/ 会把 assets 解析到 /user/3/assets 下。本地开发仍在根路径。
  const base = mode === 'production' ? '/user/' : '/'

  return {
    base,
    plugins: [vue()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      port: 5294,
      proxy: {
        // 和线上 nginx 一致：/api/user/list -> http://backend/user/list
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
          rewrite: (path) => path.replace(/^\/api/, ''),
        },
      },
    },
    build: {
      outDir: '../nas-web/user',
      emptyOutDir: true,
    },
  }
})
