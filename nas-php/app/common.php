<?php

use think\facade\Db;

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


function get_current_user_id(): int
{
    $header = request()->header('Authorization');
    $token = trim(str_ireplace('Bearer ', '', $header ?: ''));
    if (!$token) {
        die_json(401, '未登录，请先登录');
    }
    $row = Db::name('vb_access_token')->where('access_token', $token)->find();
    if (!$row) {
        die_json(401, 'token无效，请重新登录');
    }
    return (int) $row['user_id'];
}


/**
 * 读 vb_option 里某个 key 的 value。
 *
 * key 上没有唯一索引，理论上可能存在重复行，取 id 最小的一行作为权威值；
 * value 是 text 且可为 NULL，统一归一成字符串，免得调用方拿到 null 炸在
 * trim() / json 序列化上。没这行就返回空串，缺省值由调用方定。
 */
function option_value(string $key): string
{
    $row = Db::name('vb_option')
        ->where('key', $key)
        ->order('id', 'asc')
        ->find();

    return $row ? (string) ($row['value'] ?? '') : '';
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