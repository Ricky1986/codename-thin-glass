<?php

namespace app\controller;

use app\BaseController;

class Device extends BaseController
{
  public function index()
  {
    $siteUrl = "http://192.168.31.157:8000";
    // 视图目录已改名 setting（页面标题是「设置」），但控制器和 URL /device 保持不变，
    // 所以这里必须显式指定模板，不能用 view('') 走默认的 device/index
    return view('/setting/index', ['siteUrl' => $siteUrl]);
  }

  function test()
  {

    return view();
  }
}
