<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;
// use app\controller\ControllerTrait;

/**
 * 笔记的接口。
 *
 * 页面本身是 public/app/note.html，一个纯静态文件，不经过这里 —— 它自己取下面的接口，
 * 所以这边只有数据，没有 view()。
 */
class Note extends BaseController
{
  // use ControllerTrait;

  // use TraitA;

  function list()
  {
    $userId = get_current_user_id();

    // 分页参数：页码从 1 起，一页默认 20 条
    $page = max(1, (int)input('param.page', 1));
    $pageSize = max(1, min(100, (int)input('param.page_size', 20)));
    $offset = ($page - 1) * $pageSize;

    $orderBy = 'edited_time';

    $orderFieldTable = [
      'created_time' => 'note',
      'edited_time' => 'wikilog',
    ];

    $orderField = $orderFieldTable[$orderBy];

    // 关键词只跟每条笔记最新的那一版比：先按下面的 latest 定出最新版本，再筛 wikilog.content，
    // 旧版本里出现过的词不算命中。转义 % 和 _，免得用户输个通配符就把整库捞出来。
    // 空格（含全角空格）分开的多个词是「与」：每个词都得出现，跟 Tiku 的模块筛子一个思路
    $keyword = trim((string) input('param.keyword', ''));
    $terms = preg_split('/[\s\x{3000}]+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $keywordWhere = '';
    $bind = [];

    foreach ($terms as $i => $term) {
      $keywordWhere .= " AND wikilog.content LIKE :kw$i";
      $bind["kw$i"] = '%' . addcslashes($term, '%_\\') . '%';
    }

    // 最新一版按 id 来 JOIN：毫秒时间戳会撞（并发自动保存可能在同一毫秒写入两条），
    // 用 created_time 关联会一个 note 查出多行，列表里重复、翻页还少一条。
    $latestJoin = <<<SQL
    JOIN(
      SELECT
        note_id,
        id
      FROM(
        SELECT
          note_id,
          id,
          ROW_NUMBER() OVER (PARTITION BY note_id ORDER BY created_time DESC, id DESC) AS rn
        FROM
          vb_note_wikilog
      ) AS ranked
      WHERE
        rn = 1
    ) AS latest ON note.id = latest.note_id
    JOIN vb_note_wikilog AS wikilog ON wikilog.id = latest.id
SQL;

    $sql = <<<SQL
    SELECT
      note.id AS note_id,
      note.created_time,
      wikilog.id AS wikilog_id,
      wikilog.created_time AS updated_time,
      wikilog.content,
      note.is_pinned,
      note.is_starred
    FROM
      vb_note AS note
      $latestJoin
    WHERE
      note.user_id = $userId
      $keywordWhere
    ORDER BY
      note.is_pinned DESC,  $orderField.created_time DESC
    LIMIT $offset, $pageSize;
SQL;

    $data = Db::query($sql, $bind);

    // 总数跟列表同一条 JOIN、同一个关键词：没有历史版本的笔记列表里也不会出现，
    // 搜不到词的也别算进页数
    $countSql = <<<SQL
    SELECT COUNT(*) AS total
    FROM
      vb_note AS note
      $latestJoin
    WHERE
      note.user_id = $userId
      $keywordWhere;
SQL;

    $total = Db::query($countSql, $bind)[0]['total'];

    die_json(data: [
      'list' => $data,
      'total' => (int)$total,
      'page' => $page,
      'page_size' => $pageSize,
    ]);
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
    $userId = get_current_user_id();

    $now = intval(microtime(1) * 1000);

    $content = input('param.content');
    $noteId = input('param.note_id');


    $isCreate = $noteId === '-1' || $noteId === -1;

    if ($isCreate) {
      $noteId = Db::name('vb_note')
        ->insertGetId([
          'created_time' => $now,
          'user_id' => $userId,
        ]);
    } else {
      $existing = Db::name('vb_note')->where('id', $noteId)->find();
      if (!$existing) {
        die_json(404, '笔记不存在');
      }
      if ((int)$existing['user_id'] !== $userId) {
        die_json(403, '无权操作此笔记');
      }
    }

    // 与最新一版内容相同就不再写新版本：改回原样再触发自动保存、或前端重复提交，
    // 都会在 wikilog 里堆出一串一模一样的版本，历史面板里全是噪音。
    // 注意只跟「时间最大的那一版」比，所以先改了再改回来，仍然会存出新的一版。
    $latest = Db::name('vb_note_wikilog')
      ->where('note_id', $noteId)
      ->order('created_time', 'desc')
      ->find();

    if ($latest && $latest['content'] === $content) {
      die_json(code: 200, data: $latest);
    }

    $data = [
      'note_id' => $noteId,
      'content' => $content,
      'created_time' => $now
    ];

    // 前端要靠这一版的 id 判断之后库里有没有更新的版本，所以得把插入后的 id 一并返回
    $id = Db::name('vb_note_wikilog')
      ->insertGetId($data);

    if ($id) {
      $data['id'] = $id;
      die_json(code: 200, data: $data);
    }
  }


  // 某条笔记的全部历史版本，最新的在前
  function history()
  {
    $userId = get_current_user_id();

    $noteId = input('param.note_id');

    $note = Db::name('vb_note')->where('id', $noteId)->find();
    if (!$note) {
      die_json(404, '笔记不存在');
    }
    if ((int)$note['user_id'] !== $userId) {
      die_json(403, '无权操作此笔记');
    }

    $data = Db::name('vb_note_wikilog')
      ->where('note_id', $noteId)
      ->order('created_time', 'desc')
      ->select();

    die_json(data: $data);
  }


  // 某条笔记在库里最新的那一版。前端保存前拿它的 id 跟本地的 currentWikilogId 比：
  // 比它大就说明别的设备/标签页在这期间写过更新的内容，用来发现冲突
  function latest()
  {
    $userId = get_current_user_id();

    $noteId = input('param.note_id');

    $note = Db::name('vb_note')->where('id', $noteId)->find();
    if (!$note) {
      die_json(404, '笔记不存在');
    }
    if ((int)$note['user_id'] !== $userId) {
      die_json(403, '无权操作此笔记');
    }

    $data = Db::name('vb_note_wikilog')
      ->where('note_id', $noteId)
      ->order('id', 'desc')
      ->find();

    die_json(data: $data);
  }


  function op()
  {
    $userId = get_current_user_id();

    $noteId = input('param.note_id');
    $action = input('param.action');

    $note = Db::name('vb_note')->where('id', $noteId)->find();
    if (!$note) {
      die_json(404, '笔记不存在');
    }
    if ((int)$note['user_id'] !== $userId) {
      die_json(403, '无权操作此笔记');
    }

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


    if ($action === 'star') {
      $data = [
        'id' => $noteId,
        'is_starred' => 1,
      ];
    }


    if ($action === 'unstar') {
      $data = [
        'id' => $noteId,
        'is_starred' => 0,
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
