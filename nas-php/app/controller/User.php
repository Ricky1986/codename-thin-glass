<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 用户的公开页。
 *
 * GET /user/:user  ->  view/user/show.html
 * 路径上可以是用户名（/user/RickyC），也可以是用户 id（/user/1）。
 *
 * 两者不会撞：用户名的规矩里纯数字是不允许的（见 Profile::usernameError），
 * 所以一段纯数字只可能是 id，其余都当用户名查。
 *
 * 用户名里可以有连字符（见 Profile 那边的用户名规则），默认的 [\w\.]+ 认不出来，
 * 所以 route/app.php 里给这条单独写了 pattern，不走控制器自动映射。
 *
 * vb_user.username 上有唯一索引，按它查最多一行；没设过用户名的用户在库里是空串，
 * 按用户名进不来 —— pattern 至少要一个字符。
 */
class User extends BaseController
{
  /**
   * GET /user/:user
   * 按用户名或 id 查出这个人，交给视图显示。
   */
  public function show(string $user)
  {
    // ctype_digit 只认纯数字串：'1' 走 id，'RickyC' / 'abc1' 走用户名
    $query = Db::name('vb_user')->field('id,username,display_name,avatar,sign,sex');

    $row = ctype_digit($user)
      ? $query->where('id', (int) $user)->find()
      : $query->where('username', $user)->find();

    // 这个人不存在就让框架回 404，不渲染一个 id 空着、看着像加载失败的页面
    if (!$row) {
      abort(404, '用户不存在');
    }

    $id = (int) $row['id'];
    $username = trim((string) $row['username']);

    // 展示名按主页那份规矩退回：显示名没设过用 username，都没设过用 #id，
    // 免得卡片上名字那行空着
    $name = trim((string) $row['display_name']);
    if ($name === '') {
      $name = $username;
    }
    if ($name === '') {
      $name = '#' . $id;
    }

    return view('show', [
      'id'           => $id,
      // 页面上那个「ID」标签：设过用户名的就显示用户名，没设过才退回数字 id
      'id_text'      => $username !== '' ? $username : (string) $id,
      'display_name' => $name,
      // 名字右边的性别符号：0 未填 / 1 男 / 2 女，没填就不显示
      'sex_text'     => [1 => '♂️', 2 => '♀️'][(int) $row['sex']] ?? '',
      // 个人简介那一段：签名，没写过就是空串
      'sign'         => trim((string) $row['sign']),
      // avatar 存的是 public/avatar/ 下的文件名，空（没传过）就用 0.jpg
      'avatar'       => $row['avatar'] ?: '0.jpg',
    ]);
  }
}
