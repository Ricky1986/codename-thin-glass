<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class QuestionBank extends BaseController
{
  /**
   * 题库首页。
   *
   * 不查库，页面的渲染和数据库解耦，库挂了页面照样能开（和桌面页 Index::index 一个思路）。
   * 表结构见 sql/question_bank.sql。
   */
  public function index()
  {
    return view();
  }

  /**
   * GET /question_bank/list
   * 当前用户的题目，新的在前
   */
  public function list()
  {
    $userId = get_current_user_id();

    $data = Db::name('vb_question')
      ->where('user_id', $userId)
      ->order('id', 'desc')
      ->select()
      ->toArray();

    return die_json(data: $data);
  }

  /**
   * POST /question_bank/save
   * Body: { question, answer }
   *
   * 题目就这两部分，都是字符串。
   */
  public function save()
  {
    $userId = get_current_user_id();

    // trim 之后再判空：全是空白的题目存进去，列表里就是一行看不见的东西，既没法看也没法认
    $question = trim((string) input('param.question'));
    $answer = trim((string) input('param.answer'));

    if ($question === '') {
      return die_json(code: 400, msg: '题目不能为空');
    }
    if ($answer === '') {
      return die_json(code: 400, msg: '答案不能为空');
    }

    $now = intval(microtime(1) * 1000);

    $id = Db::name('vb_question')->insertGetId([
      'user_id' => $userId,
      'question' => $question,
      'answer' => $answer,
      'created_time' => $now,
      'updated_time' => $now,
    ]);

    return die_json(data: ['id' => $id]);
  }
}
