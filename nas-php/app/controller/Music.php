<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 音乐接口，给 public/h5_audio 那个静态页用。
 *
 * vb_file 里 uri 以 .mp3 结尾的就是一首歌；歌手、专辑、歌词不在 vb_file 上，
 * 在 vb_meta 里按 file_id 存着，name 分别是 author / album / lyric。
 * lyric 有的是 LRC（每行带 [mm:ss] 时间轴），有的就是纯文本，前端两种都要认。
 */
class Music extends BaseController
{
  function list()
  {
    // 传了非数字就当没传：直接 (int) 会把 'abc' 变成 0，夹一下只剩 1 条
    $limit = request()->param('limit', 30);
    $limit = is_numeric($limit) ? (int) $limit : 30;
    $limit = max(1, min(100, $limit));

    // uri 上没索引，这个 like 本来就得全表扫，随机排序顺手一起做了
    $files = Db::name('vb_file')
      ->field('id, title, uri')
      ->where('uri', 'like', '%.mp3')
      ->orderRaw('rand()')
      ->limit($limit)
      ->select()
      ->toArray();

    if (!$files) {
      die_json(200, 'success', ['list' => []]);
    }

    // 一次把这批歌的元信息全取回来，别在循环里逐条查
    $meta = Db::name('vb_meta')
      ->field('file_id, name, value')
      ->where('file_id', 'in', array_column($files, 'id'))
      ->where('name', 'in', ['author', 'album', 'lyric'])
      ->select()
      ->toArray();

    $byFile = [];
    foreach ($meta as $m) {
      $fileId = $m['file_id'];

      // 同一首歌可能挂多条 album（收在好几个专辑里），留第一条就够
      if (!isset($byFile[$fileId][$m['name']])) {
        $byFile[$fileId][$m['name']] = (string) $m['value'];
      }
    }

    $list = [];
    foreach ($files as $file) {
      $id = $file['id'];
      $title = trim((string) $file['title']);

      $list[] = [
        'id'     => $id,
        'title'  => $title !== '' ? $title : ('未命名 ' . $id),
        'artist' => trim($byFile[$id]['author'] ?? '') ?: '未知歌手',
        'album'  => trim($byFile[$id]['album'] ?? ''),
        'url'    => $file['uri'],
        'lyric'  => trim($byFile[$id]['lyric'] ?? ''),
      ];
    }

    die_json(200, 'success', ['list' => $list]);
  }
}
