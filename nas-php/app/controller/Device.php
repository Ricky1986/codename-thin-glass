<?php

namespace app\controller;

use app\BaseController;

class Device extends BaseController
{
  public function index()
  {
    // 站点地址按当前请求算：换 IP、换端口、走域名访问都不用再改代码。
    // 用 domain() 而不是 host()，取的是 scheme://host[:port] 整体；
    // 注意它那个参数名叫 $port 但实际转发给 host($strict)，传 true 会把端口砍掉，
    // 本机跑 8000 时二维码就扫不开了，这里必须用默认值
    $siteUrl = request()->domain();
    // 视图目录已改名 setting（页面标题是「设置」），但控制器和 URL /device 保持不变，
    // 所以这里必须显式指定模板，不能用 view('') 走默认的 device/index
    return view('/setting/index', ['siteUrl' => $siteUrl]);
  }

  function test()
  {

    return view();
  }
}
