<?php

namespace app\middleware;

class Cors
{
  public function handle($request, \Closure $next)
  {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Max-Age: 86400');

    if ($request->method() === 'OPTIONS') {
      exit;
    }

    return $next($request);
  }
}
