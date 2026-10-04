<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 系统日志。
 *
 * 页面是 public/app/settings.html 里的「系统日志」面板：静态页自己取这里的接口，
 * 所以这边只有数据，没有 view()。纯读，没有保存。
 *
 * 内容来自 vb_system_log，写入在 common.php 的 system_log() 里。那边拼好的就是
 * 「用户X将“某设置”修改为Y」一整句，前端直接原样显示，不再拆字段重排。
 */
class Log extends BaseController
{
    /**
     * 一次最多回多少条。这张表只增不减，全量回去迟早把面板拖垮；
     * 这是给人看的流水，最新的那些才有意义
     */
    private const LIMIT = 100;

    /**
     * GET /log/load
     */
    public function load()
    {
        get_current_user_id();

        $rows = Db::name('vb_system_log')
            ->field('content,create_time')
            ->order('id', 'desc')
            ->limit(self::LIMIT)
            ->select()
            ->toArray();

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'content' => (string) ($row['content'] ?? ''),
                // 库里存的是 unix 时间戳，按和 Env 面板「服务器时间」同一个时区格式化
                'time'    => $row['create_time'] ? date('Y-m-d H:i:s', (int) $row['create_time']) : '',
            ];
        }

        return die_json(data: ['list' => $list]);
    }
}
