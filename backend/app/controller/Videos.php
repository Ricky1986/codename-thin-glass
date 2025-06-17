<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Videos extends BaseController
{
  public function index()
  {
    return view();
  }

  function list()
  {
    $recommend = [134022, 134023, 134024];
    // $recommend = [22, 358, 359, 360, 362];

    //取得全部视频
    $videos = safe(fn() => Db::name('vb_file')
      ->where('uri', 'like', '%.mp4')
      ->select()
      ->toArray());

    // dd($videos);

    //按照ID
    $videosById = [];
    foreach ($videos as $video) {
      $id = $video['id'];

      $video['metadata'] = [];
      $video['metadata']['create_at'] = $video['create_at'];
      unset($video['create_at']);

      //设置权重
      $video['weight'] = 0; //推荐权重
      in_array($id, $recommend) && $video['weight']++;

      $video['event_time'] = 0;

      $videosById[$id] = $video;
    }

    //取得文件ID集合
    $ids = array_keys($videosById);

    //取得元信息
    $metadata = Db::name('vb_meta')
      ->where('file_id', 'in', $ids)
      ->select();

    // dd($metadata);

    //填入元信息
    foreach ($metadata as $meta) {
      $fileId = $meta['file_id'];
      $metaName = $meta['name'];
      $metaValue = $meta['value'];
      $videosById[$fileId]['metadata'][$metaName] = $metaValue;

      if ($metaName === 'event_time') {
        $videosById[$fileId]['event_time'] = (int)$metaValue;
      }
    }


    //乱序
    $videos = $this->sortByWeightThenTime($videosById);

    // dd($videos);


    die_json(200, '', $videos);
  }


  // function sortByWeightWithShuffle(array $items)
  // {
  //   // 先整体打乱数组
  //   shuffle($items);

  //   usort($items, function ($a, $b) {
  //     return $b['event_time'] <=> $a['event_time'];  // event_time 降序
  //   });

  //   // 按 weight 排序
  //   usort($items, function ($a, $b) {
  //     return $b['weight'] <=> $a['weight'];  // weight 降序
  //   });

  //   return $items;
  // }

  function sortByWeightThenTime(array $items)
  {
    // 为乱序打散添加随机数
    foreach ($items as &$item) {
      $item['_rand'] = mt_rand();
    }

    // 排序规则：
    // 1. weight=1 在前（降序）
    // 2. event_time 降序
    // 3. _rand 升序（打散同时间的顺序）
    usort($items, function ($a, $b) {
      return [$b['weight'], $b['event_time'], $a['_rand']] <=> [$a['weight'], $a['event_time'], $b['_rand']];
    });

    // 去除临时字段
    foreach ($items as &$item) {
      unset($item['_rand']);
    }

    return $items;
  }
}
