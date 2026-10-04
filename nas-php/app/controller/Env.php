<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 运行环境。
 *
 * 页面是 public/app/settings.html 里的「PaaS环境」面板：静态页自己取这里的接口，
 * 所以这边只有数据，没有 view()。纯读，没有保存。
 *
 * 只回环境本身的样子，不回数据库主机名/库名，也不回服务器上的绝对路径 ——
 * 面板登录后就能看，没必要把这些一起抖出来。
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
            'database'      => $this->database(),
            'timezone'      => date_default_timezone_get(),
            'time'          => date('Y-m-d H:i:s'),

            // 这几个是 ini 的原值，-1 / 0 在 PHP 里是「不限」，翻成中文再给前端
            'memory_limit'  => $this->iniLimit('memory_limit'),
            'upload_max'    => (string) ini_get('upload_max_filesize'),
            'post_max'      => (string) ini_get('post_max_size'),
            'max_execution' => $this->iniLimit('max_execution_time'),
        ]);
    }

    /**
     * 数据库类型 + 版本。
     *
     * 连不上也得让整页出得来，所以这里不可能抛出去 —— 一个字段取不到，
     * 不该把整个面板变成一片空白。
     */
    private function database(): string
    {
        // 驱动名从连接配置读而不是写死，改了 .env 这里跟着变。
        // 必须走 connect()：直接调 Db::getConfig() 在连接建起来之前读到的是空数组，
        // 会一路落到默认值上，等于写死
        try {
            $driver = strtolower((string) Db::connect()->getConfig('type'));
        } catch (\Throwable) {
            return '连接异常';
        }

        if ($driver === '') {
            return '未知';
        }

        $label = $driver === 'mysql' ? 'MySQL' : $driver;

        // version() 是 MySQL 的语法，换成别的库这条就不该发
        if ($driver !== 'mysql') {
            return $label;
        }

        try {
            $row = Db::query('select version() as v');
        } catch (\Throwable) {
            return $label . '（连接异常）';
        }

        $version = (string) ($row[0]['v'] ?? '');

        return $version === '' ? $label : $label . ' ' . $version;
    }

    /** 取一个 ini 值，-1 / 0 这种「不限」的写法翻成中文 */
    private function iniLimit(string $key): string
    {
        $value = (string) ini_get($key);

        return ($value === '-1' || $value === '0') ? '不限' : $value;
    }
}
