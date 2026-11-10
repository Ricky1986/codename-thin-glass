<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 音乐接口，给 public/app/h5_audio 那个静态页用。
 *
 * vb_file 里 uri 以 .mp3 结尾的就是一首歌；歌手、专辑、歌词不在 vb_file 上，
 * 在 vb_file_metadata 里按 file_id 存着，name 分别是 author / album / lyric。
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

    die_json(200, 'success', ['list' => array_values($this->songsOf($files))]);
  }

  /**
   * GET /music/likes
   * 某个人喜欢的歌，按点喜欢的时间倒序（刚点的在最前）。
   *
   * URL 上带 user_id 就是那个人的（展示页 /app/homepage.html?user_id=2 用这条），
   * 没带就退回当前登录用户 —— 和 Profile::readUserId() 一个规矩。
   * h5_audio 那页不带参数，拿到的还是自己的。
   *
   * 和视频的喜欢同一张表 vb_file_user_rel：一行 = 一个用户对一个文件的关系。
   * 表里 mp4 / mp3 都有，所以取的时候要按扩展名筛一道，
   * 不然视频页点的喜欢会当作歌混进这个列表。
   *
   * 返回整首歌而不是 id：喜欢列表里的歌基本都不在当前那批随机歌里，
   * 光给 id 前端就查不到播放地址和歌词了。
   */
  function likes()
  {
    // get_current_user_id() 顺手把没登录挡在 401，所以放前面先调：
    // 认人不通过时，连「这个 user_id 存不存在」都不该告诉调用方
    $currentId = get_current_user_id();

    $userId = (int) input('param.user_id', 0);
    if ($userId <= 0) $userId = $currentId;

    $rows = Db::name('vb_file_user_rel')
      ->field('file_id')
      ->where('user_id', $userId)
      ->where('is_liked', 1)
      ->order('liked_updated_time', 'desc')
      ->select()
      ->toArray();

    if (!$rows) {
      die_json(200, 'success', ['list' => []]);
    }

    $files = Db::name('vb_file')
      ->field('id, title, uri')
      ->where('id', 'in', array_column($rows, 'file_id'))
      ->where('uri', 'like', '%.mp3')
      ->select()
      ->toArray();

    $songs = $this->songsOf($files);

    // 按 vb_file_user_rel 的顺序（点喜欢的时间）排，不是 vb_file 查出来的顺序；
    // 文件已经删了的行（$songs 里没有）跳过
    $list = [];
    foreach ($rows as $row) {
      $id = $row['file_id'];
      if (isset($songs[$id])) $list[] = $songs[$id];
    }

    die_json(200, 'success', ['list' => $list]);
  }

  /**
   * POST /music/like
   * Body: { id: 歌曲id }
   *
   * 点一下就是切换：没点过就点上，点过就取消。返回切换后的状态，前端直接照抄，
   * 不用自己算 —— 前端自己记状态的话，多开一个页面就会不同步。
   *
   * 和视频那边同一套：一个人对一个文件只有一行，取消喜欢是把 is_liked 置 0 而不是删行。
   */
  function like()
  {
    $userId = get_current_user_id();

    $id = input('param.id');
    if (!is_numeric($id)) {
      return die_json(400, '缺少 id 参数');
    }
    $id = (int) $id;

    $rel = Db::name('vb_file_user_rel')
      ->where('user_id', $userId)
      ->where('file_id', $id)
      ->find();

    $liked = !($rel && $rel['is_liked']);
    $now = time();

    if ($rel) {
      Db::name('vb_file_user_rel')->where('id', $rel['id'])->update([
        'is_liked' => $liked ? 1 : 0,
        // 取消喜欢就没有「喜欢时间」了，置空；留着个旧时间会让人以为这会儿刚点的
        'liked_updated_time' => $liked ? $now : null,
      ]);
    } else {
      Db::name('vb_file_user_rel')->insert([
        'user_id' => $userId,
        'file_id' => $id,
        'is_liked' => 1,
        'liked_updated_time' => $now,
      ]);
    }

    die_json(200, 'success', ['id' => $id, 'liked' => $liked]);
  }

  /**
   * 把 vb_file 的一批行拼成页面要的歌曲结构（歌手/专辑/歌词在 vb_file_metadata 里）。
   * 返回 id => 歌曲 的映射，顺序由调用方自己定：随机列表不在乎，
   * 「我喜欢的」要按点喜欢的时间排。
   */
  private function songsOf(array $files): array
  {
    if (!$files) return [];

    // 一次把这批歌的元信息全取回来，别在循环里逐条查
    $meta = Db::name('vb_file_metadata')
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

    $songs = [];
    foreach ($files as $file) {
      $id = $file['id'];
      $title = trim((string) $file['title']);

      $songs[$id] = [
        'id'     => $id,
        'title'  => $title !== '' ? $title : ('未命名 ' . $id),
        'artist' => trim($byFile[$id]['author'] ?? '') ?: '未知歌手',
        'album'  => trim($byFile[$id]['album'] ?? ''),
        'url'    => $file['uri'],
        'lyric'  => trim($byFile[$id]['lyric'] ?? ''),
      ];
    }

    return $songs;
  }
}
