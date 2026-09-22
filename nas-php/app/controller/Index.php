<?php

namespace app\controller;

use app\BaseController;

class Index extends BaseController
{
    public function index()
    {
        // 桌面页本身不查库：任务栏站名由前端调 /desktop/loadInstanceName 取，
        // 页面的渲染和数据库解耦，库挂了桌面也照样能开
        return view();
    }

    public function hello($name = 'ThinkPHP8')
    {
        return 'hello,' . $name;
    }
}
