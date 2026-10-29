<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 挂载磁盘。
 *
 * 页面是 public/app/settings.html 里的「挂载磁盘」面板：静态页自己取这里的接口，
 * 所以这边只有数据，没有 view()。
 *
 * 「挂载」在这里的语义是：把站点 public 目录下的某个文件夹认成一块磁盘。
 * 挂载点只能是 public 里的子目录 —— 路径里既不许有 ..，也不接受绝对路径，
 * 所以最坏情况也不过是把 public 下的目录挂进来，读不到 public 外面的东西。
 *
 * 配置存在 vb_system_option 的 mount_disks 一行里，值是挂载点数组的 JSON。
 */
class Mount extends BaseController
{
    private const OPTION_KEY = 'mount_disks';

    /** 块数上限和两个字段的长度上限，前端有一份同样的限制 */
    private const MAX_MOUNTS = 10;
    private const NAME_MAX   = 20;
    private const PATH_MAX   = 120;

    /** 单块磁盘最多数这么多条：万一有人把 public 根挂上来，这个请求也得跑得完 */
    private const SCAN_MAX = 20000;

    /** 一行都没配过时给的默认挂载点，也就是 public/drive */
    private const DEFAULTS = [
        ['name' => '默认磁盘', 'path' => '/drive'],
    ];

    /**
     * 磁盘类型。挂在 public 目录下的盘就是本机盘 —— 而挂载点只可能是 public 的
     * 子目录（normalizePath 挡掉了 .. 和绝对路径），所以现在只有这一种。
     * 将来要接外部盘（网络盘之类）时，类型在这里分流。
     */
    private const TYPE_LOCAL = '本机盘';

    /**
     * GET /mount/load
     * 读挂载点列表，顺带把每块磁盘的真实状态（目录在不在、多少文件、占多少）带回去
     */
    public function load()
    {
        get_current_user_id();

        return die_json(data: ['list' => $this->withStatus($this->readList())]);
    }

    /**
     * POST /mount/save
     * Body: { mounts: '[{"name":"默认磁盘","path":"/drive"}]' }
     *
     * 保存即挂载：目录不在就建出来，建不出来这次保存整个失败（不做半套）。
     */
    public function save()
    {
        // 显式注册的 Route::post 拦不住 GET，理由同 Manage::save
        if (!request()->isPost()) {
            return die_json(code: 405, msg: '该接口仅支持 POST');
        }

        get_current_user_id();

        $raw = input('param.mounts');
        if ($raw === null) {
            return die_json(code: 400, msg: '缺少参数 mounts');
        }
        // mounts[]=a 这种数组注入会让下面的 json_decode 直接报错类型
        if (!is_string($raw)) {
            return die_json(code: 400, msg: '参数 mounts 格式不正确');
        }

        $list = json_decode($raw, true);
        if (!is_array($list)) {
            return die_json(code: 400, msg: '参数 mounts 不是合法的 JSON 数组');
        }
        if (count($list) > self::MAX_MOUNTS) {
            return die_json(code: 400, msg: '最多只能挂载 ' . self::MAX_MOUNTS . ' 块磁盘');
        }

        // 校验抛异常而不是一路 die_json，归一化结果集中收口
        try {
            $save = [];
            $seen = [];
            foreach ($list as $item) {
                if (!is_array($item)) {
                    throw new \InvalidArgumentException('磁盘格式不正确');
                }
                $name = $item['name'] ?? null;
                $path = $item['path'] ?? null;
                // null = 请求里没这个字段，和「传了空串」不同，一律当错
                if (!is_string($name) || !is_string($path)) {
                    throw new \InvalidArgumentException('磁盘名称和挂载路径都不能为空');
                }

                $name = $this->normalizeName($name);
                $path = $this->normalizePath($path);

                if (isset($seen[$path])) {
                    throw new \InvalidArgumentException("挂载路径 {$path} 重复");
                }
                $seen[$path] = true;

                $save[] = ['name' => $name, 'path' => $path];
            }
        } catch (\InvalidArgumentException $e) {
            return die_json(code: 400, msg: $e->getMessage());
        }

        // 先把目录建好再落库：建不出来的话库里的配置还是上一次的，
        // 不会出现「配置里挂着、实际没有」的中间态
        foreach ($save as $m) {
            $dir = $this->publicPath() . $m['path'];
            if (is_dir($dir)) {
                continue;
            }
            // 并发下另一个请求可能刚建好，所以失败后再确认一次
            if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                return die_json(code: 500, msg: "目录 {$m['path']} 创建失败，请检查 public 目录的写权限");
            }
        }

        try {
            $json   = json_encode($save, JSON_UNESCAPED_UNICODE);
            $exists = Db::name('vb_system_option')->where('key', self::OPTION_KEY)->find();

            if ($exists) {
                // 用 where('key') 而不是 where('id')：表里万一有重复行，一起刷掉（自愈），
                // 同 Manage::save
                Db::name('vb_system_option')->where('key', self::OPTION_KEY)->update(['value' => $json]);
            } else {
                Db::name('vb_system_option')->insert(['key' => self::OPTION_KEY, 'value' => $json]);
            }
        } catch (\Throwable $e) {
            trace('mount/save failed: ' . $e->getMessage(), 'error');
            // 不回传 getMessage()，可能带表名/字段名
            return die_json(code: 500, msg: '保存失败，请稍后重试');
        }

        return die_json(msg: '已保存', data: ['list' => $this->withStatus($save)]);
    }

    /**
     * 读配置里的挂载点。
     *
     * 空串 = 从来没配过，给默认值；注意「把磁盘全删光」存下来的是 '[]' 而不是空串，
     * 所以删干净之后不会被默认值顶回来。JSON 坏掉的情况当没配过处理。
     */
    private function readList(): array
    {
        $raw = option_value(self::OPTION_KEY);
        if ($raw === '') {
            return self::DEFAULTS;
        }

        $list = json_decode($raw, true);
        if (!is_array($list)) {
            return self::DEFAULTS;
        }

        $out = [];
        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }
            // 库里的值也可能是手改过的，读出来照样过一遍归一化，不合法的这条丢掉
            try {
                $out[] = [
                    'name' => $this->normalizeName($item['name'] ?? ''),
                    'path' => $this->normalizePath($item['path'] ?? ''),
                ];
            } catch (\InvalidArgumentException $e) {
                continue;
            }
        }

        return $out;
    }

    /**
     * 逐块去文件系统里看一眼真实状态。只回 name/path/type 和统计值，不回服务器上的
     * 绝对路径 —— 面板是登录后能看的，没必要把部署目录也抖出来
     */
    private function withStatus(array $list): array
    {
        $out = [];
        foreach ($list as $m) {
            $out[] = [
                'name' => $m['name'],
                'path' => $m['path'],
                // 类型只看挂载点，不问磁盘上的实际情况，目录还没挂上也知道该显示什么
                'type' => self::TYPE_LOCAL,
                'status' => $this->scan($this->publicPath() . $m['path']),
            ];
        }

        return $out;
    }

    /**
     * 数一个目录里的文件数和总字节数，外加它落在哪块物理磁盘上、那块盘多大。
     *
     * 目录不在就 exists=false，文件数和占用是 0，容量照样给 —— 容量问的是物理盘，
     * 少一层目录不影响它落在哪块盘上。
     */
    private function scan(string $dir): array
    {
        $cap = $this->capacityOf($dir);

        if (!is_dir($dir)) {
            return ['exists' => false, 'files' => 0, 'bytes' => 0] + $cap;
        }

        $files = 0;
        $bytes = 0;

        // RecursiveDirectoryIterator 默认不跟软链，不会绕成死循环；
        // SCAN_MAX 是第二道保险，见常量上的注释
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($it as $f) {
            if (!$f->isFile()) {
                continue;
            }
            $files++;
            // 断掉的软链上 getSize() 会抛，统计不该因为这个整个失败
            try {
                $bytes += $f->getSize();
            } catch (\Throwable $e) {
            }
            if ($files >= self::SCAN_MAX) {
                break;
            }
        }

        return ['exists' => true, 'files' => $files, 'bytes' => $bytes] + $cap;
    }

    /**
     * 这个目录所在物理磁盘的总容量和可用空间。
     *
     * disk_total_space() 认的是路径落在哪个卷上，给路径中间的一段也行，所以目录
     * 还不存在时往上找第一个存在的祖先问，答案一样（子目录不会跨磁盘）。
     *
     * 取不到（路径不可读、盘符是断开映射的网络盘）时两项都是 null，前端显示「未知」——
     * 给 0 的话看起来就像磁盘满了。
     */
    private function capacityOf(string $dir): array
    {
        $probe = $dir;
        while ($probe !== '' && !is_dir($probe)) {
            $parent = dirname($probe);
            // 到根了（dirname('D:\') 还是 'D:\'），再往上没有意义
            if ($parent === $probe) {
                break;
            }
            $probe = $parent;
        }

        $total = @disk_total_space($probe);
        $free  = @disk_free_space($probe);

        return [
            'total' => is_float($total) ? (int) $total : null,
            'free'  => is_float($free) ? (int) $free : null,
        ];
    }

    /** 磁盘名称：1-20 字符，规则同 Manage::normalizeName */
    private function normalizeName(string $raw): string
    {
        // 非法 UTF-8 会让 json_encode 返回 false，die_json 就成了 HTTP 200 + 空 body。
        // 这种坑必须在校验层堵掉
        if (!mb_check_encoding($raw, 'UTF-8')) {
            throw new \InvalidArgumentException('磁盘名称编码不正确');
        }

        $name = trim($raw);

        if ($name === '') {
            throw new \InvalidArgumentException('磁盘名称不能为空');
        }
        if (mb_strlen($name, 'UTF-8') > self::NAME_MAX) {
            throw new \InvalidArgumentException('磁盘名称不能超过 ' . self::NAME_MAX . ' 个字符');
        }
        if (preg_match('/[\x00-\x1F\x7F]/u', $name)) {
            throw new \InvalidArgumentException('磁盘名称不能包含换行或控制字符');
        }
        // 尖括号挡在入口，将来谁把名字插值进模板也不至于变成存储型 XSS
        if (str_contains($name, '<') || str_contains($name, '>')) {
            throw new \InvalidArgumentException('磁盘名称不能包含 < 或 >');
        }

        return $name;
    }

    /**
     * 挂载路径：相对站点根目录写，'/drive' 就是 public/drive。
     *
     * 归一化的结果是「以单个 / 开头、全是正常目录段」，没有 .. 也就爬不出 public。
     */
    private function normalizePath(string $raw): string
    {
        if (!mb_check_encoding($raw, 'UTF-8')) {
            throw new \InvalidArgumentException('挂载路径编码不正确');
        }

        $path = trim($raw);

        if ($path === '') {
            throw new \InvalidArgumentException('挂载路径不能为空');
        }
        if (mb_strlen($path, 'UTF-8') > self::PATH_MAX) {
            throw new \InvalidArgumentException('挂载路径不能超过 ' . self::PATH_MAX . ' 个字符');
        }
        if (preg_match('/[\s\x00-\x1F\x7F]/u', $path)) {
            throw new \InvalidArgumentException('挂载路径不能包含空格或换行');
        }
        // 反斜杠要挡：Windows 上它也是目录分隔符，\..\.. 能绕过下面按 / 切段的检查
        if (preg_match('/[<>\'"`\\\\]/', $path)) {
            throw new \InvalidArgumentException('挂载路径包含非法字符');
        }

        // 逐段规整：空段和 . 丢掉，.. 直接拒
        $segments = [];
        foreach (explode('/', $path) as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                throw new \InvalidArgumentException('挂载路径不能包含 ..');
            }
            $segments[] = $seg;
        }
        // 挂载点不能是 public 本身：那等于把整个站点目录开放出去
        if (!$segments) {
            throw new \InvalidArgumentException('挂载路径不能是站点根目录');
        }

        return '/' . implode('/', $segments);
    }

    /** 站点 public 目录的绝对路径，和 Workspace::refresh() 用的是同一种定位方式 */
    private function publicPath(): string
    {
        return dirname(__DIR__, 2) . '/public';
    }
}
