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


/**
 * 数据库的类型名、版本号和连接是否通。Env 和 Database 两个面板都要用，放这儿共用。
 *
 * 驱动名从连接配置读而不是写死，改了 .env 这里跟着变。必须走 connect()：
 * 直接调 Db::getConfig() 在连接建起来之前读到的是空数组，会一路落到默认值上，等于写死。
 *
 * 这里不抛异常：调用方都是在拼一个展示字段，取不到就显示取不到，
 * 不该让一个字段把整页带崩。
 *
 * @return array{driver:string,type:string,version:string,ok:bool,label:string}
 */
function db_info(): array
{
    try {
        $driver = strtolower((string) Db::connect()->getConfig('type'));
    } catch (\Throwable) {
        $driver = '';
    }

    if ($driver === '') {
        return ['driver' => '', 'type' => '未知', 'version' => '', 'ok' => false, 'label' => '未知'];
    }

    // 只有 MySQL 会显示成 MySQL，别的库照原名
    $type = $driver === 'mysql' ? 'MySQL' : $driver;

    // version() 是 MySQL 的语法，换别的库这条不该发，只探一下通不通
    try {
        $row = Db::query($driver === 'mysql' ? 'select version() as v' : 'select 1');
    } catch (\Throwable) {
        return ['driver' => $driver, 'type' => $type, 'version' => '', 'ok' => false, 'label' => $type . '（连接异常）'];
    }

    $version = $driver === 'mysql' ? (string) ($row[0]['v'] ?? '') : '';

    return [
        'driver'  => $driver,
        'type'    => $type,
        'version' => $version,
        'ok'      => true,
        'label'   => trim($type . ' ' . $version),
    ];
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