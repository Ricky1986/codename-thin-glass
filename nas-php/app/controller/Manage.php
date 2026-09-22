<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Manage extends BaseController
{
    // 只允许改这两行。key 名绝不能从请求参数取，
    // 否则等于开放 vb_option 任意行的写入（包括 site_uri / domain 等）
    private const OPTION_KEYS = ['instance_name', 'instance_icon'];
    private const NAME_MAX = 40;
    private const ICON_MAX = 255;

    // 页面已并入设备页的「站点管理」tab，这里只保留跳转，
    // 兼容遗留链接（public/old_index.html）和存了 /manage 的书签
    public function index()
    {
        return redirect('/device#manage');
    }

    /**
     * GET /manage/load
     * 读取站点名称与图标
     */
    public function load()
    {
        get_current_user_id();

        $data = [];
        foreach (self::OPTION_KEYS as $k) {
            // key 上没有唯一索引，理论上可能存在重复行，取 id 最小的一行作为权威值
            $row = Db::name('vb_option')
                ->where('key', $k)
                ->order('id', 'asc')
                ->find();

            // value 是 text 且可为 NULL。不归一成字符串的话 json 里是 null，
            // 前端 v-model 拿到 null，后面的 .trim() 会直接炸
            $data[$k] = $row ? (string) ($row['value'] ?? '') : '';
        }

        return die_json(data: $data);
    }

    /**
     * POST /manage/save
     * Body: { instance_name: 'xxx', instance_icon: '/favicon.png' }
     */
    public function save()
    {
        // 显式注册的 Route::post 拦不住 GET：框架按请求方法过滤规则，
        // GET 匹配不到那条 POST 规则就 fall through 到控制器自动映射，
        // 全框架没有 405 机制。不自己挡的话 GET /manage/save?instance_name=x 会写库
        if (!request()->isPost()) {
            return die_json(code: 405, msg: '该接口仅支持 POST');
        }

        // 未登录 / token 无效会在这里 die_json(401) 终止
        get_current_user_id();

        $raw = [
            'instance_name' => input('param.instance_name'),
            'instance_icon' => input('param.instance_icon'),
        ];

        foreach ($raw as $k => $v) {
            // null = 请求里压根没这个字段，和「传了空串」是两回事。
            // 不区分的话，半个请求会把另一个字段刷空
            if ($v === null) {
                return die_json(code: 400, msg: "缺少参数 {$k}");
            }
            // instance_name[]=a 这种数组注入会让 trim()/mb_strlen() 直接 fatal
            if (!is_string($v)) {
                return die_json(code: 400, msg: "参数 {$k} 格式不正确");
            }
        }

        // 校验抛异常而不是直接 die_json，把归一化结果集中收口
        try {
            $save = [
                'instance_name' => $this->normalizeName($raw['instance_name']),
                'instance_icon' => $this->normalizeIcon($raw['instance_icon']),
            ];
        } catch (\InvalidArgumentException $e) {
            return die_json(code: 400, msg: $e->getMessage());
        }

        try {
            foreach ($save as $k => $v) {
                $exists = Db::name('vb_option')->where('key', $k)->find();

                if ($exists) {
                    // 用 where('key') 而不是 where('id')：万一表里已有重复行，
                    // 这样能把同 key 的所有行一起刷成新值（自愈）。只改一行的话，
                    // 另一行留着旧值，下次 load 读到哪行全看 MySQL 心情
                    Db::name('vb_option')->where('key', $k)->update(['value' => $v]);
                } else {
                    Db::name('vb_option')->insert(['key' => $k, 'value' => $v]);
                }
            }
        } catch (\Throwable $e) {
            trace('manage/save failed: ' . $e->getMessage(), 'error');
            // 不回传 getMessage()，可能带表名/字段名
            return die_json(code: 500, msg: '保存失败，请稍后重试');
        }

        // 回写归一化后的值，前端用它覆盖输入框
        return die_json(msg: '已保存', data: $save);
    }

    /**
     * 站点名称：1-40 字符，首尾空白 trim，拒绝控制字符和尖括号
     */
    private function normalizeName(string $raw): string
    {
        // 非法 UTF-8 会让 json_encode 返回 false，而 die_json 里是 die(json_encode(...))，
        // 结果是 HTTP 200 + 空 body，前端 res.code 是 undefined、页面毫无反应。
        // 这种坑必须在校验层堵掉
        if (!mb_check_encoding($raw, 'UTF-8')) {
            throw new \InvalidArgumentException('站点名称编码不正确');
        }

        $name = trim($raw);

        if ($name === '') {
            throw new \InvalidArgumentException('站点名称不能为空');
        }
        if (mb_strlen($name, 'UTF-8') > self::NAME_MAX) {
            throw new \InvalidArgumentException('站点名称不能超过 ' . self::NAME_MAX . ' 个字符');
        }
        // 换行/控制字符：破坏 UI，也是往模板里插值时的隐患
        if (preg_match('/[\x00-\x1F\x7F]/u', $name)) {
            throw new \InvalidArgumentException('站点名称不能包含换行或控制字符');
        }
        // 尖括号：目前没有代码读 instance_name，但将来若有人把它直接插值进模板
        // 就是存储型 XSS。与其指望后来人记得转义，不如从入口挡掉 —— 正常站名不需要 <>
        if (str_contains($name, '<') || str_contains($name, '>')) {
            throw new \InvalidArgumentException('站点名称不能包含 < 或 >');
        }

        return $name;
    }

    /**
     * 站点图标：必须是站内路径。外链一律拒绝，裸相对路径自动补 /
     */
    private function normalizeIcon(string $raw): string
    {
        if (!mb_check_encoding($raw, 'UTF-8')) {
            throw new \InvalidArgumentException('图标地址编码不正确');
        }

        $icon = trim($raw);

        // 空串合法：语义是「不设图标，用默认」
        if ($icon === '') {
            return '';
        }

        if (mb_strlen($icon, 'UTF-8') > self::ICON_MAX) {
            throw new \InvalidArgumentException('图标地址不能超过 ' . self::ICON_MAX . ' 个字符');
        }
        // 空白/控制字符：在 <img src> 里会被截断，也是拆 HTML 属性的跳板
        if (preg_match('/[\s\x00-\x1F\x7F]/u', $icon)) {
            throw new \InvalidArgumentException('图标地址不能包含空格或换行');
        }
        // 引号/尖括号/反引号同样是给将来插值留的后路。
        // 反斜杠尤其要挡：浏览器会把 \ 归一成 /，/\evil.com/x.png
        // 等价于 //evil.com/x.png，是个真实的外链绕过
        if (preg_match('/[<>\'"`\\\\]/', $icon)) {
            throw new \InvalidArgumentException('图标地址包含非法字符');
        }
        // 协议相对地址 = 外链
        if (str_starts_with($icon, '//')) {
            throw new \InvalidArgumentException('图标只支持站内路径，不支持外链');
        }
        // 明确报错，好过被下面的补 / 静默改写成 /https://...
        if (preg_match('#^https?://#i', $icon)) {
            throw new \InvalidArgumentException('图标只支持站内路径，不支持外链');
        }
        // 裸相对路径自动补 /：favicon.png -> /favicon.png。
        // 走到这里已经能保证结果必然以单个 / 开头、无反斜杠、无空白，
        // 源站不可能被换掉
        if (!str_starts_with($icon, '/')) {
            $icon = '/' . $icon;
        }

        return $icon;
    }
}
