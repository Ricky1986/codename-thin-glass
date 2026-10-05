<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Wiki extends BaseController
{


  // 详情页和编辑页搬去了 public/app/wiki-detail.html、wiki-edit.html，
  // 这里只剩接口


  // api: 列表
  function list()
  {

    $data = Db::name('vb_wiki_namo')
      ->where('is_deleted', 0)
      ->select();

    die_json(data: $data);
  }

  // api: detail
  function getDetail($id, $beJson = true)
  {
    $sql = <<<SQL
  SELECT n.`name` as namo, content FROM vb_wiki as w
  JOIN vb_wiki_namo n ON w.namo_id = n.id
  WHERE n.id = :id
  ORDER BY w.id DESC
  LIMIT 1
SQL;

    $data = Db::query($sql, ['id' => (int)$id])[0];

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
    $namoExists = Db::name('vb_wiki_namo')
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
      $namoId = Db::name('vb_wiki_namo')
        ->insertGetId($namo);
    }

    //非新建的情况
    else {
      $namoId = $namoExists['id'];

      //恢复删除的内容
      if ($namoExists['is_deleted']) {
        Db::name('vb_wiki_namo')
          ->where('name', $namo)
          ->update('is_deleted', 0);
      }

      //检测内容有无变化
      $oldItem = $this->getDetail($namoId, false);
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


  //保存（按 id，save() 那版是按名字找词条）
  function save2()
  {
    $id = (int)input('param.id');
    $namo = input('param.namo');
    $content = input('param.content');

    $namoItem = Db::name('vb_wiki_namo')
      ->find($id);

    if (!$namoItem) {
      die_json(201, "不存在项目 $id");
    }

    //名字和正文都没动就没什么可存的
    $renamed = $namo !== $namoItem['name'];
    $oldItem = $this->getDetail($id, false);
    if (!$renamed && $content === $oldItem['content']) {
      die_json(400, '没有变化');
    }

    //改名：前端那边撞了同名的会自己拦住
    if ($renamed) {
      Db::name('vb_wiki_namo')
        ->where('id', $id)
        ->update(['name' => $namo]);
    }

    //创建wiki内容
    $data = [
      'namo_id' => $id,
      'content' => $content,
      'created_at' => time()
    ];

    Db::name('vb_wiki')
      ->insert($data);

    die_json(200);
  }


  function delete()
  {
    $namo = input('param.namo');

    $item = Db::name('vb_wiki_namo')
      ->where('name', $namo)
      ->find();

    if (!$item) {
      die_json('201', "不存在项目 $namo");
    }

    $a = Db::name('vb_wiki_namo')
      ->where('name', $namo)
      ->update(['is_deleted' => 1]);

    if ($a) {
      die_json(200);


    }
  }
}
