<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 用户的公开页。
 *
 * GET /user/:username  ->  view/user/show.html
 *
 * 用户名里可以有连字符（见 Profile 那边的用户名规则），默认的 [\w\.]+ 认不出来，
 * 所以 route/app.php 里给这条单独写了 pattern，不走控制器自动映射。
 *
 * 只认用户名，不认 id：vb_user.username 上有唯一索引，最多查出一行。
 * 没设过用户名的用户在库里是空串，进不了这条路由 —— pattern 至少要一个字符。
 */
class User extends BaseController
{
  /**
   * GET /user/:username
   * 按用户名查出这个人的 id，交给视图显示。
   */
  public function show(string $username)
  {
    $user = Db::name('vb_user')
      ->field('id,username')
      ->where('username', $username)
      ->find();

    // 用户名不存在就让框架回 404，不渲染一个 id 空着、看着像加载失败的页面
    if (!$user) {
      abort(404, '用户不存在');
    }

    return view('show', [
      'id'       => (int) $user['id'],
      'username' => $user['username'],
    ]);
  }
}
