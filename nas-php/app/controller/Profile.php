<?php

namespace app\controller;

use app\BaseController;

/**
 * 个人主页（简历）的接口。
 *
 * 页面本身都是纯静态文件，不经过这里：
 *   public/profile.html       展示，自己 fetch /profile/jobs.json
 *   public/profile-edit.html  编辑，读同一个 json，保存走下面这个接口
 * 所以这边只有数据，没有 view()。
 */
class Profile extends BaseController
{
  /**
   * POST /profile/saveJobs
   * Body: jobs = 一个 JSON 字符串，内容是工作经历数组
   *
   * 收 JSON 字符串而不是让框架解析嵌套表单：前端本来就是 URLSearchParams
   * 表单编码（跟 tiku.html 一样），塞一个字符串最稳，不用赌框架对 [] 嵌套的解析。
   *
   * 传上来的就是整份（软删的那些也在里面），原样覆盖写回。
   *
   * 存回 public/profile/jobs.json，格式跟手写的一样（4 空格缩进、中文不转义）。
   */
  public function saveJobs()
  {
    // 显式注册的 Route::post 拦不住 GET：框架按请求方法过滤规则，GET 匹配不到那条
    // POST 规则就 fall through 到控制器自动映射，全框架没有 405 机制。不自己挡的话
    // GET /profile/saveJobs?jobs=... 一样会把文件写掉（同 Manage::save）
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '该接口仅支持 POST');
    }

    // 未登录 / token 无效会在这里 die_json(401) 终止，跟别的写接口一个规矩
    get_current_user_id();

    $jobs = $this->checkJobs(input('param.jobs', ''));

    $json = json_encode(
      $jobs,
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
      return die_json(code: 500, msg: '工作经历序列化失败');
    }

    // json_encode 不带结尾换行，文件原本是有的。这里必须写死 "\n"：
    // PHP_EOL 在 Windows 上是 \r\n，补上去文件就变 CRLF 了
    $json .= "\n";

    $file = $this->app->getRootPath() . 'public/profile/jobs.json';

    // 先写临时文件再 rename 覆盖。展示页是直接读这个文件的，就地往上写的话
    // 正好读到写了一半的内容，页面那边就是 JSON 解析失败
    $tmp = $file . '.tmp';
    if (file_put_contents($tmp, $json) === false || !rename($tmp, $file)) {
      @unlink($tmp);
      return die_json(code: 500, msg: '写入 jobs.json 失败，看看 public/profile/ 的目录权限');
    }

    // 「共 N 段」只算还在的：软删的那些照样留在文件里，不能算进去
    $alive = 0;
    foreach ($jobs as $job) {
      if (!$job['is_deleted']) {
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
