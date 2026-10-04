<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 数据库连接信息。
 *
 * 页面是 public/app/settings.html 里的「数据库」面板：静态页自己取这里的接口，
 * 所以这边只有数据，没有 view()。纯读，没有保存。
 *
 * 密码不在这份数据里。下面是一项一项挑出来的，不是把连接配置整个丢出去 ——
 * 配置数组里就躺着 password，将来配置项变多也不至于顺手跟着漏。
 */
class Database extends BaseController
{
    /** 输出的键名 => 连接配置里的键名。没列在这里的，一个都不回 */
    private const FIELDS = [
        'host'    => 'hostname',
        'port'    => 'hostport',
        'name'    => 'database',
        'user'    => 'username',
        'charset' => 'charset',
        'prefix'  => 'prefix',
    ];

    /**
     * GET /database/load
     */
    public function load()
    {
        get_current_user_id();

        $db     = db_info();
        $config = $this->connectionConfig();

        $data = [
            'status'  => $db['ok'] ? '正常' : '连接异常',
            'type'    => $db['type'],
            'version' => $db['version'],
        ];

        foreach (self::FIELDS as $key => $from) {
            $value = $config[$from] ?? '';
            // 配错了类型（数组之类）在模板里没法显示，一律当空
            $data[$key] = is_scalar($value) ? (string) $value : '';
        }

        // 前缀配成空串是「没配前缀」，不是「没读到」，写个「无」比让前端显示占位符清楚
        if ($data['prefix'] === '') {
            $data['prefix'] = '无';
        }

        return die_json(data: $data);
    }

    /**
     * 当前连接的完整配置。取不到给空数组，让上面每个字段各自落空，
     * 而不是把整个接口打挂 —— 那几项只是展示用的
     */
    private function connectionConfig(): array
    {
        try {
            return (array) Db::connect()->getConfig();
        } catch (\Throwable) {
            return [];
        }
    }
}
