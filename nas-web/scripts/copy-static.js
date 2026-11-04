// 构建后的静态文件拷贝。
//
// Vite 只会打包 index.html / login.html 引用到的东西；app/ 下的子应用页面
// 是按原地址被 iframe 打开的，不经过打包，所以要原样拷进 dist。
import { copyFileSync, cpSync } from 'node:fs'

cpSync('app', 'dist/app', { recursive: true })
copyFileSync('favicon.png', 'dist/favicon.png')
