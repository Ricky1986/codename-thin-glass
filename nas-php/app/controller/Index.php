<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Index extends BaseController
{
    /**
     * GET /
     *
     * 根目录不是接口，但也不该掉进框架的 404 / 异常页：给一个和别的接口同形状的
     * 空回包（{code:200, msg:'success', data:null}），扫根目录的人一眼知道这是
     * 个接口站而不是站点挂了。文案和别的"没数据可回"的地方一样，见 Tiku。
     */
    public function index()
    {
        return die_json();
    }

    /**
     * 读这个人的那份。没这行 / 这列还是 NULL / 存进去的不是数组，一律当空数组返回，
     * 不抛异常：这是可以再生的数据，坏一次不该让接口 500，页面上再点一下应用就长回来了
     */
    private function readRecent(int $userId): array
    {
        $raw = Db::name('vb_user_info')
            ->where('user_id', $userId)
            ->value('recent_apps');

        $recent = json_decode((string) $raw, true);

        // array_values 重排键：列里的 JSON 万一是 {"1":"..."} 这种对象（早期
        // 文件版留下的形状），解出来也是数组，重排一次就当有序列表用了
        return is_array($recent) ? array_values($recent) : [];
    }

    /**
     * GET  /index/recent           读，返回 { recent: ["/app/videos.html", ...] }
     * POST /index/recent           写，Body: { url: "/app/videos.html" }
     *
     * 读写合一个 action，靠请求方法区分（跟 /videos/autonext、/tiku/filter 一个走法）：
     * 两件事操作的就是同一份数据，拆成两个 URL 就得在两边各写一遍列名和读那一行。
     *
     * 数据在 vb_user_info 的 recent_apps 列（MySQL 的 json 类型），一个人一条应用 url
     * 的有序数组，最近点开的排在最前面。原来是 public/json/recent-apps.json，外层按
     * user_id 分人；改到这一列之后认人交给 where，值里不再套那一层（同 Profile::scopes）。
     *
     * 存的是 url 不是显示名：url 才是这边认应用的那个键（开着哪些窗口就是按
     * url 记的），显示名会变 —— 「全员」加载完人数后会变成「全员(3)」，
     * 拿它当键会跟实时的人数漂移。
     *
     * 存的是有序数组不是集合：要的是「最近」这个顺序，不是「点过哪些」。
     * 开始菜单「最近使用」那一栏就是按这个顺序铺的。
     * 列里留全量，页面上只显示前几个 —— 砍到几个是显示的事，不该让存的人也少记。
     *
     * 同一个应用再点一次只把它挪到最前面，不追加第二条。应用一共十几个，
     * 去重之后这列表天然有上界，不用再另设个数封顶。
     *
     * 这是纯页面偏好，跟视频连播开关（/videos/autonext）、题库过滤（/tiku/filter）
     * 同一个路子：没有它桌面照样能开。所以不单开一张表，借用户表上这一列就够了 ——
     * 一个人一行，本来也就是「这个人的一份数据」。
     */
    public function recent()
    {
        $userId = get_current_user_id();

        if (!request()->isPost()) {
            return die_json(msg: 'success', data: ['recent' => $this->readRecent($userId)]);
        }

        // 客户端传空就当没这回事，不记一条空 url 进去
        $url = trim((string) input('param.url'));
        if ($url === '') {
            return die_json(code: 400, msg: 'url 参数不能为空');
        }

        $recent = $this->readRecent($userId);

        // 去重和「挪到最前」是同一件事：先剔掉同 url 的旧记录，再插到头上。
        // 用 array_values 重排键：array_diff 保留下标，不重排的话 unshift 出来的
        // 数组下标是乱的，json_encode 会存成 {"2":"...","1":"..."} 这种对象，
        // 读回来就不是有序列表了
        $recent = array_values(array_diff($recent, [$url]));
        array_unshift($recent, $url);

        // 存紧凑 JSON，不带 JSON_PRETTY_PRINT：这一列是给程序读的，不是给人看的（同 Profile::scopes）。
        // UNESCAPED_SLASHES：存的是 url，不带上这个会写成 "\/app\/videos.html"
        $json = json_encode($recent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return die_json(code: 500, msg: '最近应用序列化失败');
        }

        // 行可能是这次才有的：注册流程没在 vb_user_info 里建过行，第一次点应用就是这行的第一次写
        // （同 Desktop::saveGrid）
        $exists = Db::name('vb_user_info')
            ->where('user_id', $userId)
            ->find();

        if ($exists) {
            Db::name('vb_user_info')->where('user_id', $userId)->update(['recent_apps' => $json]);
        } else {
            Db::name('vb_user_info')->insert([
                'user_id'     => $userId,
                'recent_apps' => $json,
            ]);
        }

        return die_json(msg: 'success', data: ['recent' => $recent]);
    }


}
