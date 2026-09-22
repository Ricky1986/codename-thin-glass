<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class File extends BaseController
{

  public function index()
  {
    return view();
  }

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
