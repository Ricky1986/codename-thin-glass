<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Tiku extends BaseController
{
  /**
   * 题库首页。
   *
   * 不查库，页面的渲染和数据库解耦，库挂了页面照样能开（和桌面页 Index::index 一个思路）。
   * 表结构见 sql/tiku.sql。
   */
  public function index()
  {
    return view();
  }

  /**
   * GET /tiku/list
   * 当前用户的题目，新的在前。
   *
   * module_id 不传或传 0 就是「全部模块」；老数据(加模块字段之前建的)都在 module_id=0，
   * 所以它们只在「全部」下出现。
   */
  public function list()
  {
    $userId = get_current_user_id();
    $moduleId = intval(input('param.module_id', 0));

    $query = Db::name('vb_question')->where('user_id', $userId);
    if ($moduleId > 0) {
      $query->where('module_id', $moduleId);
    }

    $data = $query->order('id', 'desc')->select()->toArray();

    return die_json(data: $data);
  }

  /**
   * GET /tiku/modules
   * 当前用户的模块列表，顺序就是建的先后（下拉里不跳来跳去）
   */
  public function modules()
  {
    $userId = get_current_user_id();

    $data = Db::name('vb_module')
      ->where('user_id', $userId)
      ->order('id', 'asc')
      ->select()
      ->toArray();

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
   * POST /tiku/save
   * Body: { question, answer, module_id }
   *
   * 题目就「题目」「答案」两部分，都是字符串，外加一个所属模块。
   */
  public function save()
  {
    $userId = get_current_user_id();

    // trim 之后再判空：全是空白的题目存进去，列表里就是一行看不见的东西，既没法看也没法认
    $question = trim((string) input('param.question'));
    $answer = trim((string) input('param.answer'));
    $moduleId = intval(input('param.module_id', 0));

    if ($question === '') {
      return die_json(code: 400, msg: '题目不能为空');
    }
    if ($answer === '') {
      return die_json(code: 400, msg: '答案不能为空');
    }

    // 必须落到自己名下的模块：不校验的话，构造个 module_id 就能把题塞进别人的模块
    if ($moduleId <= 0) {
      return die_json(code: 400, msg: '请选择模块');
    }
    $module = Db::name('vb_module')->where('id', $moduleId)->where('user_id', $userId)->find();
    if (!$module) {
      return die_json(code: 400, msg: '模块不存在');
    }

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
}
