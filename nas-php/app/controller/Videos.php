<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

// 原来的 index()（渲染 view/videos/index.tp.php，一个只写着 "nas" 的占位页）已删除，
// /videos 这个路由不存在了 —— 视频页很早就是 public/app/videos/index.html。
// 这里的 list() 等接口照常，供该页调用。
class Videos extends BaseController
{
  /*
   * 连播开关存在 public/json/video-auto-next.json，形如：
   *   { "1": true }
   * 外层 key 是 user_id，值是这个人开没开连播。
   *
   * 和喜欢一样按登录用户存：换台设备登同一个账号，开关还是那个状态。
   * 文件里只留「开着」的人，关掉的直接删掉这条，不攒一堆 false。
   */
  private function autoNextFile(): string
  {
    return $this->jsonFile('video-auto-next');
  }

  private function jsonFile(string $name): string
  {
    return dirname(__DIR__, 2) . '/public/json/' . $name . '.json';
  }

  /**
   * 读 public/json 下的一个文件。
   * 文件不存在 / 内容坏了 / 解出来不是数组，一律当空数据处理，不抛异常：
   * 这是可以再生的用户数据，坏一次不该让接口 500，页面照样能打开。
   */
  private function readJson(string $file): array
  {
    if (!is_file($file)) return [];

    $data = json_decode((string) file_get_contents($file), true);

    return is_array($data) ? $data : [];
  }

  private function writeJson(string $file, array $data): void
  {
    $dir = dirname($file);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    // LOCK_EX：两个请求同时写时，避免后写的把先写的整个覆盖掉
    file_put_contents(
      $file,
      json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
      LOCK_EX
    );
  }

  /**
   * GET /videos/likes
   * 所有视频的喜欢情况，供页面加载时渲染按钮：
   *   { "134022": { "count": 2, "liked": true }, ... }
   *
   * 只列出至少被点过一次的视频；没出现在结果里的就是 count=0、liked=false。
   * liked 是「当前登录用户点没点过」，所以要带 token。
   * liked_time 是当前用户点这条的时间（别人点的不算），页面按它倒序排「我喜欢的」。
   *
   * 数据在 vb_file_user_rel：一行 = 一个用户对一个文件的关系，
   * user_id / file_id / is_liked(0|1) / liked_updated_time(点喜欢时的秒级时间戳)。
   * 原来是 public/json/video-likes.json，里面的记录已按同样的语义导进表。
   *
   * 计数不另存一份，就数 is_liked=1 的行 —— 存两份迟早会对不上，
   * 而且「谁点过」本来就是计数的来源，多存一个数字没有任何信息量。
   */
  function likes()
  {
    $userId = get_current_user_id();

    $rows = Db::name('vb_file_user_rel')
      ->where('is_liked', 1)
      ->field('file_id, user_id, liked_updated_time')
      ->select()
      ->toArray();

    $result = [];
    foreach ($rows as $row) {
      $videoId = (string) $row['file_id'];

      if (!isset($result[$videoId])) {
        // liked_time 只有当前用户自己那条才有意义，别人什么时候点的与我无关
        $result[$videoId] = ['count' => 0, 'liked' => false, 'liked_time' => 0];
      }

      $result[$videoId]['count']++;
      if ((int) $row['user_id'] === $userId) {
        $result[$videoId]['liked'] = true;
        $result[$videoId]['liked_time'] = (int) $row['liked_updated_time'];
      }
    }

    die_json(200, 'success', $result);
  }

  /**
   * GET /videos/liked
   * 某个人喜欢的视频，按点喜欢的时间倒序（刚点的在最前）。
   *
   * URL 上带 user_id 就是那个人的（展示页 /app/homepage.html?user_id=2 用这条），
   * 没带就退回当前登录用户 —— 和 Profile::readUserId() 一个规矩。
   *
   * 跟上面的 likes() 不是一回事：likes() 是给播放器页用的「所有视频的喜欢情况」，
   * 一次给全量；这里只给这个人点过的那几条，而且直接给整条视频 —— 主页那张卡片
   * 要缩略图、标题、作者，光给 id 前端还得再拉一遍全部视频。
   *
   * vb_file_user_rel 里 mp3 和 mp4 混着放，所以得按 uri 再收一道，
   * 不然喜欢的歌会跑到「喜欢的视频」里来。
   */
  function liked()
  {
    $currentId = get_current_user_id();

    $userId = (int) input('param.user_id', 0);
    if ($userId <= 0) $userId = $currentId;

    $ids = Db::name('vb_file_user_rel')
      ->where('user_id', $userId)
      ->where('is_liked', 1)
      ->order('liked_updated_time', 'desc')
      ->column('file_id');

    if (!$ids) {
      die_json(200, 'success', ['list' => []]);
    }

    $videos = Db::name('vb_file')
      ->field('id, title, uri')
      ->where('id', 'in', $ids)
      ->where('uri', 'like', '%.mp4')
      ->select()
      ->toArray();

    // 作者在 vb_meta 里，一次把这批的取回来，别在循环里逐条查
    $authors = Db::name('vb_meta')
      ->where('file_id', 'in', $ids)
      ->where('name', 'author')
      ->column('value', 'file_id');

    // 点赞数不另存一份，就数 is_liked=1 的行（别人点的也算），一次 GROUP BY 取回来
    $countRows = Db::name('vb_file_user_rel')
      ->field(['file_id', Db::raw('count(*) as cnt')])
      ->where('file_id', 'in', $ids)
      ->where('is_liked', 1)
      ->group('file_id')
      ->select()
      ->toArray();
    $counts = array_column($countRows, 'cnt', 'file_id');

    $videosById = [];
    foreach ($videos as $video) {
      $id = $video['id'];

      $videosById[$id] = [
        'id' => $id,
        'title' => $video['title'],
        'uri' => $video['uri'],
        // 嵌套成 metadata.author，跟 /videos/list 一个形状，
        // 前端渲染卡片那段就能从 videos.html 直接搬过来
        'metadata' => ['author' => $authors[$id] ?? ''],
        'like_count' => (int) ($counts[$id] ?? 0),
      ];
    }

    // 按 vb_file_user_rel 的顺序（点喜欢的时间）排，不是 vb_file 查出来的顺序；
    // 文件已经删了的行（$videosById 里没有）跳过
    $list = [];
    foreach ($ids as $id) {
      if (isset($videosById[$id])) $list[] = $videosById[$id];
    }

    die_json(200, 'success', ['list' => $list]);
  }

  /**
   * POST /videos/like
   * Body: { id: 视频id }
   *
   * 点一下就是切换：没点过就点上，点过就取消。返回切换后的状态，前端直接照抄，
   * 不用自己算 —— 前端自己记状态的话，多开一个标签页就会不同步。
   */
  function like()
  {
    $userId = get_current_user_id();

    $id = input('param.id');
    if (!is_numeric($id)) {
      return die_json(400, '缺少 id 参数');
    }
    $id = (int) $id;

    // 一个人对一个文件只有一行。这行可能已经存在但 is_liked=0（取消过又没删），
    // 复用它而不是插新行 —— 那样攒着同一对 user_id/file_id 的多行，谁也不知道该信哪行。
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

    $count = Db::name('vb_file_user_rel')
      ->where('file_id', $id)
      ->where('is_liked', 1)
      ->count();

    // liked_time 跟着一起回，前端拿它排「我喜欢的」的顺序：刚点的这条得排在最前
    die_json(200, 'success', [
      'id' => $id,
      'liked' => $liked,
      'count' => $count,
      'liked_time' => $liked ? $now : 0,
    ]);
  }

  /**
   * 连播开关。
   * GET  /videos/autonext           读，返回 { value: true|false }
   * POST /videos/autonext           写，Body: { value: 1|0 }
   *
   * 读写合一个 action，靠请求方法区分：这俩操作的就是同一份数据，
   * 拆成两个 URL 反而要在两边各写一遍文件名和读文件的代码。
   */
  function autonext()
  {
    $userId = get_current_user_id();
    $file = $this->autoNextFile();
    $settings = $this->readJson($file);

    if (!request()->isPost()) {
      //没记过的人就是没开
      die_json(200, 'success', ['value' => !empty($settings[$userId])]);
    }

    $value = input('param.value');
    if ($value === null) {
      return die_json(400, '缺少 value 参数');
    }

    $value = (bool) $value;

    if ($value) {
      $settings[$userId] = true;
    } else {
      unset($settings[$userId]);
    }

    $this->writeJson($file, $settings);

    die_json(200, 'success', ['value' => $value]);
  }

  function list()
  {
    $recommend = [134022, 134023, 134024];
    // $recommend = [22, 358, 359, 360, 362];

    //取得全部视频
    $videos = Db::name('vb_file')
      ->where('uri', 'like', '%.mp4')
      ->select()
      ->toArray();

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


    // dd($videos);


    //乱序
    $videos = $this->sortVideos($videosById);

    // dd($videos);


    die_json(200, '', $videos);
  }

  /*
    weight == 1 的视频：
      必须在前；
      内部顺序每次随机；

    其余视频：
      每连续 10 个中，随机抽取 6 个“2018年以后的”，4 个“2018年以前的”；
      这 6 和 4 不是先后顺序拼接，而是各自随机后合并；
      整体顺序是拼接出来的一组一组；
      每次刷新都应略有不同（不按 event_time 排序）。
   */

  function sortVideos(array $videos): array
  {
    $cutoffTime = strtotime('2018-01-01'); // 1514736000

    $recommended = [];
    $newVideos = [];
    $oldVideos = [];

    foreach ($videos as $video) {
      if (($video['weight'] ?? 0) == 1) {
        $recommended[] = $video;
      } else {
        $et = intval($video['event_time'] ?? 0);
        if ($et >= $cutoffTime) {
          $newVideos[] = $video;
        } else {
          $oldVideos[] = $video;
        }
      }
    }

    // 推荐视频随机顺序
    shuffle($recommended);

    // 非推荐的随机选取，每组10个：随机6个new + 随机4个old
    shuffle($newVideos);
    shuffle($oldVideos);

    $mixed = [];
    while (!empty($newVideos) || !empty($oldVideos)) {
      $chunk = [];

      // 从新视频中随机拿最多6个
      for ($i = 0; $i < 6 && !empty($newVideos); $i++) {
        $chunk[] = array_pop($newVideos);
      }

      // 从旧视频中随机拿最多4个
      for ($i = 0; $i < 4 && !empty($oldVideos); $i++) {
        $chunk[] = array_pop($oldVideos);
      }

      // 如果不满10个，则尽量从剩下的补
      while (count($chunk) < 10 && (!empty($newVideos) || !empty($oldVideos))) {
        if (!empty($newVideos)) {
          $chunk[] = array_pop($newVideos);
        } elseif (!empty($oldVideos)) {
          $chunk[] = array_pop($oldVideos);
        }
      }

      // 再次打乱chunk内部顺序
      shuffle($chunk);

      $mixed = array_merge($mixed, $chunk);
    }

    return array_merge($recommended, $mixed);
  }



  function sortByWeightWithShuffle(array $items)
  {
    // 先整体打乱数组
    shuffle($items);

    // 按 weight 排序
    usort($items, function ($a, $b) {
      return $b['weight'] <=> $a['weight'];  // weight 降序
    });

    return $items;
  }



  function sortByWeightWithShuffle2(array $items)
  {
    // 先整体打乱数组
    shuffle($items);

    usort($items, function ($a, $b) {
      return $b['event_time'] <=> $a['event_time'];  // event_time 降序
    });

    // 按 weight 排序
    usort($items, function ($a, $b) {
      return $b['weight'] <=> $a['weight'];  // weight 降序
    });

    return $items;
  }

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

  function sortByWeightThenTime2(array $items)
  {
    // 步骤1：拆成两组：weight=1 和 其余
    $weightOne = [];
    $others = [];

    foreach ($items as $item) {
      if ($item['weight'] == 1) {
        $weightOne[] = $item;
      } else {
        $others[] = $item;
      }
    }

    // 步骤2：准备 others 中的两个子集：
    // - 时间降序部分
    // - 随机部分
    $othersByTime = $others;
    usort($othersByTime, function ($a, $b) {
      return $b['event_time'] <=> $a['event_time'];
    });

    $othersByRand = $others;
    shuffle($othersByRand);

    // 步骤3：合成最终结果
    $result = [];

    // 先放 weight=1 的
    foreach ($weightOne as $item) {
      $result[] = $item;
    }

    // 再分配 others：奇数位按 event_time，偶数位随机
    $i = count($result); // 从当前位置开始继续添加
    $timeIndex = 0;
    $randIndex = 0;

    while ($timeIndex < count($othersByTime) || $randIndex < count($othersByRand)) {
      if ($i % 2 == 0) {
        // 偶数位 -> 随机
        if ($randIndex < count($othersByRand)) {
          $result[] = $othersByRand[$randIndex++];
        }
      } else {
        // 奇数位 -> 按时间
        if ($timeIndex < count($othersByTime)) {
          $result[] = $othersByTime[$timeIndex++];
        }
      }
      $i++;
    }

    return $result;
  }
}
