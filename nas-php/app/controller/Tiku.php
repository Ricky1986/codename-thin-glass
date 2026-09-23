<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 题库的接口。
 *
 * 页面本身是 public/tiku.html，一个纯静态文件，不经过这里 —— 它自己用 Vue 取下面的接口，
 * 所以这边只有数据，没有 view()。表结构见 sql/tiku.sql。
 */
class Tiku extends BaseController
{
  /**
   * GET /tiku/list
   * 当前用户的题目，新的在前。
   *
   * module_id 支持多个，逗号分隔（左栏勾几个就筛几个）；传空串 = 全部模块。
   *
   * 0 是合法值，对应左栏那个「默认」：加模块字段之前建的老数据都在 module_id=0。
   * 所以不能拿 0 当「全部」用，不筛只有「传空」这一种走法。
   */
  public function list()
  {
    $userId = get_current_user_id();
    $raw = trim((string) input('param.module_id', ''));

    $query = Db::name('vb_question')->where('user_id', $userId);

    // "3,7"、"0"、"" 都能吃。空串跟 "0" 是两回事，别混
    if ($raw !== '') {
      $query->whereIn('module_id', array_map('intval', explode(',', $raw)));
    }

    $data = $query->order('id', 'desc')->select()->toArray();

    return die_json(data: $data);
  }

  /**
   * GET /tiku/modules
   * 当前用户的模块列表，顺序就是建的先后（下拉里不跳来跳去）。
   *
   * 每项多带一个 count：这个模块下有几道题，左栏模块名后面要显示。
   */
  public function modules()
  {
    $userId = get_current_user_id();

    $data = Db::name('vb_module')
      ->where('user_id', $userId)
      ->order('id', 'asc')
      ->select()
      ->toArray();

    // 一次 GROUP BY 把所有模块的题数一起取回来，比在循环里逐个 count 少 N 次查询。
    // 模块一个都没有就不查了：whereIn 空数组拼出来的 SQL 没意义
    $counts = [];
    if ($data) {
      $rows = Db::name('vb_question')
        ->where('user_id', $userId)
        ->whereIn('module_id', array_column($data, 'id'))
        ->field(['module_id', Db::raw('count(*) as cnt')])
        ->group('module_id')
        ->select()
        ->toArray();

      $counts = array_column($rows, 'cnt', 'module_id');
    }

    foreach ($data as &$item) {
      // 一道题都没有的模块不会出现在 GROUP BY 结果里，这里补 0
      $item['count'] = intval($counts[$item['id']] ?? 0);
    }
    unset($item);

    return die_json(data: $data);
  }

  /**
   * POST /tiku/saveModule
   * Body: { name }
   */
  public function saveModule()
  {
    $userId = get_current_user_id();
    $name = trim((string) input('param.name'));

    if ($name === '') {
      return die_json(code: 400, msg: '模块名不能为空');
    }
    // 列宽 varchar(50)，按字符数算，超了让 MySQL 截断不如直接拦住
    if (mb_strlen($name) > 50) {
      return die_json(code: 400, msg: '模块名最多 50 个字');
    }

    // 先查一次是为了给出人话的提示；查完到插入之间还有窗口，兜底靠 uk_user_name
    $exists = Db::name('vb_module')->where('user_id', $userId)->where('name', $name)->find();
    if ($exists) {
      return die_json(code: 400, msg: '模块「' . $name . '」已经存在');
    }

    $now = intval(microtime(1) * 1000);

    try {
      $id = Db::name('vb_module')->insertGetId([
        'user_id' => $userId,
        'name' => $name,
        'created_time' => $now,
        'updated_time' => $now,
      ]);
    } catch (\Throwable $e) {
      // 并发下被别处抢先插了同一个名字，唯一键会在这里拦下来
      return die_json(code: 400, msg: '模块「' . $name . '」已经存在');
    }

    return die_json(data: ['id' => $id, 'name' => $name]);
  }

  /**
   * 题目和所属模块的校验，save/update 共用。不过关就在这里 die_json 掉，过了返回 trim 好的值。
   *
   * 抽出来是因为两处口径必须一模一样：能存进去的题编辑时存不进去（或者反过来），
   * 用户只会觉得这页有毛病。die_json 会 die，所以返回类型上看着会继续往下走，实际不会。
   *
   * @return array{0: string, 1: string, 2: int} [题目, 答案, module_id]
   */
  private function checkForm(int $userId): array
  {
    // trim 之后再判空：全是空白的题目存进去，列表里就是一行看不见的东西，既没法看也没法认
    $question = trim((string) input('param.question'));
    $answer = trim((string) input('param.answer'));
    $moduleId = intval(input('param.module_id', 0));

    if ($question === '') {
      die_json(code: 400, msg: '题目不能为空');
    }
    if ($answer === '') {
      die_json(code: 400, msg: '答案不能为空');
    }

    // 必须落到自己名下的模块：不校验的话，构造个 module_id 就能把题塞进别人的模块
    if ($moduleId <= 0) {
      die_json(code: 400, msg: '请选择模块');
    }
    $module = Db::name('vb_module')->where('id', $moduleId)->where('user_id', $userId)->find();
    if (!$module) {
      die_json(code: 400, msg: '模块不存在');
    }

    return [$question, $answer, $moduleId];
  }

  /**
   * POST /tiku/save
   * Body: { question, answer, module_id }
   *
   * 题目就「题目」「答案」两部分，都是字符串，外加一个所属模块。
   */
  public function save()
  {
    $userId = get_current_user_id();

    [$question, $answer, $moduleId] = $this->checkForm($userId);

    $now = intval(microtime(1) * 1000);

    $id = Db::name('vb_question')->insertGetId([
      'user_id' => $userId,
      'module_id' => $moduleId,
      'question' => $question,
      'answer' => $answer,
      'created_time' => $now,
      'updated_time' => $now,
    ]);

    return die_json(data: ['id' => $id]);
  }

  /**
   * POST /tiku/update
   * Body: { id, question, answer, module_id }
   *
   * 改自己名下的题。校验跟 save 走同一套 checkForm。
   */
  public function update()
  {
    $userId = get_current_user_id();
    $id = intval(input('param.id'));

    [$question, $answer, $moduleId] = $this->checkForm($userId);

    // 带 user_id 一起查：只按 id 查、不校验归属的话，构造个 id 就能改别人的题
    $exists = Db::name('vb_question')->where('id', $id)->where('user_id', $userId)->find();
    if (!$exists) {
      return die_json(code: 400, msg: '题目不存在');
    }

    Db::name('vb_question')
      ->where('id', $id)
      ->where('user_id', $userId)
      ->update([
        'question' => $question,
        'answer' => $answer,
        'module_id' => $moduleId,
        'updated_time' => intval(microtime(1) * 1000),
      ]);

    return die_json();
  }
}
