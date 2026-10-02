<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 个人主页（简历）的接口。
 *
 * 数据在 vb_user_profile 上，一段经历一类，各占一列：jobs / education / residence。
 * 列里存的是整份数组的紧凑 JSON 字符串（不带缩进，软删的那些也在里面）。
 * 读是 GET /profile/jobs|education|residence，写是 POST /profile/saveJobs|…，一一对应。
 *
 * 页面本身都是纯静态文件，不经过这里：
 *   public/app/homepage.html   展示，自己 fetch 上面那三个读接口
 *   public/app/homepage-edit.html  编辑，读同一批接口，保存走那三个写接口
 * 所以这边只有数据，没有 view()。
 *
 * 读写都认人：没登录就 401，页面拿到 401 直接跳登录页，内容一个字都不给。
 *
 * 读谁的：URL 上带 user_id 就是那个人（展示页 /app/homepage.html?user_id=2 用这条），
 * 不带就退回当前登录用户。写的一律是当前登录用户 —— 编辑器只改自己的那份，
 * 免得一个登录用户靠 URL 上的 user_id 把别人的简历改掉。
 */
class Profile extends BaseController
{
  /**
   * GET /profile/jobs
   * 工作经历数组。展示页和编辑器都读它，要登录。
   */
  public function jobs()
  {
    return $this->loadList('jobs');
  }

  /**
   * GET /profile/education
   * 教育经历数组。
   */
  public function education()
  {
    return $this->loadList('education');
  }

  /**
   * GET /profile/residence
   * 居住历史数组。
   */
  public function residence()
  {
    return $this->loadList('residence');
  }

  /**
   * 三个读接口共用的那一段：认人、取一列出来解析成数组。
   *
   * 没这行、或者这列还是 NULL（建了行但没填过），都当空数组返回 ——
   * 页面上就是「还没有…」，不是加载失败。
   *
   * @param  string $name  vb_user_profile 上的列名
   */
  private function loadList(string $name)
  {
    // 未登录 / token 无效会在这里 die_json(401) 终止，内容一个字都不返回
    $userId = $this->readUserId();

    $raw = Db::name('vb_user_profile')
      ->where('user_id', $userId)
      ->value($name);

    $list = json_decode((string) $raw, true);

    return die_json(data: is_array($list) ? $list : []);
  }

  /**
   * 这次读谁的简历。
   *
   * URL 上带了 user_id 就是那个人，没带（编辑器、不带参数的展示页）就退回当前登录用户。
   * get_current_user_id() 顺手把没登录挡在 401，所以放前面先调：认人不通过时
   * 连「这个 id 存不存在」都不该告诉调用方。
   */
  private function readUserId(): int
  {
    $currentId = get_current_user_id();

    $userId = (int) input('param.user_id', 0);

    return $userId > 0 ? $userId : $currentId;
  }

  /**
   * POST /profile/saveJobs
   * Body: jobs = 一个 JSON 字符串，内容是工作经历数组
   */
  public function saveJobs()
  {
    return $this->saveList('jobs', '工作经历', [$this, 'checkJobs']);
  }

  /**
   * POST /profile/saveEducation
   * Body: education = 一个 JSON 字符串，内容是教育经历数组
   */
  public function saveEducation()
  {
    return $this->saveList('education', '教育经历', [$this, 'checkEducation']);
  }

  /**
   * POST /profile/saveResidence
   * Body: residence = 一个 JSON 字符串，内容是居住历史数组
   */
  public function saveResidence()
  {
    return $this->saveList('residence', '居住历史', [$this, 'checkResidence']);
  }

  /**
   * 几个保存接口共用的那一段：挡 GET、认人、校验、写库、数一遍还在几条。
   *
   * 收 JSON 字符串而不是让框架解析嵌套表单：前端本来就是 URLSearchParams
   * 表单编码（跟 tiku.html 一样），塞一个字符串最稳，不用赌框架对 [] 嵌套的解析。
   *
   * @param  string   $name   vb_user_profile 上的列名，也是表单字段名
   * @param  string   $label  出错提示里用的中文名
   * @param  callable $check  校验函数，返回规整后的数组
   */
  private function saveList(string $name, string $label, callable $check)
  {
    // 显式注册的 Route::post 拦不住 GET：框架按请求方法过滤规则，GET 匹配不到那条
    // POST 规则就 fall through 到控制器自动映射，全框架没有 405 机制。不自己挡的话
    // GET /profile/saveJobs?jobs=... 一样会把库写掉（同 Manage::save）
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    // 未登录 / token 无效会在这里 die_json(401) 终止，跟别的写接口一个规矩。
    // 写的一律是当前登录用户：URL 上带了 user_id 也不认，编辑器只能改自己的那份
    $userId = get_current_user_id();

    $list = $check(input('param.' . $name, ''));

    // 存紧凑 JSON，不带 JSON_PRETTY_PRINT：这一列是给程序读的，不是给人看的。
    // 中文和 / 不转义，跟页面上、跟原来那份文件一个样，出问题时肉眼也看得懂
    $json = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return die_json(code: 500, msg: $label . '序列化失败');
    }

    $this->saveField($name, $json, $userId);

    // 「共 N 段」只算还在的：软删的那些照样留在库里，不能算进去
    $alive = 0;
    foreach ($list as $item) {
      if (!$item['is_deleted']) {
        $alive++;
      }
    }

    return die_json(data: ['count' => $alive]);
  }

  /**
   * 把一列写回 vb_user_profile。这行没了就现插一行，不然 update 影响 0 行、
   * 接口却照样报「已保存」，页面刷新回来还是空的。
   *
   * 先查 id 再决定 update / insert，而不是拿 update 的返回值判：值没变的时候
   * MySQL 的 affected_rows 也是 0，跟「这行不存在」分不开，照那个插会插出重复行
   * （user_id 上没有唯一索引，拦不住）。
   *
   * @param string $name   vb_user_profile 上的列名
   * @param string $json   整份数组的紧凑 JSON
   * @param int    $userId  写谁的那一行（当前登录用户）
   */
  private function saveField(string $name, string $json, int $userId): void
  {
    $id = Db::name('vb_user_profile')
      ->where('user_id', $userId)
      ->value('id');

    if ($id) {
      Db::name('vb_user_profile')->where('id', $id)->update([$name => $json]);
    } else {
      Db::name('vb_user_profile')->insert([
        'user_id' => $userId,
        $name     => $json,
      ]);
    }
  }

  /**
   * 校验前端传来的工作经历，返回规整后的数组。
   *
   * 只认这九个字段，其余的一律丢掉——存进 json 的东西就是页面上那几栏，
   * 别让前端塞什么就落什么盘。
   *
   * @param  mixed $raw  jobs 字段的原始值（JSON 字符串）
   * @return array<int, array<string, mixed>>
   */
  private function checkJobs($raw): array
  {
    $list = json_decode((string) $raw, true);
    if (!is_array($list)) {
      die_json(code: 400, msg: 'jobs 必须是一个 JSON 数组');
    }

    $jobs = [];
    foreach ($list as $item) {
      if (!is_array($item)) {
        die_json(code: 400, msg: '每条工作经历都得是对象');
      }

      // 职位是唯一必填的：没名字的一段经历在页面上就是一行空白，没法认
      $title = trim((string) ($item['title'] ?? ''));
      if ($title === '') {
        die_json(code: 400, msg: '职位名称不能为空');
      }

      $desc = [];
      foreach ((array) ($item['desc'] ?? []) as $line) {
        $line = trim((string) $line);
        if ($line !== '') {
          $desc[] = $line;
        }
      }

      // 年月分开存：页面上本来就是年份框 + 月份下拉两个控件，
      // 合成 "2025年1月" 这种字符串再让页面拆回去是白绕一圈。
      // 年份是主开关，没填就是 null，月份跟着落 null；still_this_job 为真的，
      // 结束那边的年月也不作数，一样落 null
      $startYear    = $this->intOrNull($item['start_year'] ?? null);
      $stillThisJob = !empty($item['still_this_job']);
      $endYear      = $stillThisJob ? null : $this->intOrNull($item['end_year'] ?? null);

      $jobs[] = [
        'title'          => $title,
        'company'        => trim((string) ($item['company'] ?? '')),
        'start_year'     => $startYear,
        'start_month'    => $startYear === null ? null : $this->intOrNull($item['start_month'] ?? null),
        'end_year'       => $endYear,
        'end_month'      => $endYear === null ? null : $this->intOrNull($item['end_month'] ?? null),
        'still_this_job' => $stillThisJob,
        'desc'           => $desc,
        // 软删标记：删掉的那条不从文件里消失，只打上 true，展示页和编辑器
        // 都跳过它。一律落成布尔值，不跟 1 / 0 混着写
        'is_deleted'     => !empty($item['is_deleted']),
      ];
    }

    return $jobs;
  }

  /**
   * 校验前端传来的教育经历，返回规整后的数组。
   *
   * 跟 checkJobs 一个路子：只认这六个字段，其余的一律丢掉。
   *
   * @param  mixed $raw  education 字段的原始值（JSON 字符串）
   * @return array<int, array<string, mixed>>
   */
  private function checkEducation($raw): array
  {
    $list = json_decode((string) $raw, true);
    if (!is_array($list)) {
      die_json(code: 400, msg: 'education 必须是一个 JSON 数组');
    }

    $items = [];
    foreach ($list as $item) {
      if (!is_array($item)) {
        die_json(code: 400, msg: '每条教育经历都得是对象');
      }

      // 学校是唯一必填的：没名字的一条在页面上就是一行空白，没法认
      $school = trim((string) ($item['school'] ?? ''));
      if ($school === '') {
        die_json(code: 400, msg: '学校名称不能为空');
      }

      // 这里只有年份没有月份，没填就是 null（比如还在读，毕业年份空着）
      $items[] = [
        'school'     => $school,
        'major'      => trim((string) ($item['major'] ?? '')),
        'degree'     => trim((string) ($item['degree'] ?? '')),
        'start_year' => $this->intOrNull($item['start_year'] ?? null),
        'end_year'   => $this->intOrNull($item['end_year'] ?? null),
        // 软删标记，跟工作经历一样：删掉的那条留在文件里，两个页面都跳过
        'is_deleted' => !empty($item['is_deleted']),
      ];
    }

    return $items;
  }

  /**
   * 校验前端传来的居住历史，返回规整后的数组。
   *
   * 跟 checkEducation 一个路子：只认这四个字段，其余的一律丢掉。
   *
   * @param  mixed $raw  residence 字段的原始值（JSON 字符串）
   * @return array<int, array<string, mixed>>
   */
  private function checkResidence($raw): array
  {
    $list = json_decode((string) $raw, true);
    if (!is_array($list)) {
      die_json(code: 400, msg: 'residence 必须是一个 JSON 数组');
    }

    $items = [];
    foreach ($list as $item) {
      if (!is_array($item)) {
        die_json(code: 400, msg: '每条居住历史都得是对象');
      }

      // 地点分两栏：街道/乡镇 + 城市。城市必填，街道那栏可以空着
      // （只知道城市、不知道具体街道的情况），页面那边就只显示城市
      $city = trim((string) ($item['city'] ?? ''));
      if ($city === '') {
        die_json(code: 400, msg: '城市不能为空');
      }

      // 还住着的，搬离年份不作数，一律落 null（跟 checkJobs 的 still_this_job 一个规矩）。
      // 展示页那边「至今」认的是这个布尔值，不是 end_year 空不空
      $stillLivingHere = !empty($item['still_living_here']);

      $items[] = [
        'district'          => trim((string) ($item['district'] ?? '')),
        'city'              => $city,
        'start_year'        => $this->intOrNull($item['start_year'] ?? null),
        'end_year'          => $stillLivingHere ? null : $this->intOrNull($item['end_year'] ?? null),
        'still_living_here' => $stillLivingHere,
        // 软删标记，跟工作经历一样：删掉的那条留在文件里，两个页面都跳过
        'is_deleted'        => !empty($item['is_deleted']),
      ];
    }

    return $items;
  }

  /**
   * 年份 / 月份取出来变成 int，认不出来（空串、null、随手写的字）就是 null，
   * 也就是「没填」。
   *
   * @param  mixed $v
   */
  private function intOrNull($v): ?int
  {
    return is_numeric($v) ? (int) $v : null;
  }

  // ===== 公开范围 =====

  /**
   * 五项公开范围。键是接口上的字段名，值是谁都没选过时的默认值 ——
   * 跟页面上每条 select 的第一项「本实例:可类云」对齐。
   */
  private const SCOPES = [
    'liked'     => 'instance',
    'audio'     => 'instance',
    'jobs'      => 'instance',
    'education' => 'instance',
    'residence' => 'instance',
  ];

  // 只认这两个值：前端乱塞的、以后改过的旧值，一律不收
  private const SCOPE_VALUES = ['instance', 'private'];

  /**
   * GET  /profile/scopes   读，返回 { scopes: { liked: 'instance', audio: 'private', ... } }
   * POST /profile/scopes   写，Body 就是这五个字段，一次交齐五项
   *
   * 读谁的：URL 上带 user_id 就是那个人（展示页 /app/homepage.html?user_id=2
   * 拿它决定卡片露不露 —— 公开范围是主页主人的，不是看的人的），
   * 不带就退回当前登录用户，跟 jobs / education 那几条一个规矩。
   * 写的一律是当前登录用户，跟 saveJobs 那几条一样。
   *
   * 存在 public/json/profile-scopes.json，形如：
   *   { "1": { "liked": "instance", "audio": "private", ... } }
   * 外层 key 是 user_id，跟连播开关（Videos::autonext）一个存法：
   * 换台设备登同一个账号，选择还是那个。读写合一个 action，靠请求方法区分，
   * 也是照那边来的。
   *
   * 没进 vb_user_profile 那几列：那边一列是一整份数组（一段经历一条），
   * 而这是五项各自独立的选择，塞进去得为一列单编一套结构。
   *
   * 一次交齐五项，不是只交改动的那一项：写文件本来就是整份覆盖，
   * 只收改动项的话，剩下四项要么被抹掉、要么得在这儿读出旧值来补，
   * 那才是真麻烦。
   */
  public function scopes()
  {
    $file = $this->jsonFile('profile-scopes');

    if (!request()->isPost()) {
      $settings = $this->readJson($file);
      $ownerId = $this->readUserId();

      return die_json(data: ['scopes' => $this->fillScopes($settings[$ownerId] ?? [])]);
    }

    $userId = get_current_user_id();

    $scopes = [];
    foreach (self::SCOPES as $key => $default) {
      $value = input('param.' . $key, $default);

      if (!in_array($value, self::SCOPE_VALUES, true)) {
        return die_json(code: 400, msg: '公开范围只能是 ' . implode(' 或 ', self::SCOPE_VALUES));
      }

      $scopes[$key] = $value;
    }

    // 先读再写：这文件里存着所有人的选择，不能拿自己这五项盖掉整份
    $settings = $this->readJson($file);
    $settings[$userId] = $scopes;
    $this->writeJson($file, $settings);

    return die_json(data: ['scopes' => $scopes]);
  }

  /**
   * 补成完整的一份：没存过的项用默认值，存了个不认识的值也退回默认。
   * 页面拿它直接填五条 select，少一项就会有一栏空着。
   *
   * @param  mixed $saved  json 文件里这个人那份（可能压根没有）
   */
  private function fillScopes($saved): array
  {
    $scopes = [];

    foreach (self::SCOPES as $key => $default) {
      $value = is_array($saved) ? ($saved[$key] ?? null) : null;

      $scopes[$key] = in_array($value, self::SCOPE_VALUES, true) ? $value : $default;
    }

    return $scopes;
  }

  private function jsonFile(string $name): string
  {
    return dirname(__DIR__, 2) . '/public/json/' . $name . '.json';
  }

  /**
   * 读 public/json 下的一个文件。
   * 文件不存在 / 内容坏了 / 解出来不是数组，一律当空数据处理，不抛异常：
   * 这是可以再生的用户数据，坏一次不该让接口 500，页面照样能打开。
   * （跟 Videos::readJson 一份，那边管连播开关；两边都是私有方法，
   * 为一个二十行的读写去建个公共类不划算）
   */
  private function readJson(string $file): array
  {
    if (!is_file($file)) return [];

    $data = json_decode((string) file_get_contents($file), true);

    return is_array($data) ? $data : [];
  }

  private function writeJson(string $file, array $data): void
  {
    $dir = dirname($file);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    // LOCK_EX：两个请求同时写时，避免后写的把先写的整个覆盖掉
    file_put_contents(
      $file,
      json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
      LOCK_EX
    );
  }
}
