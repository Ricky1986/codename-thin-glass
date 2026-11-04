<?php
// 健康检查：/think 是 route/app.php 里的静态路由，不碰数据库。
$context = stream_context_create(['http' => ['timeout' => 3]]);
$body    = @file_get_contents('http://127.0.0.1/think', false, $context);

exit($body === 'hello,ThinkPHP6!' ? 0 : 1);
