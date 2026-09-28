<?php

namespace app\controller;

use app\BaseController;

class Device extends BaseController
{
  // 设置页已搬到 public/app/settings.html，一个纯静态文件，不经过这里。
  //
  // 这里只留跳转，兼容遗留链接和存了 /device 的书签：
  //   - Manage::index() 的 redirect('/device#manage')
  //   - public/old_index.html 里的「首页」链接和默认 iframe src
  // hash 不用管：#manage 这类片段由浏览器带过 302，Location 里没写也会继承下来。
  //
  // 页面原先靠 request()->domain() 拿本实例地址（换 IP / 端口 / 域名都不用改代码），
  // 那部分现在由 settings.html 里的 location.origin 顶替，同样是 scheme://host[:port]。
  public function index()
  {
    return redirect('/app/settings.html');
  }

  function test()
  {

    return view();
  }
}
