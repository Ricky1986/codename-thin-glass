<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;
// use app\controller\ControllerTrait;

class Note extends BaseController
{
  // use ControllerTrait;

  // use TraitA;

  public function index()
  {
    return view();
  }

  function list()
  {
    // $d = Db::name('vb_note')
    //   ->select();

    // dd($d);

    // $sql = <<<SQL
    //   SELECT a.*
    //   FROM your_table a
    //   JOIN (
    //       SELECT category, MAX(value_column) AS max_value
    //       FROM your_table
    //       GROUP BY category
    //   ) b ON a.category = b.category AND a.value_column = b.max_value;
    // SQL;


    /*
    chatgpt说: 可以简化为如下sql
    SELECT
      note.id AS note_id,
      note.created_time,
      latest.created_time AS updated_time
    FROM
      vb_note AS note
      JOIN vb_note_wikilog AS latest 
        ON note.id = latest.note_id
        AND latest.created_time = (
          SELECT MAX(created_time) 
          FROM vb_note_wikilog 
          WHERE note_id = note.id
        )
    ORDER BY
      note.created_time DESC;
    */


    $sql = <<<SQL
    SELECT
      note.id AS note_id,
      note.created_time,
      wikilog.created_time AS updated_time,
      wikilog.content,
      note.is_pinned,
      note.is_starred
    FROM
      vb_note AS note
      JOIN(
        SELECT
          note_id,
          MAX(created_time) AS created_time
        FROM
          vb_note_wikilog
        GROUP BY
          note_id
      ) AS latest ON note.id = latest.note_id
      JOIN vb_note_wikilog AS wikilog ON wikilog.note_id = latest.note_id
      AND wikilog.created_time = latest.created_time
    ORDER BY
      note.is_pinned DESC, note.created_time DESC;
SQL;



    // $data = $this->safe(function () use ($sql) {
    //   return Db::query($sql);
    // });

    $data = safe(fn() => Db::query($sql));


    die_json(data: $data);
  }

  function time()
  {
    $b = strtotime('2025-2-21 12:43:18');

    // $c = date('Y-h-d H:i:s', 1739375948);

    // dd($c);

    dd($b);
  }


  function save()
  {
    $now = intval(microtime(1) * 1000);

    $content = input('param.content');
    $noteId = input('param.note_id');


    $isCreate = $noteId === '-1' || $noteId === -1;

    if ($isCreate) {
      // $noteId = Db::name('vb_note')
      //   ->insertGetId([
      //     'created_time' => $now,
      //   ]);


      $noteId = safe(fn() => Db::name('vb_note')
        ->insertGetId([
          'created_time' => $now,
        ]));
    }

    $data = [
      'note_id' => $noteId,
      'content' => $content,
      'created_time' => $now
    ];


    // $res = Db::name('vb_note_wikilog')
    //   ->insert($data);

    // $res = $this->safe(function () use ($data) {
    //   return  Db::name('vb_note_wikilog')
    //     ->insert($data);
    // });

    $res = safe(fn() => Db::name('vb_note_wikilog')
      ->insert($data));

    if ($res) {
      die_json(code: 200, data: $data);
    }
  }


  function op()
  {
    $noteId = input('param.note_id');
    $action = input('param.action');

    if ($action === 'pin') {
      $data = [
        'id' => $noteId,
        'is_pinned' => 1,
      ];
    }


    if ($action === 'unpin') {
      $data = [
        'id' => $noteId,
        'is_pinned' => 0,
      ];
    }


    $res = Db::name('vb_note')
      ->update($data);

    $res && die_json(200);
  }

  function save2()
  {
    die;

    $text = <<<DOC
2025年2月21日

我想, 工作的内容可以和伟扬传召绑定. 否则觉得工作没有意义.

工作就是伟扬传召, 除了工作, 还有一件事, 就是真理.

真理的那件事, 应该也可以算作工作.

最重要的是遵守真理, 在可以遵守真理的基础上, 传播真理.
DOC;

    DB::name('vb_note_wikilog')
      ->insert([
        'content' => $text,
      ]);
  }
}
