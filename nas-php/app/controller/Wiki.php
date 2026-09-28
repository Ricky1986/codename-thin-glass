<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Wiki extends BaseController
{


  // wiki 首页已搬到 public/app/wiki.html，一个纯静态文件，不经过这里。
  //
  // 只留跳转，兼容存了 /wiki 的书签和外部链接。
  // 注意 detail / edit 这两页仍是这里的视图（名字是 URL 里的参数，静态不了），
  // 它们内部的「← 知识库」和删除后跳转都已直接指向 /app/wiki.html，不再走这个 302。
  public function index()
  {
    return redirect('/app/wiki.html');
  }


  // wiki详情页
  public function detail($namo)
  {
    return view(
      'detail',
      ['namo' => $namo]
    );
  }


  // 编辑页
  public function edit($namo = '_new')
  {
    return view(
      'edit',
      ['namo' => $namo]
    );
  }



  // api: 列表
  function list()
  {

    $data = Db::name('vb_namo')
      ->where('is_deleted', 0)
      ->select();

    die_json(data: $data);
  }

  // api: detail
  function getDetail($namo, $beJson = true)
  {
    $sql = <<<SQL
  SELECT n.`name` as namo, content FROM vb_wiki as w 
  JOIN vb_namo n ON w.namo_id = n.id
  WHERE n.`name` = '$namo'
  ORDER BY w.id DESC
  LIMIT 1
SQL;

    $data = Db::query($sql)[0];

    if ($beJson) {
      die_json(data: $data);
    }

    return ($data);
  }


  //保存
  function save()
  {
    $now = time();

    $namo = input('param.namo');
    $content = input('param.content');

    //判断namo是否存在
    $namoExists = Db::name('vb_namo')
      ->where('name', $namo)
      ->find();

    //新建namo的情况
    $isNewNamo = !$namoExists;
    if ($isNewNamo) {

      $namo = [
        'name' => $namo,
        'created_at' => $now,
      ];

      //创建namo
      $namoId = Db::name('vb_namo')
        ->insertGetId($namo);
    }

    //非新建的情况
    else {
      $namoId = $namoExists['id'];

      //恢复删除的内容
      if ($namoExists['is_deleted']) {
        Db::name('vb_namo')
          ->where('name', $namo)
          ->update('is_deleted', 0);
      }

      //检测内容有无变化
      $oldItem = $this->getDetail($namo, false);
      $oldContent = $oldItem['content'];
      if ($content === $oldContent) {
        die_json(400, '没有变化');
      }
    }

    //创建wiki内容
    $data = [
      'namo_id' => $namoId,
      'content' => $content,
      'created_at' => $now
    ];

    Db::name('vb_wiki')
      ->insert($data);

    die_json(200);
  }


  function delete()
  {
    $namo = input('param.namo');

    $item = Db::name('vb_namo')
      ->where('name', $namo)
      ->find();

    if (!$item) {
      die_json('201', "不存在项目 $namo");
    }

    $a = Db::name('vb_namo')
      ->where('name', $namo)
      ->update(['is_deleted' => 1]);

    if ($a) {
      die_json(200);


    }
  }
}
