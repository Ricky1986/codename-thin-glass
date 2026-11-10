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

  /** 每页条数，页码条那边也是照这个算的 */
  const PER_PAGE = 20;

  /** 全站文件总数的缓存：vb_system_option 里 key 为 file_total 的一行，refreshTotal() 写，list() 读 */
  const TOTAL_KEY = 'file_total';

  /**
   * 页面顶部的四个筛选：key 是接口的 type 参数，值是 [中文名, uri 后缀]。
   * 中文名同时也用来填表格里的类型列，两边用同一张表才不会各说各话。
   */
  const TYPES = [
    'image' => ['图片', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']],
    'pdf'   => ['PDF',  ['pdf']],
    'audio' => ['音频', ['mp3', 'm4a', 'wav', 'flac', 'aac', 'ogg']],
    'video' => ['视频', ['mp4', 'mov', 'mkv', 'avi', 'webm']],
  ];

  function list()
  {
    $type    = input('param.type', '');
    $keyword = trim(input('param.keyword', ''));

    $sort = input('param.sort', '');

    $query = Db::name('vb_file')
      ->field('id, title, length, uri, is_public, create_at');

    // 排序只认这两个值，别的一律回到默认的 id 倒序（白名单，顺带兜住注入）。
    // 每种都拿 id 兜底：length 相同的行很多（有不少 0 字节的），不带兜底翻页时顺序会飘
    if ($sort === 'size_asc') {
      $query->order('length asc, id desc');
    } elseif ($sort === 'size_desc') {
      $query->order('length desc, id desc');
    } else {
      $query->order('id desc');
    }

    // 页面上显示的文件名是 title + 后缀，所以搜 title 就等于搜文件名
    if ($keyword !== '') {
      // 转义一下，免得用户输个 % 或 _ 就当通配符使（MySQL 的 like 认反斜杠）
      $query->where('title', 'like', '%' . addcslashes($keyword, '%_\\') . '%');
    }

    if (isset(self::TYPES[$type])) {
      $query->where(function ($q) use ($type) {
        foreach (self::TYPES[$type][1] as $i => $ext) {
          $i === 0 ? $q->where('uri', 'like', "%.$ext") : $q->whereOr('uri', 'like', "%.$ext");
        }
      });
    }

    // 第二个参数是 int 时，paginate 把它当已知总数，那次 count(*) 就不跑了
    // （见 think-orm 的 BaseQuery::paginate）。缓存没有才退回让 paginate 自己数。
    // 带筛选或搜索时也走 count：缓存里那个是全站总数，不是这次条件里的。
    $filtered = $keyword !== '' || isset(self::TYPES[$type]);
    $total    = $filtered ? null : $this->readTotal();

    $data = $total === null
      ? $query->paginate(self::PER_PAGE)->toArray()
      : $query->paginate(self::PER_PAGE, $total)->toArray();


    foreach ($data['data'] as &$item) {
      $suffix = pathinfo($item['uri'])['extension'];

      $item['filename'] = $item['title'] . ".$suffix";
      $item['type_name'] = self::typeName(strtolower($suffix));
      unset($item['title']);
    }
    unset($item);


    $data['list'] = $data['data'];
    unset($data['data']);

    // dd($data);

    die_json(200, 'success', $data);
  }

  /**
   * GET /file/publicCount
   * 公开文件（is_public = 1）的行数，给设置页「用户信息」那张卡上的「用户文件数」用。
   *
   * 只回一个数：页面要的是个数，不用把文件行本身吐出去。
   */
  function publicCount()
  {
    die_json(200, 'success', ['count' => (int) Db::name('vb_file')->where('is_public', 1)->count()]);
  }

  /**
   * GET /file/publicSize
   * 公开文件（is_public = 1）的 length 之和，给设置页「用户信息」那张卡上的「用户文件占用」用。
   *
   * length 是字节数，人类可读的格式（GB 之类）交给页面。
   */
  function publicSize()
  {
    $length = Db::name('vb_file')->where('is_public', 1)->sum('length');

    die_json(200, 'success', ['length' => (int) $length]);
  }

  /**
   * GET /file/refreshTotal
   * 重新数一遍 vb_file，把总数写进 vb_system_option 的 file_total 一行。
   *
   * 文件是外部系统传进去的，这边没有上传/删除的钩子，所以什么时候刷新只能由外面定 ——
   * 跟 /workspace/refresh 一个路子。没人调就一直用旧值。
   */
  function refreshTotal()
  {
    $total = Db::name('vb_file')->count();

    // 用 where('key') 而不是 where('id')：同 key 若有重复行一起刷成新值（自愈），
    // 否则另一行留着旧值，读的时候拿到哪行全看 MySQL 心情（同 Desktop::saveWallpaper）
    $exists = Db::name('vb_system_option')->where('key', self::TOTAL_KEY)->find();

    if ($exists) {
      Db::name('vb_system_option')->where('key', self::TOTAL_KEY)->update(['value' => (string) $total]);
    } else {
      Db::name('vb_system_option')->insert(['key' => self::TOTAL_KEY, 'value' => (string) $total]);
    }

    return die_json(200, 'success', ['total' => $total]);
  }

  /** 后缀反查中文类型，四个筛选之外的都算「其他」（现在库里只有这四种） */
  private static function typeName(string $suffix): string
  {
    foreach (self::TYPES as [$name, $exts]) {
      if (in_array($suffix, $exts, true)) return $name;
    }

    return '其他';
  }

  /**
   * 读缓存的总数。没这行 / 值是空的 / 内容不是数字都返回 null，
   * 让 list() 退回自己 count —— 缓存坏一次不该让页面打不开。
   */
  private function readTotal(): ?int
  {
    $total = option_value(self::TOTAL_KEY);

    return is_numeric($total) ? (int) $total : null;
  }
}
