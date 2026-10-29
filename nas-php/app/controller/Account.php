<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 账号系统的注册方式，存在 vb_system_option.account_mode 一行里。
 *
 * 目前只有设置页在读写它，还没有哪段注册逻辑消费这个值。
 */
class Account extends BaseController
{
    private const OPTION_KEY = 'account_mode';

    // 存的是给人看的标签本身，不是内部代号：这个值除了显示没有别的用途，
    // 多一层代号映射只会多一处对不上的地方
    private const MODES = ['开放注册', '邀请制', '禁止新注册'];

    /**
     * GET /account/load
     */
    public function load()
    {
        get_current_user_id();

        return die_json(data: ['mode' => $this->currentMode()]);
    }

    /**
     * POST /account/save
     * Body: { mode: '开放注册' }
     */
    public function save()
    {
        // 显式注册的 Route::post 拦不住 GET：框架按请求方法过滤规则，
        // GET 匹配不到那条 POST 规则就 fall through 到控制器自动映射。
        // 不自己挡的话 GET /account/save?mode=xxx 会写库，理由同 Manage::save
        if (!request()->isPost()) {
            return die_json(code: 405, msg: '该接口仅支持 POST');
        }

        // 未登录 / token 无效会在这里 die_json(401) 终止
        $userId = get_current_user_id();

        $mode = input('param.mode');

        // null = 请求里压根没这个字段，和「传了别的值」分开报
        if ($mode === null) {
            return die_json(code: 400, msg: '缺少参数 mode');
        }
        // mode[]=a 这种数组注入会让下面的 in_array 直接 fatal
        if (!is_string($mode)) {
            return die_json(code: 400, msg: '参数 mode 格式不正确');
        }
        // 白名单：key 名和合法取值都不从请求里取
        if (!in_array($mode, self::MODES, true)) {
            return die_json(code: 400, msg: '不支持的注册方式');
        }

        // 比对的是「页面上显示的那个值」，不是库里原始的值：没配过时 currentMode()
        // 给的是默认的开放注册，用户看到什么就按什么算，他点了同一个值不算改动
        $before = $this->currentMode();

        try {
            $exists = Db::name('vb_system_option')->where('key', self::OPTION_KEY)->find();

            if ($exists) {
                // 用 where('key') 而不是 where('id')：万一表里已有重复行，
                // 这样能把同 key 的所有行一起刷成新值（自愈），同 Manage::save
                Db::name('vb_system_option')->where('key', self::OPTION_KEY)->update(['value' => $mode]);
            } else {
                Db::name('vb_system_option')->insert(['key' => self::OPTION_KEY, 'value' => $mode]);
            }
        } catch (\Throwable $e) {
            trace('account/save failed: ' . $e->getMessage(), 'error');
            // 不回传 getMessage()，可能带表名/字段名
            return die_json(code: 500, msg: '保存失败，请稍后重试');
        }

        // 值没变就不记日志：这条日志的措辞是「修改为」，重复提交同一个值
        // 会往日志里灌一条什么都没改的记录
        if ($before !== $mode) {
            // 标签跟着页面上那行字走，别让日志里出现一个界面上找不到的名字
            system_log($userId, '用户注册方式', $mode);
        }

        return die_json(msg: '已保存', data: ['mode' => $mode]);
    }

    /**
     * 没配过、或者库里存着不认识的值（比如改过枚举）时给「开放注册」，
     * 也就是页面上原来写死的那个默认值
     */
    private function currentMode(): string
    {
        $mode = option_value(self::OPTION_KEY);

        return in_array($mode, self::MODES, true) ? $mode : self::MODES[0];
    }
}
