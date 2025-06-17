<?php
// 应用公共文件

function die_json($code = 200, $msg = 'success', $data = null)
{
  header('Content-Type: application/json');

  $return = [
    'code' => $code,
    'msg' => $msg,
    'data' => $data
  ];

  die(json_encode($return));
}


function safe($func, $maxTryTime = 10)
{
  $tryTime = 0;
  $res['__error'] = true;

  while ($res['__error'] & $tryTime < $maxTryTime) {
    try {
      $tryTime++;
      $data = $func();

      return $data;
    } catch (Exception $e) {
      $res['__error'] = true;
    }
  }

  $res['__try_time'] = $tryTime;
  return $res;
}