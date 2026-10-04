<?php

namespace app\controller;

use app\BaseController;

/**
 * 运行环境。
 *
 * 页面是 public/app/settings.html 里的「PaaS环境」面板：静态页自己取这里的接口，
 * 所以这边只有数据，没有 view()。纯读，没有保存。
 *
 * 这里只给数据库的类型和版本，连接地址那些在 Database 那个控制器里。
 * 服务器上的绝对路径一概不回 —— 面板登录后就能看，没必要把这些也抖出来。
 */
class Env extends BaseController
{
    /**
     * GET /env/load
     */
    public function load()
    {
        get_current_user_id();

        return die_json(data: [
            'os'            => trim(php_uname('s') . ' ' . php_uname('r') . ' (' . php_uname('m') . ')'),
            // nginx 下是 nginx/1.24.0，php -S 下是 PHP x.y.z Development Server
            'server'        => (string) ($_SERVER['SERVER_SOFTWARE'] ?? ''),
            'php'           => PHP_VERSION,
            // fpm-fcgi / apache2handler / cli-server
            'sapi'          => PHP_SAPI,
            // 不用 App::VERSION，那个常量已标记废弃，官方让走 version()
            'framework'     => 'ThinkPHP ' . $this->app->version(),
            'database'      => db_info()['label'],
            'timezone'      => date_default_timezone_get(),
            'time'          => date('Y-m-d H:i:s'),

            // 这几个是 ini 的原值，-1 / 0 在 PHP 里是「不限」，翻成中文再给前端
            'memory_limit'  => $this->iniLimit('memory_limit'),
            'upload_max'    => (string) ini_get('upload_max_filesize'),
            'post_max'      => (string) ini_get('post_max_size'),
            'max_execution' => $this->iniLimit('max_execution_time'),
        ]);
    }

    /** 取一个 ini 值，-1 / 0 这种「不限」的写法翻成中文 */
    private function iniLimit(string $key): string
    {
        $value = (string) ini_get($key);

        return ($value === '-1' || $value === '0') ? '不限' : $value;
    }
}
