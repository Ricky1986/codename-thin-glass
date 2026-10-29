<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 题库的接口。
 *
 * 页面本身是 public/app/tiku.html，一个纯静态文件，不经过这里 —— 它自己取下面的接口，
 * 所以这边只有数据，没有 view()。表结构见 sql/tiku.sql。
 */
class Tiku extends BaseController
{
  /**
   * GET /tiku/list
   * 当前用户的题目，新的在前。
   *
   * module_id 支持多个，逗号分隔（左栏勾几个就筛几个）；传空串 = 全部模块。
   *
   * 标记：tag 传具体值 = 只看这个标记的，tag_none=1 = 只看没标记的，两个都不传 = 不筛。
   * 跟 module_id 是「与」的关系，两边都传就都得满足。
   *
   * keyword：题目或答案里带上这个词就算命中（搜的是「这道题」，两边都是它的正文）。
   * 跟上面两个也是「与」的关系 —— 试卷页搜的时候压根不带 module_id，那就是全库搜。
   *
   * 0 是合法值，对应左栏那个「默认」：加模块字段之前建的老数据都在 module_id=0。
   * 所以不能拿 0 当「全部」用，不筛只有「传空」这一种走法。
   */
  public function list()
  {
    $userId = get_current_user_id();
    $raw = trim((string) input('param.module_id', ''));

    $query = Db::name('vb_tiku')->where('user_id', $userId);

    // "3,7"、"0"、"" 都能吃。空串跟 "0" 是两回事，别混
    if ($raw !== '') {
      $query->whereIn('module_id', array_map('intval', explode(',', $raw)));
    }

    $this->whereTag($query);

    // 题目、答案两处都搜。两条 like 得用一个闭包包起来（同 File.php 那个 type 筛子）：
    // 不包的话 whereOr 会把上面几条筛子一起 or 掉，变成「模块不对、但答案里有这个词」
    // 的题也被捞出来
    $keyword = trim((string) input('param.keyword', ''));
    if ($keyword !== '') {
      // 转义一下，免得用户输个 % 或 _ 就当通配符使（MySQL 的 like 认反斜杠）
      $like = '%' . addcslashes($keyword, '%_\\') . '%';
      $query->where(function ($q) use ($like) {
        $q->where('question', 'like', $like)->whereOr('answer', 'like', $like);
      });
    }

    $data = $query->order('id', 'desc')->select()->toArray();

    return die_json(data: $data);
  }

  /**
   * 标记那个筛子，list 和 modules 共用。抽出来是因为两处口径必须一模一样：
   * 左栏括号里的数和右边筛出来的题对不上，那这页就是自相矛盾的。
   *
   * 「没标记」单给一个参数，不用空串表示：空串在这两个接口上已经是「不筛」了，
   * 两种意思共用一个值，读代码时容易看岔
   *
   * @param \think\db\Query $query 已经带上 user_id 的那个查询
   */
  private function whereTag($query): void
  {
    $tag = trim((string) input('param.tag', ''));

    if ((string) input('param.tag_none', '') !== '') {
      $query->whereNull('tag');
    } elseif ($tag !== '') {
      $query->where('tag', $tag);
    }
  }

  /**
   * 按模块分组数题，返回 module_id => 题数。
   *
   * $filter 为 true 时带上上面那个标记筛子（左栏括号里显示的就是它），
   * false 时数全部（页面拿它判「这个模块是不是空的」）。
   *
   * 一次 GROUP BY 把题数全取回来，比在循环里逐个 count 少 N 次查询。
   * 不按模块 id 过滤：module_id = 0 那些（「默认」）也得一起数出来，
   * 反正都在同一张表上，多扫的就是它们
   *
   * @return array<int, int>
   */
  private function countByModule(int $userId, bool $filter): array
  {
    $query = Db::name('vb_tiku')->where('user_id', $userId);

    if ($filter) {
      $this->whereTag($query);
    }

    $rows = $query
      ->field(['module_id', Db::raw('count(*) as cnt')])
      ->group('module_id')
      ->select()
      ->toArray();

    return array_map('intval', array_column($rows, 'cnt', 'module_id'));
  }

  /**
   * GET /tiku/modules
   * 当前用户的模块列表，顺序就是建的先后（下拉里不跳来跳去）。
   *
   * 每项带两个数：
   *   count  这个模块下有几道题，左栏模块名后面要显示 —— 跟着标记筛选走
   *   total  这个模块一共几道题，不管筛选 —— 页面拿它判删不删
   * 另外单给一个 uncategorized：module_id = 0 的题数，也就是左栏那个「默认」。
   *
   * count 跟着筛是因为左栏那个数就是给人看「这个模块里有几道题能看」的：
   * 勾着某个标记还显示全量，跟右边筛出来的题对不上。
   *
   * 模块清单本身不筛：一个模块筛完剩 0 道也照样列出来（显示 0），
   * 不然勾着某个标记时左栏会少几行，看着像模块没了。
   *
   * 标记参数（tag / tag_none）的格式跟 list 完全一样。
   */
  public function modules()
  {
    $userId = get_current_user_id();

    $data = Db::name('vb_tiku_module')
      ->where('user_id', $userId)
      ->order('id', 'asc')
      ->select()
      ->toArray();

    // 顶上那排拖着换过的先后（见 moduleOrder）。存着就按它摆；
    // 排不上名的 —— 新加的模块、或者顺序里压根没有的 —— 一律排在有顺序的那些后面，
    // 之间再按 id 升序：这样新模块落在排尾，两次刷新之间也不会跳来跳去
    $order = $this->readModuleOrder($userId);
    if ($order) {
      $rank = array_flip($order);
      usort($data, function ($a, $b) use ($rank) {
        $ra = $rank[$a['id']] ?? PHP_INT_MAX;
        $rb = $rank[$b['id']] ?? PHP_INT_MAX;
        return $ra === $rb ? $a['id'] <=> $b['id'] : $ra <=> $rb;
      });
    }

    $counts = $this->countByModule($userId, true);
    $totals = $this->countByModule($userId, false);

    foreach ($data as &$item) {
      // 一道题都没有的模块不会出现在 GROUP BY 结果里，这里补 0
      $item['count'] = $counts[$item['id']] ?? 0;
      $item['total'] = $totals[$item['id']] ?? 0;
    }
    unset($item);

    // 「默认」不是真模块，不能混进上面的清单 —— 混进去左栏就多出一行能改名的模块、
    // 下拉里也会跟写死的那项重掉，所以题数单独给一个字段
    return die_json(data: [
      'modules' => $data,
      'uncategorized' => $counts[0] ?? 0,
    ]);
  }

  /**
   * GET /tiku/tags
   * 当前用户用过的所有标记，给页面上那列 tag 筛选器建按钮用。
   *
   * 每项给名字 + 题数，按钮上显示成「熟悉(5)」。
   *
   * 可以带一个 module_id（格式同 list，逗号分隔的一串）：带上时这些数都在这个模块里数 ——
   * 页面上正看着哪个模块，按钮后面那个数就该是那个模块里的题数，不然写着 5 却只翻出 3 道。
   * 不带就是全部题（试卷页一个模块都没选时就是这情况：没有范围可数）。
   *
   * 数跟着模块走，清单不跟着走：这个模块里一道都没有的标记也照样列出来（显示 0），
   * 不然换个模块就少几行按钮、正筛着的那个还可能直接消失，那就不像个筛选器了。
   *
   * 一律不按当前选中的标记筛 —— 筛子不筛自己。
   *
   * 另外单给两个数：none = 没标记的题数（对应「未标记」那一项），
   * all = 题数总计（对应「全部」那一项）。这两项不是真标记，不能混进上面的清单。
   */
  public function tags()
  {
    $userId = get_current_user_id();

    // 清单：全部标记，决定有哪几个按钮。一次 GROUP BY 把每个标记的题数都取回来，
    // 比先取名字再逐个 count 少 N 次查询
    $rows = Db::name('vb_tiku')
      ->where('user_id', $userId)
      ->field(['tag'])
      ->group('tag')
      ->order('tag', 'asc')
      ->select()
      ->toArray();

    // 数：带上模块筛子再 GROUP BY 一次。跟 countByModule 一个走法 ——
    // 「这个模块里有几道」和「有没有这个标记」是两件事，得分开数
    $query = Db::name('vb_tiku')->where('user_id', $userId);
    $raw = trim((string) input('param.module_id', ''));
    if ($raw !== '') {
      $query->whereIn('module_id', array_map('intval', explode(',', $raw)));
    }

    $counted = $query
      ->field(['tag', Db::raw('count(*) as cnt')])
      ->group('tag')
      ->select()
      ->toArray();

    // tag 为 NULL 的那一组就是「未标记」：没标记的题存的是 NULL 不是空串（见 tag()）
    $byTag = [];
    $none = 0;
    $all = 0;

    foreach ($counted as $row) {
      $count = intval($row['cnt']);
      $all += $count;

      if ($row['tag'] === null) {
        $none = $count;
      } else {
        $byTag[$row['tag']] = $count;
      }
    }

    $tags = [];
    foreach ($rows as $row) {
      // NULL 那一项不在这儿出：它对应的是「未标记」，单走上面的 none
      if ($row['tag'] === null) {
        continue;
      }
      // 这个模块里一道都没有的标记，数出来是 0（不在 GROUP BY 结果里）
      $tags[] = ['tag' => $row['tag'], 'count' => $byTag[$row['tag']] ?? 0];
    }

    return die_json(data: ['tags' => $tags, 'none' => $none, 'all' => $all]);
  }

  /**
   * 模块名的校验，saveModule/updateModule 共用。不过关就在这里 die_json 掉，过了返回 trim 好的名字。
   *
   * 跟 checkForm 一个道理：新建和改名两边口径必须一模一样，不然会出现
   * 「新建时不让叫的名字，改名时能改上」这种说不通的事。
   *
   * @param int $excludeId 改名时传自己的 id。重名要查，但得把自己排掉，
   *                       否则原名原样提交（只动了个空格）也会报「已经存在」
   */
  private function checkModuleName(int $userId, string $name, int $excludeId = 0): string
  {
    // trim 之后再判空：全是空白的名字存进去，左栏那一行就是空的，既没法看也没法点
    $name = trim($name);

    if ($name === '') {
      die_json(code: 400, msg: '模块名不能为空');
    }
    // 列宽 varchar(50)，按字符数算，超了让 MySQL 截断不如直接拦住
    if (mb_strlen($name) > 50) {
      die_json(code: 400, msg: '模块名最多 50 个字');
    }

    // 先查一次是为了给出人话的提示；查完到写入之间还有窗口，兜底靠 uk_user_name
    $query = Db::name('vb_tiku_module')->where('user_id', $userId)->where('name', $name);
    if ($excludeId) {
      $query->where('id', '<>', $excludeId);
    }
    if ($query->find()) {
      die_json(code: 400, msg: '模块「' . $name . '」已经存在');
    }

    return $name;
  }

  /**
   * POST /tiku/saveModule
   * Body: { name }
   */
  public function saveModule()
  {
    $userId = get_current_user_id();
    $name = $this->checkModuleName($userId, (string) input('param.name'));

    $now = intval(microtime(1) * 1000);

    try {
      $id = Db::name('vb_tiku_module')->insertGetId([
        'user_id' => $userId,
        'name' => $name,
        'created_time' => $now,
        'updated_time' => $now,
      ]);
    } catch (\Throwable $e) {
      // 并发下被别处抢先插了同一个名字，唯一键会在这里拦下来
      return die_json(code: 400, msg: '模块「' . $name . '」已经存在');
    }

    return die_json(data: ['id' => $id, 'name' => $name]);
  }

  /**
   * POST /tiku/updateModule
   * Body: { id, name }
   *
   * 改自己名下的模块名。题目是靠 module_id 挂上来的，改名不动这层关系，
   * 所以这里不碰 vb_tiku。
   */
  public function updateModule()
  {
    $userId = get_current_user_id();
    $id = intval(input('param.id'));

    // 带 user_id 一起查：只按 id 查、不校验归属的话，构造个 id 就能改别人的模块。
    // 放在名字校验之前：id 不对就直说「不存在」，别拿重名说事
    $exists = Db::name('vb_tiku_module')->where('id', $id)->where('user_id', $userId)->find();
    if (!$exists) {
      return die_json(code: 400, msg: '模块不存在');
    }

    $name = $this->checkModuleName($userId, (string) input('param.name'), $id);

    try {
      Db::name('vb_tiku_module')
        ->where('id', $id)
        ->where('user_id', $userId)
        ->update([
          'name' => $name,
          'updated_time' => intval(microtime(1) * 1000),
        ]);
    } catch (\Throwable $e) {
      // 并发下跟别处撞了同一个名字，唯一键会在这里拦下来
      return die_json(code: 400, msg: '模块「' . $name . '」已经存在');
    }

    return die_json(data: ['id' => $id, 'name' => $name]);
  }

  /**
   * POST /tiku/deleteModule
   * Body: { id }
   *
   * 删自己名下的模块。只让删一道题都没有的：有题的模块删掉之后，那些题还挂在
   * 这个不存在的 module_id 上，左栏按模块筛就再也筛不出它们（入口没了），
   * 等于凭空少了几道题。要删得先把题挪走。
   */
  public function deleteModule()
  {
    $userId = get_current_user_id();
    $id = intval(input('param.id'));

    // 带 user_id 一起查：只按 id 查、不校验归属的话，构造个 id 就能删别人的模块
    $module = Db::name('vb_tiku_module')->where('id', $id)->where('user_id', $userId)->find();
    if (!$module) {
      return die_json(code: 400, msg: '模块不存在');
    }

    // 题数以后端为准：页面只在空模块上显示删除按钮，但那是页面的事，接口得自己拦。
    // 查完到删之间还有窗口（另一个标签页正好往里存了道题），没做事务，认了
    $count = intval(
      Db::name('vb_tiku')->where('user_id', $userId)->where('module_id', $id)->count()
    );
    if ($count > 0) {
      return die_json(code: 400, msg: '模块「' . $module['name'] . '」里还有 ' . $count . ' 道题，先挪走再删');
    }

    Db::name('vb_tiku_module')->where('id', $id)->where('user_id', $userId)->delete();

    return die_json();
  }

  /**
   * 模块拖出来的先后，存在 data/tiku-module-order.json，形如：
   *   { "12": [5, 3, 9] }
   * 外层按 user_id 分人，值是这个人模块 id 的先后。
   *
   * 为什么是文件不是 vb_user_app_option 那一列（tiku_options 就在那儿，filter/showall 都存它）：
   * 这一份是照要求放的，路径跟 Workspace 那几个缓存同一个 data/ 目录。
   * 认人还是得认 —— 模块是按人分的，不套这一层，两个人 id 撞上就会互相把顺序搅乱。
   */
  private function orderFile(): string
  {
    return dirname(__DIR__, 2) . '/data/tiku-module-order.json';
  }

  /**
   * 读这个人存下来的先后。
   *
   * 文件不在 / 内容坏了 / 解出来不是数组 / 这个人没记过，一律当空，不抛异常 ——
   * 这是拖一下就能再攒回来的东西，坏一次不该让接口 500。
   *
   * @return int[] 没记过就是空数组
   */
  private function readModuleOrder(int $userId): array
  {
    $file = $this->orderFile();
    if (!is_file($file)) return [];

    $all = json_decode((string) file_get_contents($file), true);
    if (!is_array($all)) {
      trace('Tiku: data/tiku-module-order.json 不是合法 JSON', 'error');
      return [];
    }

    $ids = $all[$userId] ?? [];
    if (!is_array($ids)) return [];

    // 过一遍 intval + array_values：文件是手也能改的，里头可能是字符串、也可能被人
    // 删出一串不连号的键，下游（modules() 那张名次表）要的是一张干净的整数列表
    //（同 Index::recent 读的时候也补这一道）
    return array_values(array_map('intval', $ids));
  }

  /**
   * 整份读出来换掉这个人那一格再写回：这个文件是所有人共用的一份，
   * 只写自己那一格会把别人抹了（同 writeOptions 对整列的读改写）。
   *
   * 空数组 = 没拖过，不留这一格：没有这一格和「是空的」是同一个意思，
   * 多一种写法读的时候就得两头都防。
   */
  private function writeModuleOrder(int $userId, array $ids): void
  {
    $file = $this->orderFile();

    $all = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    if (!is_array($all)) $all = [];

    if ($ids) {
      $all[$userId] = array_values($ids);
    } else {
      unset($all[$userId]);
    }

    $dir = dirname($file);
    if (!is_dir($dir)) {
      mkdir($dir, 0755, true);
    }

    // 带缩进：这个文件躺在 data/ 下，是给人也能打开看的（同 Workspace 写的两个缓存），
    // 不像 tiku_options 那一列是纯给程序读的。
    // 外层转成对象再编码：php 的空数组会编成 []，这一份该是个对象
    $json = json_encode((object) $all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
      die_json(code: 500, msg: '模块顺序序列化失败');
    }

    file_put_contents($file, $json);
  }

  /**
   * POST /tiku/moduleOrder
   * Body: { ids: "5,3,9" }
   *
   * 顶栏那排模块拖出来的先后。只写不读：这个顺序由 /tiku/modules 一起给回去，
   * 不用再多开一个读的口子。
   *
   * ids 的格式跟 /tiku/filter 的 module_id 完全一样，逗号分隔的一串。
   * 不校验每个 id 是不是这个人的模块：顺序里混进一个对不上的 id 是无害的，
   * modules() 排不上就不排，它自己会掉到后面去。
   */
  public function moduleOrder()
  {
    $userId = get_current_user_id();

    // 自动路由不拦请求方法，写接口得自己把门（同 tag()）
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '只支持 POST');
    }

    $raw = trim((string) input('param.ids', ''));
    $ids = $raw === '' ? [] : array_values(array_unique(array_map('intval', explode(',', $raw))));

    // 0 和负数不是模块（0 是「默认」那一栏，它钉在头一块、不参与排序），当脏数据扔掉
    $ids = array_values(array_filter($ids, function ($id) {
      return $id > 0;
    }));

    $this->writeModuleOrder($userId, $ids);

    return die_json(data: ['ids' => $ids]);
  }

  /**
   * 题目和所属模块的校验，save/update 共用。不过关就在这里 die_json 掉，过了返回 trim 好的值。
   *
   * 抽出来是因为两处口径必须一模一样：能存进去的题编辑时存不进去（或者反过来），
   * 用户只会觉得这页有毛病。die_json 会 die，所以返回类型上看着会继续往下走，实际不会。
   *
   * @return array{0: string, 1: string, 2: int} [题目, 答案, module_id]
   */
  private function checkForm(int $userId): array
  {
    // trim 之后再判空：全是空白的题目存进去，列表里就是一行看不见的东西，既没法看也没法认
    $question = trim((string) input('param.question'));
    $answer = trim((string) input('param.answer'));
    $moduleId = intval(input('param.module_id', 0));

    if ($question === '') {
      die_json(code: 400, msg: '题目不能为空');
    }
    // 答案允许为空：有的题先记下来，答案回头再补

    // 0 是合法值 = 未归类（左栏和下拉里的「默认」），不用查模块表。
    // 其余必须是自己名下的模块：不校验的话，构造个 module_id 就能把题塞进别人的模块
    if ($moduleId !== 0) {
      $module = Db::name('vb_tiku_module')->where('id', $moduleId)->where('user_id', $userId)->find();
      if (!$module) {
        die_json(code: 400, msg: '模块不存在');
      }
    }

    return [$question, $answer, $moduleId];
  }

  /**
   * POST /tiku/save
   * Body: { question, answer, module_id }
   *
   * 题目就「题目」「答案」两部分，都是字符串，外加一个所属模块。
   */
  public function save()
  {
    $userId = get_current_user_id();

    [$question, $answer, $moduleId] = $this->checkForm($userId);

    $now = intval(microtime(1) * 1000);

    $id = Db::name('vb_tiku')->insertGetId([
      'user_id' => $userId,
      'module_id' => $moduleId,
      'question' => $question,
      'answer' => $answer,
      'created_time' => $now,
      'updated_time' => $now,
    ]);

    return die_json(data: ['id' => $id]);
  }

  /**
   * POST /tiku/update
   * Body: { id, question, answer, module_id }
   *
   * 改自己名下的题。校验跟 save 走同一套 checkForm。
   */
  public function update()
  {
    $userId = get_current_user_id();
    $id = intval(input('param.id'));

    [$question, $answer, $moduleId] = $this->checkForm($userId);

    // 带 user_id 一起查：只按 id 查、不校验归属的话，构造个 id 就能改别人的题
    $exists = Db::name('vb_tiku')->where('id', $id)->where('user_id', $userId)->find();
    if (!$exists) {
      return die_json(code: 400, msg: '题目不存在');
    }

    Db::name('vb_tiku')
      ->where('id', $id)
      ->where('user_id', $userId)
      ->update([
        'question' => $question,
        'answer' => $answer,
        'module_id' => $moduleId,
        'updated_time' => intval(microtime(1) * 1000),
      ]);

    return die_json();
  }

  /**
   * POST /tiku/tag
   * Body: { id, tag }
   *
   * 给一道题挂一句自己看的标记（"易错""面试常问"之类）。没有枚举，想写什么写什么，
   * 只落在 tag 这一列上，不影响题目、答案和模块。
   *
   * 传空 = 去掉标记，存 NULL 而不是空串：列本来就是 NULL 默认，多一种「空」的写法，
   * 以后想查「哪些题有标记」就得 IS NOT NULL 和 <> '' 两头都防。
   */
  public function tag()
  {
    // 只认 POST，这道得自己拦：url_route_must 是 false，注册成 Route::post 也拦不住
    // 方法不对的请求（实测过，它落到自动路由上照样把 action 跑起来），而 GET 进来
    // tag 参数是空的 —— 那就是一次普通点击把标记清掉了
    if (!request()->isPost()) {
      return die_json(code: 405, msg: '只支持 POST');
    }

    $userId = get_current_user_id();
    $id = intval(input('param.id'));
    $tag = trim((string) input('param.tag'));

    // 跟 update 一样带 user_id 查：只按 id 写、不校验归属的话，构造个 id 就能改别人的题
    $exists = Db::name('vb_tiku')->where('id', $id)->where('user_id', $userId)->find();
    if (!$exists) {
      return die_json(code: 400, msg: '题目不存在');
    }

    // 列宽 varchar(100)，按字符数算，超了让 MySQL 截断不如直接拦住
    if (mb_strlen($tag) > 100) {
      return die_json(code: 400, msg: '标记最多 100 个字');
    }

    $tag = $tag === '' ? null : $tag;

    Db::name('vb_tiku')
      ->where('id', $id)
      ->where('user_id', $userId)
      ->update([
        'tag' => $tag,
        'updated_time' => intval(microtime(1) * 1000),
      ]);

    return die_json(data: ['id' => $id, 'tag' => $tag]);
  }

  /**
   * 题库页的那几项页面偏好，存在 vb_user_app_option 的 tiku_options 列（MySQL 的 json 类型），
   * 形如：
   *   { "modules": [0, 3], "show_all": true }
   * 一个键一项偏好：
   *   modules   左栏勾中的模块 id（0 = 左栏那个「默认」）
   *   show_all  顶上「显示所有答案」开关开没开
   *
   * 原来是 public/json/tiku-options.json（再往前是 tiku-filter.json 和
   * tiku-show-all.json 两个文件），外层按 user_id 分人；挪到这一列之后认人交给 where，
   * 值里不再套那一层（同 Profile::scopes、Index::recent）。
   *
   * 跟视频页的连播开关（/videos/autonext）一个路子，按登录用户存：
   * 换台设备登同一个账号，上次勾的、上次拨的还是那样。
   *
   * 这些是纯页面偏好，不属于题库数据：没有它页面照样能开，勾一遍拨一遍就回来了，
   * 所以不单开一张表，借用户表上这一列就够了 —— 一个人一行，本来也就是
   * 「这个人的一份数据」。
   *
   * 读：没这行 / 这列还是 NULL / 存进去的不是对象，一律当空数组，不抛异常 ——
   * 这是可以再生的数据，坏一次不该让接口 500，页面上再勾一下拨一下就长回来了。
   */
  private function readOptions(int $userId): array
  {
    $raw = Db::name('vb_user_app_option')
      ->where('user_id', $userId)
      ->value('tiku_options');

    $options = json_decode((string) $raw, true);

    return is_array($options) ? $options : [];
  }

  /**
   * 把几项并进去写回这一列：这一列存的是整份，改一项也得先把没动的那几项读出来补上，
   * 不然 update 一写就把它们抹了。
   *
   * 值是 null 的那个键直接删掉 —— 关掉的开关、一个都没勾的勾选，不留 false 和 []：
   * 没有这个键和「是空的」是同一个意思，多一种写法读的时候就得两头都防。
   */
  private function writeOptions(int $userId, array $patch): void
  {
    $options = $this->readOptions($userId);

    foreach ($patch as $key => $value) {
      if ($value === null) {
        unset($options[$key]);
      } else {
        $options[$key] = $value;
      }
    }

    // 存紧凑 JSON，不带 JSON_PRETTY_PRINT：这一列是给程序读的，不是给人看的（同 Profile::scopes）。
    // 外层转成对象再编码：php 的空数组会被 json_encode 成 []，这一列该是个对象
    $json = json_encode((object) $options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      die_json(code: 500, msg: '题库选项序列化失败');
    }

    // 行可能是这次才有的：注册流程没在 vb_user_app_option 里建过行，第一次勾模块就是这行的第一次写。
    // 先查一次再决定 update / insert，不拿 update 的返回值判：值没变的时候
    // MySQL 的 affected_rows 也是 0，跟「这行不存在」分不开（同 Profile::saveField）
    $exists = Db::name('vb_user_app_option')
      ->where('user_id', $userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_app_option')->where('user_id', $userId)->update(['tiku_options' => $json]);
    } else {
      Db::name('vb_user_app_option')->insert([
        'user_id'      => $userId,
        'tiku_options' => $json,
      ]);
    }
  }

  /**
   * GET  /tiku/filter          这个用户上次勾了哪几个模块
   * POST /tiku/filter          写，Body: { module_id: "0,3" }
   *
   * 读写合一个 action，靠请求方法区分（跟 /videos/autonext 一个走法）：
   * 两件事操作的是同一份数据，拆成两个 URL 就得在两边各写一遍存哪一项和读那几行。
   *
   * module_id 的格式跟 /tiku/list 完全一样，逗号分隔的一串，空串 = 一个都没勾
   * （同样是 "0" 表示勾了「默认」那一栏）。页面勾选一变就存这串、拿这串去筛，
   * 两边口径必须一致，不然存下来的和筛出来的不是一回事。
   */
  public function filter()
  {
    $userId = get_current_user_id();

    if (!request()->isPost()) {
      // 那一项不是数组（有人手改过这一列）就当没勾
      $ids = $this->readOptions($userId)['modules'] ?? [];

      return die_json(data: ['module_id' => is_array($ids) ? array_values(array_map('intval', $ids)) : []]);
    }

    $raw = trim((string) input('param.module_id', ''));

    // 去重：同一个模块勾两遍说不过去，存进去还会让前端那些比长度的判断（比如
    // 「选择全部」点两下要不要重取）对不上。不排序 —— 勾选本身没有顺序的意思
    $ids = $raw === '' ? [] : array_values(array_unique(array_map('intval', explode(',', $raw))));

    $this->writeOptions($userId, ['modules' => $ids ?: null]);

    return die_json(data: ['module_id' => $ids]);
  }

  /**
   * GET  /tiku/showall           读，返回 { value: true|false }
   * POST /tiku/showall           写，Body: { value: 1|0 }
   *
   * 顶上那个「显示所有答案」开关。读写合一个 action，靠请求方法区分
   * （跟 /tiku/filter、/videos/autonext 一个走法）。
   */
  public function showall()
  {
    $userId = get_current_user_id();

    if (!request()->isPost()) {
      // 没记过的人就是没开
      return die_json(data: ['value' => !empty($this->readOptions($userId)['show_all'])]);
    }

    $value = (bool) input('param.value');

    // 关掉就是没这一项，不留 false
    $this->writeOptions($userId, ['show_all' => $value ?: null]);

    return die_json(data: ['value' => $value]);
  }
}
