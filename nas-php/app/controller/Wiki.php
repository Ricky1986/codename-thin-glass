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

    $data = Db::name('vb_wiki_meta')
      ->where('is_deleted', 0)
      ->select();

    die_json(data: $data);
  }

  // api: detail
  function getDetail($id, $beJson = true)
  {
    $sql = <<<SQL
  SELECT n.`name` as namo, content FROM vb_wiki as w
  JOIN vb_wiki_meta n ON w.namo_id = n.id
  WHERE n.id = :id
  ORDER BY w.id DESC
  LIMIT 1
SQL;

    $data = Db::query($sql, ['id' => (int)$id])[0];

    if ($beJson) {
      //有人点开看，再按这一版正文把自己那行的 relationship 对齐一次。
      //存的时候已经算过（见 save2），这儿的用处是补上那之后的变化：
      //别人改了名、删了词条，存的那次就对不上了，等下次有人来看再重算
      $this->refreshRelationship((int)$id, $data['content']);

      //走到这儿就是真有人点开看了，记一条浏览。
      //save2 里那次内部调用给的是 $beJson = false —— 存一次不该算成看一次
      $this->visitLog((int)$id);

      die_json(data: $data);
    }

    return ($data);
  }


  // api: 当前用户的访问记录，新的在前。
  //记的时候是一行一次，所以同一个词条看几遍就有几行 —— 这儿如实回流水，不去重、不合并。
  //LEFT JOIN：词条后来被删了，那几行记录也该留着（没了名字就只回 meta_id）
  //
  //一次回 50 条，翻页在前端做（那边拿着这 50 条自己分页，不再一趟趟往回要）。
  //要改这个数，wiki/index.html 里的 VISIT_MAX 得跟着改，不然那边会把多出来的截掉
  function visits()
  {
    $sql = <<<SQL
  SELECT v.meta_id, m.`name` as namo, m.relationship, v.visit_time FROM vb_wiki_user_visit v
  LEFT JOIN vb_wiki_meta m ON m.id = v.meta_id
  WHERE v.user_id = :uid
  ORDER BY v.id DESC
  LIMIT 50
SQL;

    $rows = Db::query($sql, ['uid' => get_current_user_id()]);

    //relationship 在库里是 json 列，取出来是一串文本。这儿先解成数组再回过去：
    //前端拿它判断「前一条链到了后一条没有」，自己解还得防着 null 和坏值
    foreach ($rows as &$row) {
      $row['relationship'] = json_decode((string)$row['relationship'], true) ?: [];
    }

    unset($row);

    die_json(data: $rows);
  }


  //记一条访问记录：谁、看的哪条、什么时候。
  //用户从 Authorization 头认（认不出就 401，跟别的需要登录的接口一个规矩）
  private function visitLog($metaId)
  {
    Db::name('vb_wiki_user_visit')
      ->insert([
        'meta_id' => (int)$metaId,
        'user_id' => get_current_user_id(),
        'visit_time' => time(),
      ]);
  }


  //保存（按 id：给了 id 就存那一条的新版本，id 空着就是新建词条）
  function save2()
  {
    $id = (int)input('param.id');
    $namo = input('param.namo');
    $content = input('param.content');

    $namoItem = $id
      ? Db::name('vb_wiki_meta')->find($id)
      : null;

    //给了 id 却找不到，不是新建、是前端拿着过期的条目在存，别默默再建一条同名出来
    if ($id && !$namoItem) {
      die_json(201, "不存在项目 $id");
    }

    //词条名唯一：新建、改名都查一遍。id 那个条件是把这一条自己排掉 ——
    //没改名时它会查到自己，改回原来那个名字也不算撞车。
    //软删的那些不算数（左栏看不见它们，占着名字没意义）
    $duplicated = Db::name('vb_wiki_meta')
      ->where('name', $namo)
      ->where('id', '<>', $id)
      ->where('is_deleted', 0)
      ->find();

    if ($duplicated) {
      die_json(400, '已有一条同名词条');
    }

    //新建
    if (!$namoItem) {
      $id = Db::name('vb_wiki_meta')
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
        Db::name('vb_wiki_meta')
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

    //存的时候也算一遍，别等到下次有人点开才更新。
    //放在名字写回之后：linkIds 认的是库里此刻的词条名，改名那条得先落库
    $this->refreshRelationship($id, $content);

    //新建的那条前端得拿着 id 才能接着编辑（改名、再存），回给它
    die_json(200, 'success', ['id' => $id]);
  }


  //按正文重算自己那行的 relationship（存成 [3,7] 这样的 id 表）
  private function refreshRelationship($id, $content)
  {
    Db::name('vb_wiki_meta')
      ->where('id', (int)$id)
      ->update(['relationship' => json_encode($this->linkIds($content, $id))]);
  }


  //正文里出现的其他词条的 id。
  //跟前端渲染同一个规矩：只认行内代码 `名字`，``` 围起来的代码块里不算，
  //名字要对得上库里另一条词条 —— 对不上的在前端是条「不存在」的虚线链接，没 id 可存。
  //自己那条排掉（要的是「其他」），同一条出现几次只算一次。
  private function linkIds($content, $selfId)
  {
    $ids = Db::name('vb_wiki_meta')
      ->where('is_deleted', 0)
      ->column('id', 'name');

    $found = [];
    $inBlock = false;

    foreach (preg_split('/\n/', (string)$content) as $line) {

      if (preg_match('/^```/', $line)) {
        $inBlock = !$inBlock;
        continue;
      }

      if ($inBlock) {
        continue;
      }

      preg_match_all('/`([^`]+)`/', $line, $m);

      foreach ($m[1] as $name) {
        $id = $ids[$name] ?? null;

        if ($id === null || (int)$id === (int)$selfId) {
          continue;
        }

        //拿 id 当键，重复的自然并掉，剩下的还是按出现先后排
        $found[(int)$id] = true;
      }
    }

    return array_keys($found);
  }


  function delete()
  {
    $namo = input('param.namo');

    $item = Db::name('vb_wiki_meta')
      ->where('name', $namo)
      ->find();

    if (!$item) {
      die_json('201', "不存在项目 $namo");
    }

    $a = Db::name('vb_wiki_meta')
      ->where('name', $namo)
      ->update(['is_deleted' => 1]);

    if ($a) {
      die_json(200);


    }
  }
}
