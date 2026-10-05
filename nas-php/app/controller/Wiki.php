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


  //保存（按 id：给了 id 就存那一条的新版本，id 空着就是新建词条）
  function save2()
  {
    $id = (int)input('param.id');
    $namo = input('param.namo');
    $content = input('param.content');

    $namoItem = $id
      ? Db::name('vb_wiki_namo')->find($id)
      : null;

    //给了 id 却找不到，不是新建、是前端拿着过期的条目在存，别默默再建一条同名出来
    if ($id && !$namoItem) {
      die_json(201, "不存在项目 $id");
    }

    //词条名唯一：新建、改名都查一遍。id 那个条件是把这一条自己排掉 ——
    //没改名时它会查到自己，改回原来那个名字也不算撞车。
    //软删的那些不算数（左栏看不见它们，占着名字没意义）
    $duplicated = Db::name('vb_wiki_namo')
      ->where('name', $namo)
      ->where('id', '<>', $id)
      ->where('is_deleted', 0)
      ->find();

    if ($duplicated) {
      die_json(400, '已有一条同名词条');
    }

    //新建
    if (!$namoItem) {
      $id = Db::name('vb_wiki_namo')
        ->insertGetId([
          'name' => $namo,
          'created_at' => time(),
        ]);
    }

    //已有的那条
    else {
      //名字和正文都没动就没什么可存的
      $renamed = $namo !== $namoItem['name'];
      $oldItem = $this->getDetail($id, false);
      if (!$renamed && $content === $oldItem['content']) {
        die_json(400, '没有变化');
      }

      if ($renamed) {
        Db::name('vb_wiki_namo')
          ->where('id', $id)
          ->update(['name' => $namo]);
      }
    }

    //创建wiki内容
    $data = [
      'namo_id' => $id,
      'content' => $content,
      'created_at' => time()
    ];

    Db::name('vb_wiki')
      ->insert($data);

    //新建的那条前端得拿着 id 才能接着编辑（改名、再存），回给它
    die_json(200, 'success', ['id' => $id]);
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
