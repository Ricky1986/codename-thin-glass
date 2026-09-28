<?php

namespace app\controller;

use app\BaseController;

// 原来的 index()（渲染一个只写着 "user" 的占位页）已随 view/users/index.tp.php 一并删除，
// /users 这个路由不存在了。chat() 仍然渲染 view/users/chat.tp.php。
class Users extends BaseController
{
  function chat()
  {
    return view();
  }
}
