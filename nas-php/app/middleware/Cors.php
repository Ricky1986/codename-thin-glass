<?php

namespace app\middleware;

/**
 * 跨域头全站就这一处加（BaseController 里那份已经删掉）。
 *
 * 只在 PHP 自己直接对外时才加：线上一台机器上前面是 nginx，它在 server 块里
 * 已经 add_header 了同样一套头。PHP 再加一套，响应里就有两个
 * Access-Control-Allow-Origin，浏览器把它们并成 "*, *"，判 CORS 失败：
 *   The 'Access-Control-Allow-Origin' header contains multiple values '*, *'
 * 没法"检测到 nginx 加过就不加"—— 那是 nginx 出站时加的，PHP 看不到，
 * 只能按 SAPI 判断。
 *
 * php think run 用的是 PHP 内置服务器，SAPI 是 cli-server，它前面没有 nginx，
 * 头必须由这里加，否则 nas-web（另一个端口，算另一个源）跨域调不通。
 */
class Cors
{
  public function handle($request, \Closure $next)
  {
    if (PHP_SAPI === 'cli-server') {
      header('Access-Control-Allow-Origin: *');
      header('Access-Control-Allow-Headers: *');
      header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
      header('Access-Control-Max-Age: 86400');
    }

    if ($request->method() === 'OPTIONS') {
      exit;
    }

    return $next($request);
  }
}
