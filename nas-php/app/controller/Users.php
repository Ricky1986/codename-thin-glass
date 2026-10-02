<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

// 原来的 index()（渲染一个只写着 "user" 的占位页）已随 view/users/index.tp.php 一并删除，
// /users 这个路由不存在了。
// chat() 渲染的 view/users/chat.tp.php 也已经删掉，页面搬去了 public/app/members.html，
// 这个 action 只剩个壳（调用会报模板不存在），等确认没人再访问 /users/chat 就可以删。
class Users extends BaseController
{
  function chat()
  {
    return view();
  }

  /**
   * GET /users/members
   * 全员列表，供 public/app/members.html 渲染。
   *
   * 白名单取列，不用 select *：vb_user 上有 sms_password / mobile，
   * 一个是验证码、一个是手机号，都不是该发到每个登录用户浏览器里的东西。
   * 展示名 = alias_name（登录接口返回的就是它），没设过才退回 name。
   */
  function members()
  {
    get_current_user_id();

    $users = Db::name('vb_user')
      ->field('id,alias_name,name')
      ->order('id', 'asc')
      ->select()
      ->toArray();

    die_json(200, 'success', $users);
  }
}
