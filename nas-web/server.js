// nas-web 自己的静态服务器:把本目录当站点根发出去,不依赖任何第三方包。
// 用法:node server.js(或 npm start)。端口用环境变量 PORT 改,默认 8090。
const http = require('http');
const fs = require('fs');
const path = require('path');

const ROOT = __dirname;
const PORT = Number(process.env.PORT) || 8090;

// 够发这一个站就行;表里没有的扩展名按 application/octet-stream 走
const TYPES = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.txt': 'text/plain; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.gif': 'image/gif',
  '.webp': 'image/webp',
  '.ico': 'image/x-icon',
  '.ttf': 'font/ttf',
  '.woff': 'font/woff',
  '.woff2': 'font/woff2',
  '.mp3': 'audio/mpeg',
  '.mp4': 'video/mp4'
};

function fail(res, code, text) {
  res.writeHead(code, { 'Content-Type': 'text/plain; charset=utf-8' });
  res.end(text);
}

http.createServer(function(req, res) {
  if (req.method !== 'GET' && req.method !== 'HEAD') return fail(res, 405, 'Method Not Allowed');

  // 查询串不参与定位;%xx 解不开的那串当 400。
  // url.pathname 是编码过的原文(301 那处要拿它拼 Location),下面解码出来的
  // pathname 才是拿去拼文件路径的。
  var url, pathname;
  try {
    url = new URL(req.url, 'http://localhost');
    pathname = decodeURIComponent(url.pathname);
  } catch (e) {
    return fail(res, 400, 'Bad Request');
  }

  // 带结尾 / 的目录落到它的 index.html,于是 / 和 /login/ 都能直接开。
  // 不带 / 的那种(如 /login)由下面 stat 出来的 301 补上,再走回这里。
  if (pathname.endsWith('/')) pathname += 'index.html';

  var file = path.join(ROOT, pathname);
  // 拦 ../ 爬出站点根:path.join 会把 .. 正常化掉,正常化之后必须还在 ROOT 底下
  // (Windows 上解码出来的反斜杠也会被 path.join 当分隔符,一并挡在这条后面)
  if (file !== ROOT && !file.startsWith(ROOT + path.sep)) return fail(res, 403, 'Forbidden');

  fs.stat(file, function(err, st) {
    // 是目录、地址却没带结尾的 / :301 让它带上,浏览器自己再来一趟。
    // nginx/Apache 就是这么干的。
    // 不能直接在这儿发 index.html —— 浏览器会拿地址栏里那个不带 / 的路径当基准
    // 解析页面里的相对地址,页面里写的 "a.css" 会跑到上一层去,一片 404。
    // 查询串原样带走(url.pathname 没解过码,中文那些字不会被二次编码)
    if (!err && st.isDirectory()) {
      return void res.writeHead(301, { Location: url.pathname + '/' + url.search }).end();
    }

    if (err || !st.isFile()) return fail(res, 404, 'Not Found');

    res.writeHead(200, {
      'Content-Type': TYPES[path.extname(file).toLowerCase()] || 'application/octet-stream',
      'Content-Length': st.size,
      // 页面还在改,别让浏览器留旧的
      'Cache-Control': 'no-cache'
    });
    if (req.method === 'HEAD') return res.end();
    fs.createReadStream(file).pipe(res);
  });
}).listen(PORT, '0.0.0.0', function() {
  console.log('nas-web 已启动: http://localhost:' + PORT + '/');
});
