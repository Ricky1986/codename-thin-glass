<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Login extends BaseController
{

  function doLogin()
  {
    $username = input('param.username');
    $password = input('param.password');

    if (empty($username) || empty($password)) {
      die_json(code: 400, msg: '用户名和密码不能为空');
    }

    $user = Db::name('users')
      ->where('username', $username)
      ->find();

    if (!$user) {
      die_json(code: 400, msg: '用户不存在');
    }

    if (!password_verify($password, $user['password'])) {
      die_json(code: 400, msg: '密码错误');
    }

    // 登录成功，设置 session
    session('user_id', $user['id']);
    session('username', $user['username']);

    die_json(code: 200, msg: '登录成功', data: [
      'user_id' => $user['id'],
      'username' => $user['username'],
    ]);
  }

 
}
