<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

// 原来的 index()（渲染一个只写着 "user" 的占位页）已随 view/users/index.tp.php 一并删除，
// /users 这个路由不存在了。
// chat() 渲染的 view/users/chat.tp.php 也已经删掉，页面搬去了 public/app/members.html，
// 这个 action 只剩个壳（调用会报模板不存在），等确认没人再访问 /users/chat 就可以删。
class Users extends BaseController
{
  function chat()
  {
    return view();
  }

  /**
   * GET /users/members
   * 全员列表，供 public/app/members.html 渲染。
   *
   * 白名单取列，不用 select *：vb_user 上有 mobile 是手机号，
   * 不是该发到每个登录用户浏览器里的东西。
   * 展示名 = username（登录接口返回的就是它），没设过才退回 display_name。
   * avatar 是 public/avatar/ 下的文件名（1.jpg），空了就是没传过，由页面退回 0.jpg。
   * sign 是签名，没写就是空的，卡片上那行按空处理不显示。
   * create_at 是注册时间，unix 秒，没记录是 0/null。
   */
  function members()
  {
    get_current_user_id();

    $users = Db::name('vb_user')
      ->field('id,username,display_name,avatar,sign,create_at')
      ->order('id', 'asc')
      ->select()
      ->toArray();

    die_json(200, 'success', $users);
  }

  /**
   * GET /users/count
   * vb_user 的行数，给设置页「用户信息」那张卡上的「用户数」用。
   *
   * 只回一个数，不带用户字段：要的是人数，members() 那套白名单取列在这儿没东西可取。
   */
  function count()
  {
    get_current_user_id();

    die_json(200, 'success', ['count' => (int) Db::name('vb_user')->count()]);
  }

  /**
   * GET /users/info
   * 单个用户的展示信息，供 public/app/homepage.html 渲染头部。
   *
   * URL 上带 user_id 就是那个人（/app/homepage.html?user_id=2），
   * 带 username 也认（用户主页地址 /RickyC 走这条），两个都给时 user_id 优先；
   * 都不带就是当前登录用户。
   *
   * 跟 members() 一个规矩，白名单取列：mobile 是手机号，
   * 不是该发到浏览器里的东西。验证码在 vb_user_sms_password 表，本来就不在这个查询里。id 要发 —— 页面上右上角那行「ID:」就是它。
   * avatar 是 public/avatar/ 下的文件名（1.jpg），空了就是没传过，由页面退回 0.jpg。
   * sign 是签名，没写就是空的。
   * sex 是性别（0 未填 / 1 男 / 2 女），主页顶部那条徽章按它显示。
   * birthday 是生日，date 列没填是 null；主页拿它算年龄，空着就不显示年龄。
   * age_is_public 是「公开年龄」那个开关，0 不公开 / 1 公开：0 的时候生日照给，
   * 由页面不显示年龄。跟编辑页那个勾选框是同一列。
   * dist_id 现在页面上没人用了，留着是怕仓库外的调用方还在读。
   */
  function info()
  {
    $currentId = get_current_user_id();

    $userId = (int) input('param.user_id', 0);
    // 主页地址可能是用户名（/RickyC）：路径上不是纯数字时前端把 username 带过来。
    // 用户名在 vb_user 上有唯一索引，按它查最多一行。
    $username = trim((string) input('param.username', ''));

    $query = Db::name('vb_user')
      ->field('id,username,display_name,dist_id,avatar,sign,sex,birthday,age_is_public');

    if ($userId <= 0 && $username !== '') {
      $user = $query->where('username', $username)->find();
    } else {
      if ($userId <= 0) {
        $userId = $currentId;
      }
      $user = $query->where('id', $userId)->find();
    }

    // 查不到就直说。展示页把 msg 原样写到名字那行，比留一片空白强
    if (!$user) {
      die_json(code: 404, msg: '用户不存在');
    }

    die_json(200, 'success', $user);
  }
}
