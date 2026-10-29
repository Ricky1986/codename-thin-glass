<?php

namespace app\controller;

use app\BaseController;
use app\service\Mailer;
use think\facade\Db;

/**
 * 个人主页（简历）的接口。
 *
 * 数据一段经历一类，各占一列，存的都是整份数组的紧凑 JSON 字符串（不带缩进，软删的那些也在里面），
 * 都在 vb_user 上（早先放在 vb_user_app_option，已经迁过来），列名是 profile_ 开头的三个：
 *   profile_jobs        工作经历
 *   profile_education   教育经历
 *   profile_residence   居住历史
 * 读是 GET /profile/jobs|education|residence，写是 POST /profile/saveJobs|…，一一对应。
 *
 * 另有 profile_scopes 一列（还在 vb_user_app_option 上），存五项「公开范围」的选择（喜欢 / 听过的音频 /
 * 工作经历 / 教育经历 / 居住历史），读写是 GET|POST /profile/scopes。
 *
 * 基本资料（名字 / 签名 / 性别 / 生日 / 公开年龄 / 头像）不在 vb_user_app_option 上，是 vb_user 自己的列，
 * 读写是 GET|POST /profile/basic，头像那个是文件上传。
 *
 * 账号（username 可改，id / mobile / email 只读）也是 vb_user 自己的列，读写是 GET|POST /profile/account。
 *
 * 安全邮箱（vb_user.email）只显示在账号那一页，绑 / 改绑走 POST /profile/sendEmailCode
 * （往新地址发 6 位验证码）和 POST /profile/bindEmail（校验后写入）。发信参数在 .env 的 SMTP_*。
 *
 * 另有 GET /profile/info：把当前用户在 vb_user_app_option 上的整行原样吐出来（id、user_id 除外），
 * 编辑器右下角那颗「原始数据」按钮用，只读；POST /profile/saveSnapshot 把同一份存进
 * vb_user_snapshot 留档。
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
   * GET /profile/info
   * 当前登录用户在 vb_user_app_option 上那一整行，原样返回，id 和 user_id 去掉。
   *
   * 编辑器右下角那颗「原始数据」按钮拿它整份摊开给人看，图的是能一眼瞅见库里
   * 这几列到底存的什么，所以除了那两个主键什么都不过滤、不解析：
   * json 那几列就是它们本来的字符串。
   *
   * 认的只有当前登录用户，URL 上带了 user_id 也不认（跟几个写接口一个规矩）。
   * 这行还没建过（注册流程不建，第一次写才有）就当空对象回，页面上是「{}」，不是加载失败。
   */
  public function info()
  {
    // 未登录 / token 无效会在这里 die_json(401) 终止
    $userId = get_current_user_id();

    return die_json(data: $this->infoRow($userId));
  }

  /**
   * POST /profile/saveSnapshot
   * 把 /profile/info 那一份存进 vb_user_snapshot 留个档。
   *
   * 快照是这儿现读一遍再存的，不收前端传来的那份：页面上摊着的那份可能是几分钟前
   * 拉的，现读的才是此刻库里的样子；也省得一个写接口照单全收客户端塞来的任意 JSON。
   * 所以这个接口没有 body。
   *
   * 这行还没建过也照样存一份空快照 —— 空也是那一刻的真样子，比什么都不留强。
   */
  public function saveSnapshot()
  {
    // 显式注册的 Route::post 拦不住 GET，同 saveList
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    $userId = get_current_user_id();

    $json = json_encode($this->infoRow($userId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return die_json(code: 500, msg: '快照序列化失败');
    }

    // snapshot 那列是 json 类型，直接喂字符串，让 MySQL 自己校验
    $id = Db::name('vb_user_snapshot')->insertGetId([
      'user_id'     => $userId,
      'snapshot'    => $json,
      'create_time' => time(),
    ]);

    return die_json(data: ['id' => $id]);
  }

  /**
   * 取某个用户在 vb_user_app_option 上那一行，去掉两个主键。
   *
   * 没这行就是空数组。info 和 saveSnapshot 共用：摊在页面上的那份和存进快照的那份
   * 必须是同一个东西，不然「看到的」和「存下的」两回事。
   */
  private function infoRow(int $userId): array
  {
    $row = Db::name('vb_user_app_option')
      ->where('user_id', $userId)
      ->find();

    if (!$row) {
      return [];
    }

    // 两个主键不摆出来：这行就是「当前用户那一行」，编号没有可看的
    unset($row['id'], $row['user_id']);

    return $row;
  }

  /**
   * 接口上的字段名 -> [表名, 列名, 认人的列]，只列换了表的。
   *
   * 三段经历在库里的列名都是 profile_ 开头，放在 vb_user 上（早先在 vb_user_app_option），
   * 认人按 id；接口名和表单字段名没变，页面那边不用动。
   * 没写的就是 vb_user_app_option 上的同名列、按 user_id 认人 —— 现在只剩 profile_scopes 一个。
   */
  private const FIELDS = [
    'jobs'      => ['vb_user', 'profile_jobs', 'id'],
    'education' => ['vb_user', 'profile_education', 'id'],
    'residence' => ['vb_user', 'profile_residence', 'id'],
  ];

  /** 字段名查它落在哪张表的哪一列、按哪一列认人 */
  private function fieldOf(string $name): array
  {
    return self::FIELDS[$name] ?? ['vb_user_app_option', $name, 'user_id'];
  }

  /**
   * 三个读接口共用的那一段：认人、取一列出来解析成数组。
   *
   * 没这行、或者这列还是 NULL（建了行但没填过），都当空数组返回 ——
   * 页面上就是「还没有…」，不是加载失败。
   *
   * @param  string $name  接口上的字段名
   */
  private function loadList(string $name)
  {
    // 未登录 / token 无效会在这里 die_json(401) 终止，内容一个字都不返回
    $userId = $this->readUserId();

    [$table, $column, $key] = $this->fieldOf($name);

    $raw = Db::name($table)
      ->where($key, $userId)
      ->value($column);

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
   * @param  string   $name   接口上的字段名，也是表单字段名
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
   * 把一列写回它所在的表。这行没了就现插一行，不然 update 影响 0 行、
   * 接口却照样报「已保存」，页面刷新回来还是空的。
   *
   * 先查一次再决定 update / insert，而不是拿 update 的返回值判：值没变的时候
   * MySQL 的 affected_rows 也是 0，跟「这行不存在」分不开，照那个插会插出重复行
   * （vb_user_app_option 的 user_id 上没有唯一索引，拦不住）。
   *
   * 认人的列跟着表走：vb_user_app_option 按 user_id（Desktop 也在写那张表），
   * vb_user 按 id。
   *
   * @param string $name   接口上的字段名
   * @param string $json   整份数组的紧凑 JSON
   * @param int    $userId  写谁的那一行（当前登录用户）
   */
  private function saveField(string $name, string $json, int $userId): void
  {
    [$table, $column, $key] = $this->fieldOf($name);

    $exists = Db::name($table)
      ->where($key, $userId)
      ->find();

    if ($exists) {
      Db::name($table)->where($key, $userId)->update([$column => $json]);
    } else {
      Db::name($table)->insert([
        $key    => $userId,
        $column => $json,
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
   * 数据在 vb_user_app_option 的 profile_scopes 列（MySQL 的 json 类型），
   * 整份五项存一个对象，跟三段经历那几列一个存法。
   * 原来是 public/json/profile-scopes.json，里面的记录已按同样的语义导进这一列。
   *
   * 读谁的：URL 上带 user_id 就是那个人（展示页 /app/homepage.html?user_id=2
   * 拿它决定卡片露不露 —— 公开范围是主页主人的，不是看的人的），
   * 不带就退回当前登录用户，跟 jobs / education 那几条一个规矩。
   * 写的一律是当前登录用户，跟 saveJobs 那几条一样。
   *
   * 一次交齐五项，不是只交改动的那一项：这一列存的就是整份，
   * 只收改动项的话，剩下四项要么被抹掉、要么得在这儿读出旧值来补，
   * 那才是真麻烦。
   */
  public function scopes()
  {
    if (!request()->isPost()) {
      [$table, $column, $key] = $this->fieldOf('profile_scopes');

      $raw = Db::name($table)
        ->where($key, $this->readUserId())
        ->value($column);

      return die_json(data: ['scopes' => $this->fillScopes(json_decode((string) $raw, true))]);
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

    // 存紧凑 JSON，不带 JSON_PRETTY_PRINT：这一列是给程序读的，不是给人看的。
    // 中文不转义，跟 jobs 那几列一个样
    $json = json_encode($scopes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return die_json(code: 500, msg: '公开范围序列化失败');
    }

    $this->saveField('profile_scopes', $json, $userId);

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

  // ===== 基本资料 =====

  /** 只认这三个值：0 未填 / 1 男 / 2 女，跟页面上那条下拉的三项一一对应 */
  private const SEX_VALUES = [0, 1, 2];

  /** 头像只认这几种图片，落盘时按这个白名单起扩展名 */
  private const AVATAR_EXTS = ['jpg', 'png', 'gif', 'webp'];

  /** 头像大小上限，超了不收 */
  private const AVATAR_MAX_BYTES = 2 * 1024 * 1024;

  /**
   * GET  /profile/basic   读，返回 { display_name, sign, sex, birthday, age_is_public, avatar }
   * POST /profile/basic   写，Body: display_name / sign / sex / birthday / age_is_public / avatar（文件，可以不传）
   *
   * 这几项是 vb_user 自己的列，不在 vb_user_app_option 上：
   *   display_name   名字
   *   sign           签名，没写就是空串（跟 Users::info 那边一样）
   *   sex            性别，0 未填 / 1 男 / 2 女
   *   birthday       date，没填是 null
   *   age_is_public  公开年龄，0 不公开 / 1 公开。年龄是生日算出来的，不由用户填，
   *                  这一列管的只是「主页上露不露」
   *   avatar         public/avatar/ 下的文件名（1.jpg），没传过是 null，由页面退回 0.jpg
   *
   * 写成一条 GET 一条 POST 共用一个 action，跟 scopes() 一个做法：都是单词，
   * 自动路由就认得，不用往 route/app.php 里加。
   *
   * 读谁的：URL 上带 user_id 就是那个人，不带就退回当前登录用户，跟别的读接口一个规矩。
   * 写的一律是当前登录用户（头像按 id 起名，更得是自己那个）。
   */
  public function basic()
  {
    if (request()->isPost()) {
      return $this->saveBasic();
    }

    $user = Db::name('vb_user')
      ->field('display_name,sign,sex,birthday,avatar,age_is_public')
      ->where('id', $this->readUserId())
      ->find();

    // 查不到就直说，跟 Users::info 一个规矩
    if (!$user) {
      return die_json(code: 404, msg: '用户不存在');
    }

    return die_json(data: $this->basicOf($user));
  }

  /**
   * POST /profile/basic 那半边：校验、收头像、写 vb_user。
   *
   * 跟别的写接口一样，先自己挡 GET —— 自动路由没有 405 机制，
   * 不挡的话 GET /profile/basic?display_name=x 一样会把库写掉。
   */
  private function saveBasic()
  {
    $userId = get_current_user_id();

    // 名字必填：主页顶部那行大字就是它，空着整页没人认得是谁
    $name = trim((string) input('param.display_name', ''));
    if ($name === '') {
      return die_json(code: 400, msg: '名字不能为空');
    }

    $sex = (int) input('param.sex', 0);
    if (!in_array($sex, self::SEX_VALUES, true)) {
      return die_json(code: 400, msg: '性别只能是 0（未填）/ 1（男）/ 2（女）');
    }

    // 生日可以留空（= 没填）。填了就得是真实存在的日期：checkdate 会把
    // 1995-02-31 这种挡在外面，光看格式（4-2-2 位数字）挡不住
    $birthday = trim((string) input('param.birthday', ''));
    if ($birthday !== '') {
      $d = array_map('intval', explode('-', $birthday));
      if (count($d) !== 3 || !checkdate($d[1], $d[2], $d[0])) {
        return die_json(code: 400, msg: '生日要写成 1995-03-02 这样的日期');
      }
    }

    $row = [
      'display_name'  => $name,
      // 签名可以空着。没写过就是空串，跟 Users::info 回来的一致
      'sign'          => trim((string) input('param.sign', '')),
      'sex'           => $sex,
      'birthday'      => $birthday === '' ? null : $birthday,
      // 页面上那个勾选框交的是 "1" / "0"（没勾也照样带这个字段）。
      // 认不出就是 0：这个开关只有「公开 / 不公开」，没有填错这一说，
      // 不值得为它弹一句提示
      'age_is_public' => input('param.age_is_public', '0') === '1' ? 1 : 0,
    ];

    // 头像没选就不动这一列：留着库里原来那个文件名。
    // 图片超过 php.ini 的 upload_max_filesize 时，框架在 request()->file() 里
    // 就抛了（抛的还是句英文），拦下来给句人话
    try {
      $file = request()->file('avatar');
    } catch (\Throwable $e) {
      trace('avatar upload rejected: ' . $e->getMessage(), 'error');

      return die_json(code: 400, msg: '头像上传失败，图片别超过 ' . (self::AVATAR_MAX_BYTES / 1024 / 1024) . 'MB');
    }

    if ($file) {
      $row['avatar'] = $this->saveAvatar($file, $userId);
    }

    Db::name('vb_user')->where('id', $userId)->update($row);

    // 回的是写完之后那一份，跟 GET 一个样：头像换了名、生日空着这些
    // 都让页面从库里读，不用自己猜
    return die_json(data: $this->basicOf(
      Db::name('vb_user')
        ->field('display_name,sign,sex,birthday,avatar,age_is_public')
        ->where('id', $userId)
        ->find()
    ));
  }

  /**
   * vb_user 上那几列 -> 接口要的形状。
   *
   * birthday 拿前十个字：date 列取出来是 '1995-03-02'，但框架按 datetime_format
   * 转过之后可能是 '1995-03-02 00:00:00'，<input type="date"> 只认前者。
   * 没填（null）给空串，页面就是空框。
   *
   * @param array<string, mixed>|null $user
   */
  private function basicOf(?array $user): array
  {
    return [
      'display_name'  => (string) ($user['display_name'] ?? ''),
      'sign'          => (string) ($user['sign'] ?? ''),
      'sex'           => (int) ($user['sex'] ?? 0),
      'birthday'      => substr((string) ($user['birthday'] ?? ''), 0, 10),
      // 0 / 1。转成 int 再给页面：字符串 '0' 在那边是真值，勾选框会一直勾着
      'age_is_public' => (int) ($user['age_is_public'] ?? 0),
      'avatar'        => (string) ($user['avatar'] ?? ''),
    ];
  }

  /**
   * 把上传的头像落到 public/avatar/，返回该写进 vb_user.avatar 的文件名。
   *
   * 文件名按 user_id 起（1.jpg），跟盘上原来那张一个规矩：同一个人换头像就覆盖
   * 同一个名字，不会攒下一堆没人引用的文件。代价是换了格式（jpg 换 png）时
   * 旧的那张留在盘上，这个不管。
   *
   * 校验不过就 die_json(400)、挪不过去就 die_json(500)，都不返回。
   * 光看扩展名不够 —— 那是客户端说了算的，所以再过一遍 getimagesize 看内容。
   *
   * @param  \think\file\UploadedFile $file
   * @return string 文件名，不含 public/avatar/ 这一段
   */
  private function saveAvatar($file, int $userId): string
  {
    // 手机上拍的照多半叫 .jpeg，归一成 jpg，免得同一个人两种扩展名各留一张
    $ext = strtolower($file->getOriginalExtension());
    if ($ext === 'jpeg') {
      $ext = 'jpg';
    }

    if (!in_array($ext, self::AVATAR_EXTS, true)) {
      die_json(code: 400, msg: '头像只能是 ' . implode(' / ', self::AVATAR_EXTS) . ' 图片');
    }

    if ($file->getSize() > self::AVATAR_MAX_BYTES) {
      die_json(code: 400, msg: '头像不能超过 ' . (self::AVATAR_MAX_BYTES / 1024 / 1024) . 'MB');
    }

    if (@getimagesize($file->getRealPath()) === false) {
      die_json(code: 400, msg: '这个文件不是图片');
    }

    $name = $userId . '.' . $ext;

    try {
      // 同名直接覆盖：public/avatar/ 下那些静态图就是按 id 起的名
      $file->move(public_path('avatar'), $name);
    } catch (\Throwable $e) {
      trace('saveAvatar failed: ' . $e->getMessage(), 'error');

      die_json(code: 500, msg: '头像保存失败');
    }

    return $name;
  }

  // ===== 账号 =====

  /** 用户名最多 63 个字符。列是 varchar(255) 装得下，这是另定的规矩 */
  private const USERNAME_MAX_LEN = 63;

  /** 用户名只收字母、数字、连字符。中文、空格、下划线这些都不行 */
  private const USERNAME_PATTERN = '/^[A-Za-z0-9-]*$/';

  /**
   * GET  /profile/account   读，返回 { id, username, mobile, email, username_cooldown_days, username_unlock_at }
   * POST /profile/account   写，Body: username
   *
   * 这几项也都是 vb_user 自己的列：
   *   id        主键，只读。username 没设过时主页资料头显示的就是它
   *   username  展示名，可以留空。空着就是「没设过」，资料头那儿同样退回 id
   *   mobile    手机号，只读。登录凭据，这一页只显示不给改
   *   email     安全邮箱，只读展示；绑定 / 改绑走 sendEmailCode + bindEmail，
   *             验证码发到新地址，验过了才写库
   *
   * 读的多带一个 username_cooldown_days：改名弹窗上那句「每几天只能改一次」要按它拼，
   * 写死在页面上就会跟库里的配置对不上。没配就是 0，页面那边据此把那句话藏掉。
   *
   * 还多带一个 username_unlock_at：上次改名还没满冷静期的话，这里是解锁那天（Y年n月j日，
   * 跟 saveAccount() 报错时一个格式），弹窗拿它多提示一句「X后可修改」；能改了就是空串。
   *
   * 用户名的规矩：最多 63 个字符（下面那个常量），再合 usernameError() 那三条 ——
   * 字母数字连字符、不能纯数字、不能拿连字符打头收尾。留空不算违规，那是「没设过」。
   *
   * 名字是占住的：vb_user.username 上有唯一约束，写之前先自己查一遍挡掉（不查就是撞库回 500）；
   * 进过 vb_user_username_record 的名字归第一个人，之后库里没人叫也还是要不到。
   *
   * 改名还有冷静期，天数取 vb_system_option.USERNAME_CHANGE_COOLDOWN_DAYS（没配就不限，见 saveAccount()）。
   * 值没变的保存不算改名、不拦。
   *
   * 写成一条 GET 一条 POST 共用一个 action，跟 scopes() / basic() 一个做法：都是单词，
   * 自动路由就认得，不用往 route/app.php 里加。
   *
   * 读谁的：URL 上带 user_id 就是那个人，不带就退回当前登录用户，跟别的读接口一个规矩。
   * 写的一律是当前登录用户。
   */
  public function account()
  {
    if (request()->isPost()) {
      return $this->saveAccount();
    }

    $userId = $this->readUserId();

    $user = Db::name('vb_user')
      ->field('id,username,mobile,email')
      ->where('id', $userId)
      ->find();

    // 查不到就直说，跟 basic() 一个规矩
    if (!$user) {
      return die_json(code: 404, msg: '用户不存在');
    }

    $cooldownDays = $this->usernameChangeCooldownDays();
    $unlockAt     = $this->usernameChangeUnlockAt((int) $user['id'], $cooldownDays);

    return die_json(data: [
      'id'       => (int) $user['id'],
      'username' => (string) $user['username'],
      // 手机号，只读。没设过就是空串
      'mobile'   => (string) $user['mobile'],
      // 安全邮箱只有本人能看到：这个接口带 user_id 时能读别人的手机号，
      // 邮箱是绑定凭据，不再跟着一起摊出去
      'email'    => $userId === get_current_user_id() ? (string) $user['email'] : '',
      // 页面拿它拼那句冷静期提示，不写死在天数上
      'username_cooldown_days' => $cooldownDays,
      // 还没到能改的时候就是那天（跟 saveAccount() 报错时一个格式），能改了就是空串
      'username_unlock_at'     => $unlockAt ? date('Y年n月j日', $unlockAt) : '',
    ]);
  }

  /**
   * POST /profile/account 那半边：校验、写 vb_user。
   *
   * 跟别的写接口一样，先自己挡 GET —— 自动路由没有 405 机制，
   * 不挡的话 GET /profile/account?username=x 一样会把库写掉。
   */
  private function saveAccount()
  {
    $userId = get_current_user_id();

    // 可以留空：空着就是「没设过」，主页资料头那边退回显示 id
    $username = trim((string) input('param.username', ''));

    // 按字符数算不按字节（所以用 mb_ 那套）：规矩说的是「63 个字符」
    if (mb_strlen($username) > self::USERNAME_MAX_LEN) {
      return die_json(code: 400, msg: '用户名不能超过 ' . self::USERNAME_MAX_LEN . ' 个字符');
    }

    $err = $this->usernameError($username);
    if ($err) {
      return die_json(code: 400, msg: $err);
    }

    // 两次改名之间要隔 vb_system_option.USERNAME_CHANGE_COOLDOWN_DAYS 天，没配这个 option 就不限。
    // 值没变的保存（点开弹窗什么都没改就按保存）不算改名，放过去 —— 那种保存只是刷新
    // change_time，拦了就成了「一存就锁死」
    if ($username !== $this->currentUsername($userId)) {
      $cooldownDays = $this->usernameChangeCooldownDays();
      $unlockAt     = $this->usernameChangeUnlockAt($userId, $cooldownDays);

      if ($unlockAt) {
        return die_json(code: 400, msg: '用户名 ' . $cooldownDays . ' 天内只能改 1 次，'
          . date('Y年n月j日', $unlockAt) . '后可修改');
      }
    }

    // 名字被别人占着就改不过去。得挡在下面 update 之前：
    // 先改了 vb_user 再回错，库就已经被动过了
    if ($username !== '' && $this->usernameTakenByOther($userId, $username)) {
      return die_json(code: 400, msg: '用户名被占用');
    }

    Db::name('vb_user')->where('id', $userId)->update(['username' => $username]);

    // 存下了才记一笔。空的不记：那是「没设过」，不是用过的名字
    if ($username !== '') {
      $this->recordUsername($userId, $username);
    }

    // 回的是写完之后那一份，跟 GET 一个样。冷静期那两项也带上：
    // 刚改完名的人这一下就进了冷静期，弹窗再开时得提示得出来，
    // 不然还按开页面时那份显示，看着像是随时能再改
    $cooldownDays = $this->usernameChangeCooldownDays();
    $unlockAt     = $this->usernameChangeUnlockAt($userId, $cooldownDays);

    return die_json(data: [
      'id'       => $userId,
      'username' => $username,
      'username_cooldown_days' => $cooldownDays,
      'username_unlock_at'     => $unlockAt ? date('Y年n月j日', $unlockAt) : '',
    ]);
  }

  /** 当前用户在 vb_user 上现在挂着的名字。没设过就是空串，跟别处的口径一致 */
  private function currentUsername(int $userId): string
  {
    return (string) Db::name('vb_user')->where('id', $userId)->value('username');
  }

  /**
   * 两次改名中间隔多少天，取 vb_system_option.USERNAME_CHANGE_COOLDOWN_DAYS。
   *
   * 没配就是不限制：那行没有、value 空着、或写了个不是正整数的，取出来都是 0 或负数，
   * 下面算出来的解锁时刻在过去，等于放行。一天按 86400 秒算，不按自然日。
   */
  private function usernameChangeCooldownDays(): int
  {
    return (int) option_value('USERNAME_CHANGE_COOLDOWN_DAYS');
  }

  /**
   * 冷静期什么时候解 —— 现在就能改返回 null，还锁着返回能改的那一刻的时间戳（拿来报给用户）。
   *
   * 看 record 里当前用户所有行的最大 change_time，那就是他上一次保存名字的时刻：
   * 改过几次就有几行，只有最新那行的时间有意义。
   *
   * 一行都没有（名字还没设过）就返回 null —— 头一次起名不该被自己的历史挡住。
   */
  private function usernameChangeUnlockAt(int $userId, int $cooldownDays): ?int
  {
    $last = Db::name('vb_user_username_record')
      ->where('user_id', $userId)
      ->max('change_time');

    if (!$last) {
      return null;
    }

    $unlockAt = (int) $last + $cooldownDays * 86400;

    return $unlockAt > time() ? $unlockAt : null;
  }

  /**
   * 这个名字别人占着吗 —— 现在有人在用，或者以前用过、记在 record 里。
   *
   * 两条都得问，缺一条就漏：
   *   vb_user     username 上有唯一约束，不先问就是 update 撞库、回 500
   *   record      名字一进这张表就归第一个人，库里眼下没人叫也算被人占了
   *
   * 调用方得在写 vb_user 之前问，问出 true 整个别写。
   * username 上都是唯一索引，最多一行，find() 够了。
   */
  private function usernameTakenByOther(int $userId, string $username): bool
  {
    $taken = Db::name('vb_user')
      ->where('username', $username)
      ->where('id', '<>', $userId)
      ->find();

    if ($taken) {
      return true;
    }

    $row = Db::name('vb_user_username_record')
      ->where('username', $username)
      ->find();

    return $row && (int) $row['user_id'] !== $userId;
  }

  /**
   * 把这次存下的用户名记进 vb_user_username_record：谁用的、什么时候开始的。
   *
   * 一个名字一行，username 上有唯一索引，所以先查再插，不能直接 insert。
   * 已经有的行必然是自己那行（别人的上面已经挡掉了），只把 change_time 顶到这次保存：
   * 每次保存都刷新它，同名反复保存也刷新。
   *
   * create_time 只在头一次落库时写，之后不动。
   */
  private function recordUsername(int $userId, string $username): void
  {
    $now = time();

    $exists = Db::name('vb_user_username_record')
      ->where('username', $username)
      ->find();

    if ($exists) {
      Db::name('vb_user_username_record')
        ->where('username', $username)
        ->update(['change_time' => $now]);

      return;
    }

    Db::name('vb_user_username_record')->insert([
      'username'    => $username,
      'user_id'     => $userId,
      'create_time' => $now,
      'change_time' => $now,
    ]);
  }

  /**
   * 用户名的三条规矩，合规则返回 null，不合规返回该提示的那句话。
   *
   * 前端弹窗自己一个字都不判，原样发过来：不合规时 toast 出来的就是这儿回的话，
   * 弹窗不关，改完再存一次就是。
   * 留空不算违规——空着就是「没设过」，主页资料头那边会退回显示 id。
   */
  private function usernameError(string $username): ?string
  {
    if ($username === '') {
      return null;
    }

    if (!preg_match(self::USERNAME_PATTERN, $username)) {
      return '用户名只能用字母、数字和连字符 -';
    }

    // 纯数字的名字像个 id，跟主页上到处显示的 id 混起来分不清
    if (preg_match('/^[0-9]+$/', $username)) {
      return '用户名不能是纯数字';
    }

    if ($username[0] === '-' || substr($username, -1) === '-') {
      return '用户名不能以连字符开头或结尾';
    }

    return null;
  }

  // ===== 安全邮箱 =====

  /** 验证码有效期，跟登录短信一样 5 分钟 */
  private const EMAIL_CODE_TTL = 300;

  /** 两次发信至少隔这么久，防着连点，也少给邮件服务器添麻烦 */
  private const EMAIL_CODE_COOLDOWN = 60;

  /**
   * POST /profile/sendEmailCode
   * Body: email
   *
   * 给要绑的地址发一封 6 位验证码。一个用户只留一份待验证的码，重发就覆盖，
   * 存在 vb_user_email_code（user_id 上唯一）。
   *
   * 发信之前先查这个邮箱有没有被别人绑走：不然白让人等一封邮件，填完才说不行。
   */
  public function sendEmailCode()
  {
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    $userId = get_current_user_id();
    $email  = $this->normalizeEmail((string) input('param.email', ''));

    $err = $this->emailError($email);
    if ($err) {
      return die_json(code: 400, msg: $err);
    }

    // 没配 SMTP 的话发不出去，早点说清楚：不然用户只会看到「发送失败，稍后再试」
    if (!Mailer::configured()) {
      return die_json(code: 500, msg: '邮件服务未配置，请联系管理员');
    }

    if ($this->emailTakenByOther($userId, $email)) {
      return die_json(code: 400, msg: '这个邮箱已经绑在别的账号上了');
    }

    // 冷却期按上一次发信算，不区分发给哪个地址：都是同一个账号在发
    $row = Db::name('vb_user_email_code')->where('user_id', $userId)->find();
    if ($row) {
      $wait = (int) $row['create_time'] + self::EMAIL_CODE_COOLDOWN - time();
      if ($wait > 0) {
        return die_json(code: 400, msg: '验证码刚发过，' . $wait . ' 秒后再试');
      }
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $now  = time();

    if ($row) {
      Db::name('vb_user_email_code')
        ->where('id', $row['id'])
        ->update([
          'email'       => $email,
          'code'        => $code,
          'create_time' => $now,
        ]);
    } else {
      Db::name('vb_user_email_code')->insert([
        'user_id'     => $userId,
        'email'       => $email,
        'code'        => $code,
        'create_time' => $now,
      ]);
    }

    try {
      Mailer::send(
        $email,
        '绑定安全邮箱',
        '你的验证码是 ' . $code . '，' . (int) (self::EMAIL_CODE_TTL / 60) . ' 分钟内有效。'
          . "\n\n如果这不是你本人操作的，忽略这封信就行。"
      );
    } catch (\Throwable $e) {
      trace('email code send failed: ' . $e->getMessage(), 'error');

      // 没发出去就把码删掉：留着的话冷却期会挡住用户立刻重试
      Db::name('vb_user_email_code')->where('user_id', $userId)->delete();

      return die_json(code: 500, msg: '验证码发送失败，请稍后再试');
    }

    return die_json(msg: '验证码已发送', data: ['cooldown' => self::EMAIL_CODE_COOLDOWN]);
  }

  /**
   * POST /profile/bindEmail
   * Body: email, code
   *
   * 核对验证码，对了就写 vb_user.email。改绑也走这条：验证的是新地址，
   * 老地址不参与 —— 能收到新地址的信就说明新地址是本人的。
   */
  public function bindEmail()
  {
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    $userId = get_current_user_id();
    $email  = $this->normalizeEmail((string) input('param.email', ''));
    $code   = trim((string) input('param.code', ''));

    $err = $this->emailError($email);
    if ($err) {
      return die_json(code: 400, msg: $err);
    }

    if (!preg_match('/^\d{6}$/', $code)) {
      return die_json(code: 400, msg: '验证码要写 6 位数字');
    }

    $row = Db::name('vb_user_email_code')->where('user_id', $userId)->find();
    if (!$row) {
      return die_json(code: 400, msg: '请先获取验证码');
    }

    if ((int) $row['create_time'] + self::EMAIL_CODE_TTL < time()) {
      Db::name('vb_user_email_code')->where('user_id', $userId)->delete();

      return die_json(code: 400, msg: '验证码已过期，请重新获取');
    }

    // 码是发给那个地址的，换个地址再交同一个码不算数
    if ($row['email'] !== $email || !hash_equals((string) $row['code'], $code)) {
      return die_json(code: 400, msg: '验证码错误');
    }

    // 发信之后到现在可能被别人绑走了：发信时查过一遍，写之前再查一遍
    if ($this->emailTakenByOther($userId, $email)) {
      return die_json(code: 400, msg: '这个邮箱已经绑在别的账号上了');
    }

    Db::name('vb_user')->where('id', $userId)->update(['email' => $email]);

    // 用完即焚，免得同一个码反复交
    Db::name('vb_user_email_code')->where('user_id', $userId)->delete();

    system_log($userId, '安全邮箱', $email);

    return die_json(data: ['email' => $email]);
  }

  /**
   * 邮箱归一：去空白、统一小写。
   *
   * 严格说 @ 前面那段大小写敏感，但主流邮箱都按不区分处理；
   * 不归一的话 Foo@x.com 和 foo@x.com 会被当成两个地址，查重就漏了。
   */
  private function normalizeEmail(string $email): string
  {
    return strtolower(trim($email));
  }

  /** 邮箱的规矩，合规返回 null，不合规返回该提示的那句话 */
  private function emailError(string $email): ?string
  {
    if ($email === '') {
      return '邮箱不能为空';
    }

    if (mb_strlen($email) > 255) {
      return '邮箱太长了';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return '邮箱格式不对';
    }

    return null;
  }

  /** 这个邮箱被别的账号绑着吗 */
  private function emailTakenByOther(int $userId, string $email): bool
  {
    return (bool) Db::name('vb_user')
      ->where('email', $email)
      ->where('id', '<>', $userId)
      ->find();
  }
}
