<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Index extends BaseController
{
    public function index()
    {
        // 未登录则跳转到登录页
        $header = request()->header('Authorization');
        $token  = trim(str_ireplace('Bearer ', '', $header ?: ''));
        $row    = $token ? Db::name('vb_access_token')->where('access_token', $token)->find() : null;

        if (!$row) {
            return redirect('/login');
        }

        return view();
    }

    public function hello($name = 'ThinkPHP8')
    {
        return 'hello,' . $name;
    }
}
