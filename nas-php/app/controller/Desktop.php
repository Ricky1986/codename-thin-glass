<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Desktop extends BaseController
{
  private $userId = 1;

  /**
   * GET /desktop/loadInstanceName
   * 任务栏开始按钮上的站名和图标，取自 vb_system_option.instance_name / instance_icon
   * （设置页「站点管理」tab 改的就是这两个）。
   *
   * 图标跟站名是同一样东西的两半，都在按钮上、都只在加载时取一次，所以走同一个
   * 接口一起回：分成两个请求的话，按钮上那两半会各到各的，闪的时间都不一样。
   * 方法名只提 Name 是改版前的遗留，现在它回的是整个站点的标识。
   *
   * 两个都只回库里的原值，空串也照样回：缺省值（默认名、兜底图标）是展示层的事，
   * 前端拿不到时才退回，这样「没配过」和「接口挂了」两种情况走的是同一条兜底分支，
   * 不用两边各写一份。
   */
  public function loadInstanceName()
  {
    get_current_user_id();

    return die_json(data: [
      'instance_name' => option_value('instance_name'),
      'instance_icon' => option_value('instance_icon'),
    ]);
  }

  /**
   * 空结果的成因排查：行在不在 / 列名对不对 / 列里有没有值
   * 列名按关键词过滤后列出，用于暴露拼写和大小写 —— PHP 数组键区分大小写，
   * 而 MySQL 列名不区分，所以列名大小写写错时 SQL 能过、$row[...] 却是 undefined
   */
  private function explainEmpty($row, string $column, string $keyword): string
  {
    if (!$row) {
      return "user_id={$this->userId} 无匹配行";
    }
    $has = array_key_exists($column, $row);
    $cols = array_filter(array_keys($row), fn($c) => stripos($c, $keyword) !== false);
    $msg = "行存在, {$column}=" . ($has ? '有' : '缺失')
      . ', 相关列=[' . implode('|', $cols) . ']';
    if ($has) {
      $msg .= ', 值=' . mb_substr(json_encode($row[$column], JSON_UNESCAPED_UNICODE), 0, 40);
    }
    return $msg;
  }

  /**
   * GET /desktop/loadGrid
   * 读取图标网格排列顺序
   */
  public function loadGrid()
  {
    $row = Db::name('vb_user_app_option')
      ->where('user_id', $this->userId)
      ->find();

    $grid = [];
    $diag = '';
    if ($row && !empty($row['desktop_mobile_grid'])) {
      $grid = json_decode($row['desktop_mobile_grid'], true);
      if (!is_array($grid)) {
        // 存进去的不是 JSON 数组，多半是双重编码（见 saveGrid 的说明）
        $diag = 'json_decode 后不是数组: ' . gettype($grid)
          . ' raw=' . mb_substr((string) $row['desktop_mobile_grid'], 0, 40);
        $grid = [];
      }
    } else {
      $diag = $this->explainEmpty($row, 'desktop_mobile_grid', 'grid');
    }

    return die_json(msg: $diag ?: 'success', data: $grid);
  }

  /**
   * POST /desktop/saveGrid
   * 保存图标网格排列顺序
   * Body: { grid: [...] }
   */
  public function saveGrid()
  {
    $grid = input('param.grid');
    if ($grid === null) {
      return die_json(code: 400, msg: 'grid 参数不能为空');
    }

    // 用 form-encoded 提交时 input() 给回的是字符串，直接 json_encode 会存成
    // "\"[2,-2]\"" 这种双重编码；之后 loadGrid 解出来还是字符串、is_array 不成立，
    // 于是库里明明有值、接口却永远返回空数组
    if (is_string($grid)) {
      $decoded = json_decode($grid, true);
      if (is_array($decoded)) $grid = $decoded;
    }

    $gridJson = json_encode($grid);

    $exists = Db::name('vb_user_app_option')
      ->where('user_id', $this->userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_app_option')
        ->where('user_id', $this->userId)
        ->update(['desktop_mobile_grid' => $gridJson]);
    } else {
      Db::name('vb_user_app_option')
        ->insert([
          'user_id' => $this->userId,
          'desktop_mobile_grid' => $gridJson,
        ]);
    }

    return die_json(msg: '网格已保存');
  }

  /**
   * GET /desktop/loadSites
   * 读取站点列表
   */
  public function loadSites()
  {
    $row = Db::name('vb_user_app_option')
      ->where('user_id', $this->userId)
      ->find();

    $sites = [];
    $diag = '';
    if ($row && !empty($row['desktop_mobile'])) {
      $sites = json_decode($row['desktop_mobile'], true);
      if (!is_array($sites)) {
        $diag = 'json_decode 后不是数组: ' . gettype($sites)
          . ' raw=' . mb_substr((string) $row['desktop_mobile'], 0, 40);
        $sites = [];
      }
    } else {
      $diag = $this->explainEmpty($row, 'desktop_mobile', 'mobile');
    }

    return die_json(msg: $diag ?: 'success', data: $sites);
  }

  /**
   * POST /desktop/saveSites
   * 保存站点列表
   * Body: { sites: [...] }
   */
  public function saveSites()
  {
    $sites = input('param.sites');
    if ($sites === null) {
      return die_json(code: 400, msg: 'sites 参数不能为空');
    }

    // 同上：form-encoded 提交会让 input() 返回字符串，先解一层再存，避免双重编码
    if (is_string($sites)) {
      $decoded = json_decode($sites, true);
      if (is_array($decoded)) $sites = $decoded;
    }

    $sitesJson = json_encode($sites);

    $exists = Db::name('vb_user_app_option')
      ->where('user_id', $this->userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_app_option')
        ->where('user_id', $this->userId)
        ->update(['desktop_mobile' => $sitesJson]);
    } else {
      Db::name('vb_user_app_option')
        ->insert([
          'user_id' => $this->userId,
          'desktop_mobile' => $sitesJson,
        ]);
    }

    return die_json(msg: '站点已保存');
  }

  /**
   * 桌面图标的清单，存在 vb_user_app_option.desktop_web（MySQL 的 json 类型）：
   * 一个人一条 url 数组，就是这个人桌面上摆着的应用 url，按摆放顺序。
   *
   * 原来是 data/desktop-icons.json，外层按 user_id 分人；改到这一列之后认人交给
   * where，值里不再套那一层（同 Index::recent 的 desktop_web_recent）。
   *
   * 没这行 / 这列是 NULL / 存进去的不是数组，一律当「没记过」，返回 null ——
   * 前端按 APPS 全量铺。坏一次不该让接口 500（同 Index::readRecent）。
   */
  private function readIcons(int $userId)
  {
    $raw = Db::name('vb_user_app_option')
      ->where('user_id', $userId)
      ->value('desktop_web');

    $icons = json_decode((string) $raw, true);
    if (!is_array($icons)) return null;

    // 列里的 JSON 早先可能存成 {"0": "..."} 这种对象，array_values 重排一次；
    // 里头也可能混着非字符串，下游要的是一张干净的 url 列表
    return array_values(array_filter(array_values($icons), 'is_string'));
  }

  /**
   * GET /desktop/loadIcons
   * 这个人桌面上的图标 url 清单。
   *
   * 没记过的人返回 null，前端按 APPS 全量铺；记过但删空了返回 []，桌面就是空的。
   * 这两种状态不能都折成 []，否则「第一次进桌面」和「把图标全删了」会混成一件事。
   */
  public function loadIcons()
  {
    return die_json(data: ['icons' => $this->readIcons(get_current_user_id())]);
  }

  /**
   * POST /desktop/saveIcons
   * Body: { icons: "[\"/app/settings.html\", ...]" }（form-urlencoded 下是一串 JSON）
   *
   * 整份覆盖这个人那一列：桌面上现在剩哪几个图标，存的就是哪几个。
   * 只写自己那一行，别人那份照旧（同 Index::recent 的写法）。
   */
  public function saveIcons()
  {
    // 显式注册的 Route::post 拦不住 GET（同 saveWallpaper），不自己挡的话
    // GET /desktop/saveIcons?icons=... 会写库
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    $userId = get_current_user_id();

    $icons = input('param.icons');
    // form-encoded 提交时 input() 给回的是字符串，先解一层（同 saveGrid）
    if (is_string($icons)) {
      $decoded = json_decode($icons, true);
      if (is_array($decoded)) $icons = $decoded;
    }
    if (!is_array($icons)) {
      return die_json(code: 400, msg: '参数 icons 格式不正确');
    }

    // 收站内绝对路径和绝对 http(s) 地址，顺手去重：站内页面都写成 / 开头的路径，
    // 而本地跑的 note-vue 开发版是跨源的 http://localhost:5274 —— 它也得能存进
    // 个人桌面清单，否则保存一次之后，下次进桌面就会被 loadIcons 的名单摘掉。
    // 存进来的值只用来和前端的 APPS 对 url，不会据此生成图标，外链混进来也开不了。
    $clean = [];
    foreach ($icons as $url) {
      if (!is_string($url)) continue;
      $url = trim($url);
      if ($url === '') continue;
      if ($url[0] !== '/' && !preg_match('#^https?://#i', $url)) continue;
      $clean[] = $url;
    }
    $clean = array_values(array_unique($clean));

    // 存紧凑 JSON，不带 JSON_PRETTY_PRINT：这一列是给程序读的（同 Index::recent）。
    // UNESCAPED_SLASHES：存的是 url，不带上这个会写成 "\/app\/videos\/index.html"
    $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return die_json(code: 500, msg: '桌面图标序列化失败');
    }

    // 行可能是这次才有的：注册流程没在 vb_user_app_option 里建过行，
    // 第一次改桌面图标就是这行的第一次写（同 saveGrid）
    $exists = Db::name('vb_user_app_option')
      ->where('user_id', $userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_app_option')
        ->where('user_id', $userId)
        ->update(['desktop_web' => $json]);
    } else {
      Db::name('vb_user_app_option')
        ->insert([
          'user_id' => $userId,
          'desktop_web' => $json,
        ]);
    }

    return die_json(msg: '已保存', data: ['icons' => $clean]);
  }

  /**
   * GET /desktop/loadWallpaper
   * 桌面上当前用的那张壁纸，取自 vb_system_option.wallpaper_index（就是前端 WALLPAPERS 的下标）。
   *
   * 存的是下标不是那串 CSS：下标越界时前端自己会落回第一张，而这串渐变里
   * 全是逗号和括号，存回来再喂给 style.background 等于把库当 CSS 用。
   */
  public function loadWallpaper()
  {
    get_current_user_id();

    return die_json(data: ['wallpaper_index' => (int) option_value('wallpaper_index')]);
  }

  /**
   * POST /desktop/saveWallpaper
   * Body: { wallpaper_index: 2 }
   */
  public function saveWallpaper()
  {
    // 显式注册的 Route::post 拦不住 GET（同 Manage::save 的说明），不自己挡的话
    // GET /desktop/saveWallpaper?wallpaper_index=2 会写库
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    get_current_user_id();

    // form-urlencoded 提交时 input() 给回的是字符串，JSON 提交则是 int，
    // is_numeric 两种都收；数组注入（wallpaper_index[]=2）在这里被挡掉
    $raw = input('param.wallpaper_index');
    if (!is_numeric($raw)) {
      return die_json(code: 400, msg: '参数 wallpaper_index 格式不正确');
    }
    // 负数转回来还是负数，前端按下标取会是 undefined，先夹到 0
    $index = max(0, (int) $raw);

    try {
      $exists = Db::name('vb_system_option')->where('key', 'wallpaper_index')->find();

      if ($exists) {
        // 用 where('key') 而不是 where('id')：同 key 若有重复行一起刷成新值（自愈），
        // 否则另一行留着旧值，load 读到哪行全看 MySQL 心情（同 Manage::save）
        Db::name('vb_system_option')->where('key', 'wallpaper_index')->update(['value' => (string) $index]);
      } else {
        Db::name('vb_system_option')->insert(['key' => 'wallpaper_index', 'value' => (string) $index]);
      }
    } catch (\Throwable $e) {
      trace('desktop/saveWallpaper failed: ' . $e->getMessage(), 'error');
      // 不回传 getMessage()，可能带表名/字段名
      return die_json(code: 500, msg: '保存失败，请稍后重试');
    }

    return die_json(msg: '已保存', data: ['wallpaper_index' => $index]);
  }
}
