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

  /** 全站文件总数的缓存：public/json/file-total.json，refreshTotal() 写，list() 读 */
  const TOTAL_JSON = '/public/json/file-total.json';

  function list()
  {
    $query = Db::name('vb_file')
      ->field('id, title, length, uri, is_public, create_at')
      ->order('id desc');

    // 第二个参数是 int 时，paginate 把它当已知总数，那次 count(*) 就不跑了
    // （见 think-orm 的 BaseQuery::paginate）。缓存没有才退回让 paginate 自己数。
    $total = $this->readTotal();

    $data = $total === null
      ? $query->paginate(self::PER_PAGE)->toArray()
      : $query->paginate(self::PER_PAGE, $total)->toArray();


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

  /**
   * GET /file/refreshTotal
   * 重新数一遍 vb_file，把总数写进 public/json/file-total.json。
   *
   * 文件是外部系统传进去的，这边没有上传/删除的钩子，所以什么时候刷新只能由外面定 ——
   * 跟 /workspace/refresh 一个路子。没人调就一直用旧值。
   */
  function refreshTotal()
  {
    $total = Db::name('vb_file')->count();

    $file = $this->totalFile();
    $dir  = dirname($file);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    file_put_contents($file, json_encode([
      'total'      => $total,
      'refresh_at' => time(),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);

    return die_json(200, 'success', ['total' => $total]);
  }

  private function totalFile(): string
  {
    return dirname(__DIR__, 2) . self::TOTAL_JSON;
  }

  /**
   * 读缓存的总数。文件不在 / 读不出来 / 内容坏了都返回 null，
   * 让 list() 退回自己 count —— 缓存坏一次不该让页面打不开。
   */
  private function readTotal(): ?int
  {
    $file = $this->totalFile();
    if (!is_file($file)) return null;

    $data = json_decode((string) file_get_contents($file), true);

    return is_array($data) && isset($data['total']) && is_numeric($data['total'])
      ? (int) $data['total']
      : null;
  }
}
