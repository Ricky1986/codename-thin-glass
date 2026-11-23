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
}
