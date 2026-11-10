<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 公开搜索：搜 vb_file_index.content。
 *
 * vb_file_index 一行对应一个文件，content 是「文件名 + 标签 + 歌词/正文」拼起来的一段纯文本；
 * 真正展示用的标题和文件地址在 vb_file 里，按 file_id 关联。
 * 只搜公开文件（is_public = 1），私有的文件名和歌词不该出现在公开搜索里。
 *
 * 返回结构和旧的 /song/search 保持一致（keyword / list / current_page / total），
 * search-new 的 useSearchResult 不用改。
 */
class Search extends BaseController
{
  /** 每页条数。文档和视频是缩略图网格，一页多放两个 */
  const PER_PAGE = 10;
  const PER_PAGE_GRID = 12;

  /**
   * GET /search/index?q=关键词&page=1&type=audio|doc|video
   *
   * q 里用空格分隔多个关键词（全角空格也认），取交集：每个词都要命中 content。
   * type 按 uri 后缀过滤：audio = .mp3，video = .mp4，doc = .pdf/.jpg。
   * 空 q 直接回空列表，不去扫一遍全表。
   */
  function index()
  {
    $q = trim((string) input('param.q', ''));

    // 类型筛选：只认这三个值，没传或传了别的都按默认的「音频」
    $type = (string) input('param.type', 'audio');
    if (!in_array($type, ['audio', 'doc', 'video'], true)) {
      $type = 'audio';
    }

    $perPage = in_array($type, ['doc', 'video'], true) ? self::PER_PAGE_GRID : self::PER_PAGE;

    $keywords = preg_split('/[\s\x{3000}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
    if (!$keywords) {
      return die_json(200, 'success', [
        'keyword'      => [],
        'list'         => [],
        'current_page' => 1,
        'total'        => 0,
        'type'         => $type,
        'page_size'    => $perPage,
      ]);
    }

    $query = Db::name('vb_file_index')
      ->alias('i')
      ->join('vb_file f', 'f.id = i.file_id')
      ->where('f.is_public', 1);

    // 类型按 uri 后缀区分：音频 .mp3、视频 .mp4、文档 .pdf/.jpg
    if ($type === 'audio') {
      $query->where('f.uri', 'like', '%.mp3');
    } elseif ($type === 'video') {
      $query->where('f.uri', 'like', '%.mp4');
    } elseif ($type === 'doc') {
      $query->where(function ($q) {
        $q->where('f.uri', 'like', '%.pdf')->whereOr('f.uri', 'like', '%.jpg');
      });
    }

    foreach ($keywords as $word) {
      // 转义 like 的通配符，免得用户输的 % / _ 把整段 content 都匹配上
      $query->where('i.content', 'like', '%' . addcslashes($word, '%_\\') . '%');
    }

    // 排序：关键字在 content 里出现得越靠前越优先；多个关键字取最靠前的那个。
    // LOCATE 区分大小写，跟 LIKE 一致地先转小写；没定位到的给个大数排到最后。
    // 位置相同再按 id 倒序，保证翻页顺序稳定。
    $posParts = [];
    foreach ($keywords as $word) {
      $posParts[] = 'COALESCE(NULLIF(LOCATE(LOWER(?), LOWER(i.content)), 0), 4294967295)';
    }

    // LEAST 至少两个参数，只有一个关键字时直接用位置表达式
    $posExpr = count($posParts) > 1 ? 'LEAST(' . implode(', ', $posParts) . ')' : $posParts[0];

    $data = $query
      ->field('i.file_id, i.content, f.title, f.uri')
      ->orderRaw($posExpr . ' ASC', $keywords)
      ->order('i.id', 'desc')
      ->paginate($perPage)
      ->toArray();

    $list = [];
    foreach ($data['data'] as $row) {
      $id    = (int) $row['file_id'];
      $title = trim((string) $row['title']);

      $list[] = [
        'id'      => $id,
        'title'   => $title !== '' ? $title : ('未命名 ' . $id),
        'content' => trim((string) $row['content']),
        'uri'     => (string) $row['uri'],
      ];
    }

    die_json(200, 'success', [
      'keyword'      => $keywords,
      'list'         => $list,
      'current_page' => (int) $data['current_page'],
      'total'        => (int) $data['total'],
      'type'         => $type,
      'page_size'    => $perPage,
    ]);
  }

}
