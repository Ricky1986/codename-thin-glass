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

    /**
     * public/json/recent-apps.json 的路径
     */
    private function recentFile(): string
    {
        return dirname(__DIR__, 2) . '/public/json/recent-apps.json';
    }

    /**
     * 读这个文件。文件不存在 / 内容坏了 / 解出来不是数组，一律当空数据处理，
     * 不抛异常：这是可以再生的数据，坏一次不该让接口 500，页面上再点一下应用就长回来了
     */
    private function readRecentFile(): array
    {
        $file = $this->recentFile();
        if (!is_file($file)) return [];

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }

    /**
     * GET  /index/recent           读，返回 { recent: ["/app/videos.html", ...] }
     * POST /index/recent           写，Body: { url: "/app/videos.html" }
     *
     * 读写合一个 action，靠请求方法区分（跟 /videos/autonext、/tiku/filter 一个走法）：
     * 两件事操作的就是同一份数据，拆成两个 URL 就得在两边各写一遍文件名和读文件那几行。
     *
     * 数据存在 public/json/recent-apps.json，形如：
     *   { "1": ["/app/videos.html", "/app/note.html"] }
     * 外层 key 是 user_id，值是应用 url，最近点开的排在最前面。
     *
     * 存的是 url 不是显示名：url 才是这边认应用的那个键（开着哪些窗口就是按
     * url 记的），显示名会变 —— 「全员」加载完人数后会变成「全员(3)」，
     * 拿它当键会跟实时的人数漂移。
     *
     * 存的是有序数组不是集合：要的是「最近」这个顺序，不是「点过哪些」。
     * 开始菜单「最近使用」那一栏就是按这个顺序铺的。
     * 文件里留全量，页面上只显示前几个 —— 砍到几个是显示的事，不该让存的人也少记。
     *
     * 同一个应用再点一次只把它挪到最前面，不追加第二条。应用一共十几个，
     * 去重之后这列表天然有上界，不用再另设个数封顶。
     *
     * 这是纯页面偏好，跟视频连播开关（/videos/autonext）、题库过滤
     * （/tiku/filter）同一个路子：没有它桌面照样能开，所以不进库、不建表。
     */
    public function recent()
    {
        $userId = get_current_user_id();
        $data = $this->readRecentFile();

        if (!request()->isPost()) {
            $recent = $data[$userId] ?? [];

            return die_json(msg: 'success', data: ['recent' => is_array($recent) ? array_values($recent) : []]);
        }

        // 客户端传空就当没这回事，不记一条空 url 进去
        $url = trim((string) input('param.url'));
        if ($url === '') {
            return die_json(code: 400, msg: 'url 参数不能为空');
        }

        $recent = $data[$userId] ?? [];
        if (!is_array($recent)) $recent = [];

        // 去重和「挪到最前」是同一件事：先剔掉同 url 的旧记录，再插到头上。
        // 用 array_values 重排键：array_diff 保留下标，不重排的话后面 unshift
        // 出来的数组下标是乱的，json_encode 会存成 {"1":"..."} 这种对象
        $recent = array_values(array_diff($recent, [$url]));
        array_unshift($recent, $url);

        $data[$userId] = $recent;

        // 外层转成对象再编码：空数组会被 json_encode 成 []，文件形状就从 {} 变成 []，
        // 读的人（和以后的自己）会以为存坏了（同 Tiku::writePicked）
        // UNESCAPED_SLASHES：存的是 url，不带上这个会写成 "\/app\/videos.html"，
        // 这个文件是给人看的（同 Profile 存 url 那几处）
        // LOCK_EX：两个请求同时写时，避免后写的把先写的整个覆盖掉
        file_put_contents(
            $this->recentFile(),
            json_encode((object) $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            LOCK_EX
        );

        return die_json(msg: 'success', data: ['recent' => $recent]);
    }


}
