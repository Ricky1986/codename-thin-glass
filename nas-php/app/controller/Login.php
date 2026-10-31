<?php

namespace app\controller;

use app\BaseController;
use app\service\AliyunSms;
use think\facade\Db;
use think\facade\Log;

class Login extends BaseController
{

  // 白名单在 common.php 的 is_allowed_login_mobile()，发短信那一步也共用同一份

  function doLogin()
  {
    $mobile = input('param.mobile');

    if (empty($mobile)) {
      die_json(code: 400, msg: '手机号不能为空');
    }

    if (!is_allowed_login_mobile($mobile)) {
      die_json(code: 403, msg: '该手机号暂不允许登录');
    }

    // 没配短信就发不出去，早点说清楚，别让用户等一条永远不会到的验证码
    if (!AliyunSms::configured()) {
      die_json(code: 500, msg: '短信服务未配置，请联系管理员');
    }

    $user = Db::name('vb_user')
      ->where('mobile', $mobile)
      ->find();

    if (!$user) {
      // 用户不存在，新增
      $userId = Db::name('vb_user')
        ->insertGetId([
          'mobile' => $mobile,
        ]);
      $user = Db::name('vb_user')->where('id', $userId)->find();
    }

    // 生成4位随机数字验证码
    $smsPassword = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

    // 验证码存在 vb_user_sms_password，一个用户一行，没有就插一条
    $sms = Db::name('vb_user_sms_password')
      ->where('user_id', $user['id'])
      ->find();

    if ($sms) {
      Db::name('vb_user_sms_password')
        ->where('id', $sms['id'])
        ->update([
          'sms_password' => $smsPassword,
          'create_time' => time(),
        ]);
    } else {
      Db::name('vb_user_sms_password')
        ->insert([
          'user_id' => $user['id'],
          'sms_password' => $smsPassword,
          'create_time' => time(),
        ]);
    }

    try {
      AliyunSms::send($mobile, $smsPassword);
    } catch (\Throwable $e) {
      // 用 write 而不是 trace：后面马上 die_json，trace 的缓冲日志会跟着请求一起丢掉
      Log::write('login sms send failed: ' . $e->getMessage(), 'error');

      // 没发出去就把码删掉，别留一条用户永远收不到的验证码
      Db::name('vb_user_sms_password')
        ->where('user_id', $user['id'])
        ->delete();

      die_json(code: 500, msg: '验证码发送失败，请稍后再试');
    }

    die_json(code: 200, msg: '验证码已发送', data: [
      'user_id' => $user['id'],
    ]);
  }

  function verifyCode()
  {
    $mobile = input('param.mobile');
    $code = input('param.code');

    if (empty($mobile) || empty($code)) {
      die_json(code: 400, msg: '手机号和验证码不能为空');
    }

    if (!is_allowed_login_mobile($mobile)) {
      die_json(code: 403, msg: '该手机号暂不允许登录');
    }

    $user = Db::name('vb_user')
      ->where('mobile', $mobile)
      ->find();

    if (!$user) {
      die_json(code: 400, msg: '用户不存在');
    }

    $sms = Db::name('vb_user_sms_password')
      ->where('user_id', $user['id'])
      ->find();

    // TODO: 测试用万能验证码，将来删掉
    $isTestCode = ($code === '9527');

    if (!$isTestCode) {
      if (empty($sms['sms_password']) || empty($sms['create_time'])) {
        die_json(code: 400, msg: '请先获取验证码');
      }

      // 验证码有效期 5 分钟
      if (time() - $sms['create_time'] > 300) {
        die_json(code: 400, msg: '验证码已过期，请重新获取');
      }

      if ($sms['sms_password'] !== $code) {
        die_json(code: 400, msg: '验证码错误');
      }

      // 验证成功，清除验证码
      Db::name('vb_user_sms_password')
        ->where('id', $sms['id'])
        ->delete();
    }

    // 生成唯一 access_token
    $accessToken = bin2hex(random_bytes(32));

    Db::name('vb_user_access_token')
      ->insert([
        'access_token' => $accessToken,
        'user_id' => $user['id'],
        'update_at' => time(),
      ]);

    die_json(code: 200, msg: '验证成功', data: [
      'user_id' => $user['id'],
      'access_token' => $accessToken,
      'username' => $user['username'] ?? '',
      'mobile' => $user['mobile'] ?? '',
    ]);
  }

  function login()
  {
    $username = input('param.username');
    $password = input('param.password');

    if ($username === 'ricky' && $password === 'admin888') {
      die_json(200, '登录成功', [
        'username' => $username,
      ]);
    }

    die_json(400, '用户名或密码错误');
  }

  // 登录页已搬到 public/login.html，一个纯静态文件，不经过这里。
  //
  // 只留跳转。之所以不能直接删，是因为 /login 是未登录时的落地地址：
  // 后台首页、笔记、题库、主页展示/编辑页拿到 401 后都往这里跳，
  // old_index.html 的「退出」也是。这些调用点因此一个字都不用改。
  //
  // 注意 doLogin / verifyCode / login 才是接口，不在这里，照常。
  function index()
  {
    return redirect('/login.html');
  }
}
