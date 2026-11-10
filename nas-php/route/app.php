<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
use think\facade\Route;

Route::get('think', function () {
    return 'hello,ThinkPHP6!';
});

Route::get('hello/:name', 'index/hello');

// 路径上可以是用户名，也可以是用户 id。用户名里可以有连字符，默认的 [\w\.]+
// 认不出来，所以单独给这条写 pattern
Route::get('user/:user', 'User/show')
  ->pattern(['user' => '[A-Za-z0-9\-]+']);

Route::post('login/doLogin', 'Login/doLogin');
Route::post('login/verifyCode', 'Login/verifyCode');
Route::post('admin/login/login', 'Login/login');

Route::get('desktop/loadGrid', 'Desktop/loadGrid');
// 桌面图标清单（vb_user_app_option.desktop_web），驼峰名同样得显式注册
Route::get('desktop/loadIcons', 'Desktop/loadIcons');
Route::post('desktop/saveIcons', 'Desktop/saveIcons');
Route::get('desktop/loadInstanceName', 'Desktop/loadInstanceName');
Route::post('desktop/saveGrid', 'Desktop/saveGrid');
Route::get('desktop/loadSites', 'Desktop/loadSites');
Route::post('desktop/saveSites', 'Desktop/saveSites');
Route::get('desktop/loadWallpaper', 'Desktop/loadWallpaper');
Route::post('desktop/saveWallpaper', 'Desktop/saveWallpaper');


Route::get('manage/load', 'Manage/load');
Route::post('manage/save', 'Manage/save');

// 同样是单词，自动路由也认，显式写出来是为了和 manage 保持一致
Route::get('mount/load', 'Mount/load');
Route::post('mount/save', 'Mount/save');

// 公开搜索，搜 vb_file_index.content；给 search-new 用。
// song/search 是旧路径，留一份别名，免得已经写死的地址 404。
Route::get('search/index', 'Search/index');
Route::get('song/search', 'Search/index');
Route::get('song/search/index', 'Search/index');

// 账号系统的注册方式
Route::get('account/load', 'Account/load');
Route::post('account/save', 'Account/save');

// PaaS 环境 / 数据库 / 系统日志面板，都是只读
Route::get('env/load', 'Env/load');
Route::get('database/load', 'Database/load');
Route::get('log/load', 'Log/load');

Route::get('workspace/repo', 'Workspace/repo');
Route::get('workspace/day', 'Workspace/day');
Route::get('workspace/commit', 'Workspace/commit');
Route::post('workspace/add', 'Workspace/add');
Route::post('workspace/remove', 'Workspace/remove');

// tiku 的 list/save/modules 都是单词，自动路由就够了；驼峰的那几个得显式注册
Route::post('tiku/saveModule', 'Tiku/saveModule');
Route::post('tiku/updateModule', 'Tiku/updateModule');
Route::post('tiku/deleteModule', 'Tiku/deleteModule');
Route::post('tiku/moduleOrder', 'Tiku/moduleOrder');

// 同上，refreshTotal / publicCount / publicSize 也是驼峰
Route::get('file/refreshTotal', 'File/refreshTotal');
Route::get('file/publicCount', 'File/publicCount');
Route::get('file/publicSize', 'File/publicSize');

// 同上，saveJobs / saveEducation / saveResidence 是驼峰，自动路由认不出来
Route::post('profile/saveJobs', 'Profile/saveJobs');
Route::post('profile/saveEducation', 'Profile/saveEducation');
Route::post('profile/saveResidence', 'Profile/saveResidence');
Route::post('profile/saveSnapshot', 'Profile/saveSnapshot');
// 绑定安全邮箱：发送验证码、校验并写入。两个都是驼峰
Route::post('profile/sendEmailCode', 'Profile/sendEmailCode');
Route::post('profile/bindEmail', 'Profile/bindEmail');
