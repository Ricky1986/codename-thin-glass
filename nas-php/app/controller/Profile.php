<?php

namespace app\controller;

use app\BaseController;

/**
 * 个人主页（简历）的接口。
 *
 * 页面本身都是纯静态文件，不经过这里：
 *   public/profile.html       展示，自己 fetch /profile/ 下的那几个 json
 *   public/profile-edit.html  编辑，读同一批 json，保存走下面的接口
 * 所以这边只有数据，没有 view()。
 *
 * 几个保存接口是一套：Body 里各带一个 JSON 字符串，内容是整份数组
 * （软删的那些也在里面），校验过之后原样覆盖写回对应的 json 文件。
 */
class Profile extends BaseController
{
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
   * 几个保存接口共用的那一段：挡 GET、认人、校验、写文件、数一遍还在几条。
   *
   * 收 JSON 字符串而不是让框架解析嵌套表单：前端本来就是 URLSearchParams
   * 表单编码（跟 tiku.html 一样），塞一个字符串最稳，不用赌框架对 [] 嵌套的解析。
   *
   * @param  string   $name    json 文件名（去掉后缀），也是表单字段名
   * @param  string   $label   出错提示里用的中文名
   * @param  callable $check  校验函数，返回规整后的数组
   */
  private function saveList(string $name, string $label, callable $check)
  {
    // 显式注册的 Route::post 拦不住 GET：框架按请求方法过滤规则，GET 匹配不到那条
    // POST 规则就 fall through 到控制器自动映射，全框架没有 405 机制。不自己挡的话
    // GET /profile/saveJobs?jobs=... 一样会把文件写掉（同 Manage::save）
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    // 未登录 / token 无效会在这里 die_json(401) 终止，跟别的写接口一个规矩
    get_current_user_id();

    $list = $check(input('param.' . $name, ''));

    $json = json_encode(
      $list,
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
      return die_json(code: 500, msg: $label . '序列化失败');
    }

    // json_encode 不带结尾换行，文件原本是有的。这里必须写死 "\n"：
    // PHP_EOL 在 Windows 上是 \r\n，补上去文件就变 CRLF 了
    $json .= "\n";

    $file = $this->app->getRootPath() . 'public/profile/' . $name . '.json';

    // 先写临时文件再 rename 覆盖。展示页是直接读这个文件的，就地往上写的话
    // 正好读到写了一半的内容，页面那边就是 JSON 解析失败
    $tmp = $file . '.tmp';
    if (file_put_contents($tmp, $json) === false || !rename($tmp, $file)) {
      @unlink($tmp);
      return die_json(code: 500, msg: '写入 ' . $name . '.json 失败，看看 public/profile/ 的目录权限');
    }

    // 「共 N 段」只算还在的：软删的那些照样留在文件里，不能算进去
    $alive = 0;
    foreach ($list as $item) {
      if (!$item['is_deleted']) {
        $alive++;
      }
    }

    return die_json(data: ['count' => $alive]);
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
}
