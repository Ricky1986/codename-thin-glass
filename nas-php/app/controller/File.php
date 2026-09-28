<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 文件管理的接口。
 *
 * 页面本身是 public/app/file.html，一个纯静态文件，不经过这里 —— 它自己取下面的接口，
 * 所以这边只有数据，没有 view()。
 */
class File extends BaseController
{

  function list()
  {
    $data = Db::name('vb_file')
      ->field('id, title, length, uri, is_public, create_at')
      ->order('id desc')
      ->paginate(20)
      ->toArray();


    foreach ($data['data'] as &$item) {
      $suffix = pathinfo($item['uri'])['extension'];

      $item['filename'] = $item['title'] . ".$suffix";
      unset($item['title']);
    }
    unset($item);


    $data['list'] = $data['data'];
    unset($data['data']);

    // dd($data);

    die_json(200, 'success', $data);
  }
}
