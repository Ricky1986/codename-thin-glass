<?php

namespace app\controller;

use app\BaseController;

class Workspace extends BaseController
{
  /**
   * 本应用自身所在的仓库根目录
   */
  private function appRepoRoot(): string
  {
    // 当前目录上退三级：controller → app → nas-php → 项目根
    return dirname(__DIR__, 3);
  }

  /**
   * 执行 git 命令，返回 [返回码, stdout, stderr]
   *
   * 必须用 proc_open 的数组形式：字符串命令会交给 cmd.exe(Windows)/sh 解析，
   * 导致 2>/dev/null 解析失败、escapeshellarg 吃掉 % 号，跨平台不可用。
   */
  private function git(string $repoPath, array $args, ?int $maxBytes = null): array
  {
    $cmd = array_merge(['git', '-C', $repoPath], $args);

    $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($p)) {
      return [null, '', 'proc_open 失败'];
    }

    // 从管道逐字节读取，避免被 PHP 剥掉行尾 0xa0 字节（中文"造"=e9 80 a0）破坏 UTF-8。
    // 传了 $maxBytes 就只读这么多：读满立刻关管道，git 下次写入收到 EPIPE 自行退出，不会死锁。
    $out = $maxBytes === null
      ? stream_get_contents($pipes[1])
      : stream_get_contents($pipes[1], $maxBytes);
    $truncated = $maxBytes !== null && strlen($out) >= $maxBytes;

    // 截断点可能落在多字节字符中间，回退到完整字符边界，否则 json_encode 会返回 false
    while ($truncated && $out !== '' && !mb_check_encoding($out, 'UTF-8')) {
      $out = substr($out, 0, -1);
    }

    fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $code = proc_close($p);

    // 读满限额时 git 是被我们关管道逼停的（SIGPIPE，退出码 141），不是真失败
    if ($truncated) {
      $code = 0;
    }

    return [$code, $out, $err];
  }

  /**
   * 判断是否为绝对路径
   */
  private function isAbsolute(string $path): bool
  {
    // Windows 盘符(C:\ 或 C:/)、UNC(\\server\share)，以及 POSIX 的 / 开头
    return (bool)preg_match('#^(?:[A-Za-z]:[\\\\/]|\\\\|/)#', $path);
  }

  /**
   * 读取 data/repos.json 的仓库列表
   *
   * 每项两个字段：
   *   name  必填，显示用的仓库名
   *   path  选填，仓库路径。省略 = 本应用自身所在仓库；
   *         绝对路径直接用；相对路径相对项目根解析（如 "../other-repo"）
   *
   * 文件缺失或解析失败时回退到「只有本仓库」，保证页面不会白屏。
   *
   * @return array<int, array{name: string, path: string}>
   */
  private function repos(): array
  {
    $root = $this->appRepoRoot();
    $fallback = [['name' => basename($root), 'path' => $root]];

    $file = $this->dataFile('repos');
    if (!is_file($file)) {
      trace('Workspace: 缺少 data/repos.json，已回退到本仓库', 'warning');
      return $fallback;
    }

    $list = json_decode(file_get_contents($file), true);
    if (!is_array($list)) {
      trace('Workspace: data/repos.json 不是合法 JSON，已回退到本仓库', 'error');
      return $fallback;
    }

    $repos = [];
    foreach ($list as $item) {
      $name = trim((string)($item['name'] ?? ''));
      if ($name === '') continue;

      $path = trim((string)($item['path'] ?? ''));
      if ($path === '') {
        $path = $root;
      } elseif (!$this->isAbsolute($path)) {
        $path = $root . '/' . $path;
      }

      $repos[] = ['name' => $name, 'path' => $path];
    }

    return $repos ?: $fallback;
  }

  /**
   * 逐个仓库读取某天的提交并合并，返回 [提交列表, 失败的仓库名]
   *
   * @return array{0: array<int, array>, 1: array<int, string>}
   */
  private function commitsOfDay(array $repos, string $date, string $nextDay): array
  {
    $commits = [];
    $failed = [];

    foreach ($repos as $repo) {
      // --numstat 让每个提交后面跟若干行 "<增>\t<删>\t<文件>"，
      // 增删行数只在这一天里算，进页面时不统计。
      [$rc, $raw, $err] = $this->git($repo['path'], [
        'log',
        '--since=' . $date . ' 00:00',
        '--until=' . $nextDay . ' 00:00',
        '--date=format:%Y-%m-%dT%H:%M',
        '--format=%h%x1f%an%x1f%ad%x1f%s',
        '--numstat',
      ]);

      if ($rc !== 0) {
        // 单个仓库失败不影响其它仓库，但要留下日志
        $failed[] = $repo['name'];
        trace("Workspace: 仓库 {$repo['name']} 读取失败 - " . trim($err), 'error');
        continue;
      }

      $idx = null;  // 当前提交在 $commits 里的下标，串日提交置 null 就不记行数
      foreach (explode("\n", $raw) as $line) {
        if ($line === '') continue;

        // 提交信息行含 \x1f，numstat 行不含
        if (strpos($line, "\x1f") !== false) {
          $idx = null;
          $parts = explode("\x1f", $line);
          if (count($parts) !== 4) continue;
          [$hash, $author, $when, $subject] = $parts;
          // 过滤 author date 与 committer date 不一致导致的串日提交
          if (strncmp($when, $date, 10) !== 0) continue;
          $commits[] = [
            'repo'      => $repo['name'],
            'hash'      => $hash,
            'author'    => $author,
            'date'      => $when,
            'subject'   => $subject,
            'additions' => 0,
            'deletions' => 0,
          ];
          $idx = count($commits) - 1;
          continue;
        }

        if ($idx === null) continue;
        $cols = explode("\t", $line);
        if (count($cols) < 3) continue;
        // 二进制文件的两个数字是 "-"，不计
        if ($cols[0] !== '-') $commits[$idx]['additions'] += (int)$cols[0];
        if ($cols[1] !== '-') $commits[$idx]['deletions'] += (int)$cols[1];
      }
    }

    // 多仓库合并后按时间倒序，前端顺序才稳定
    usort($commits, fn($a, $b) => strcmp($b['date'], $a['date']));

    return [$commits, $failed];
  }

  /**
   * 把 git show 的补丁按文件切开，只保留 @@ 开始的正文
   *
   * @return array<int, array{path: string, additions: int, deletions: int, binary: bool, patch: string}>
   */
  private function splitPatch(string $patch): array
  {
    $files = [];

    // 按 "diff --git " 分段，第一段是空串
    foreach (preg_split('/^diff --git /m', $patch) as $chunk) {
      if (trim($chunk) === '') continue;

      // 首行是 "a/<path> b/<path>"
      $eol = strpos($chunk, "\n");
      $header = $eol === false ? $chunk : substr($chunk, 0, $eol);
      $body = $eol === false ? '' : substr($chunk, $eol + 1);

      $path = $header;
      if (preg_match('/ b\/(.+)$/', $header, $m)) {
        $path = $m[1];
      }
      $path = trim($path, '"');

      // @@ 之前的 index/---/+++ 是头部，不展示也不计数
      $lines = explode("\n", $body);
      $start = null;
      $binary = false;
      foreach ($lines as $i => $line) {
        if (str_starts_with($line, '@@')) { $start = $i; break; }
        if (str_starts_with($line, 'Binary files ') || str_starts_with($line, 'GIT binary patch')) {
          $binary = true;
          break;
        }
      }

      if ($binary) {
        $files[] = ['path' => $path, 'additions' => 0, 'deletions' => 0, 'binary' => true, 'patch' => ''];
        continue;
      }
      // 只有模式变更等没有正文的改动
      if ($start === null) continue;

      $diffLines = array_slice($lines, $start);
      while ($diffLines && end($diffLines) === '') array_pop($diffLines);

      $additions = 0;
      $deletions = 0;
      foreach ($diffLines as $line) {
        if ($line === '') continue;
        if ($line[0] === '+') $additions++;
        elseif ($line[0] === '-') $deletions++;
      }

      $files[] = [
        'path'      => $path,
        'additions' => $additions,
        'deletions' => $deletions,
        'binary'    => false,
        'patch'     => implode("\n", $diffLines),
      ];
    }

    return $files;
  }

  /**
   * data/ 下那几个 json 的路径
   *
   * 放在 nas-php/data 而不是 public/ 或 config/ 里：repos.json 是仓库清单、
   * git-updates.json 和 repos-info.json 是统计出来的缓存，都是本机自己的东西，
   * 没必要躺在 webroot 下被直接下走。
   */
  private function dataFile(string $name): string
  {
    return dirname(__DIR__, 2) . '/data/' . $name . '.json';
  }

  /**
   * 读 data/ 下的缓存文件。
   * 文件不在 / 内容坏了 / 解出来不是数组，一律当空数据返回，不抛异常：
   * 这是随时能重新统计出来的缓存，坏一次不该让接口 500、页面打不开。
   */
  private function readData(string $name): array
  {
    $file = $this->dataFile($name);
    if (!is_file($file)) return [];

    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) {
      trace("Workspace: data/{$name}.json 不是合法 JSON", 'error');
      return [];
    }

    return $data;
  }

  /**
   * GET /workspace/updates
   * 各仓库合并后的每日提交数，形如 [{date, count}]，热力图主图用它。
   *
   * 数据由 /workspace/refresh 统计后写在 data/git-updates.json。
   * 页面照旧先调 refresh 再调这里，所以 refresh 失败时读到的就是上一次的结果。
   */
  public function updates()
  {
    return die_json(data: $this->readData('git-updates'));
  }

  /**
   * GET /workspace/repoList
   * 各仓库的提交数与最近一次提交日期，形如 [{name, count, last, ok}]。
   * 同样读 /workspace/refresh 写出的 data/repos-info.json。
   */
  public function repoList()
  {
    return die_json(data: $this->readData('repos-info'));
  }

  /**
   * GET /workspace/refresh
   * 重新统计各仓库的提交，写出 data/git-updates.json 和 data/repos-info.json，
   * 供 updates()/repoList() 两个接口读给页面。
   *
   * 这段原是 index() 在渲染视图前顺手做的，页面转静态后单独拆出来。
   * 和以前一样不要求登录：只读 git 日志和仓库名，写出的 json 里不含服务器路径。
   */
  public function refresh()
  {
    $outputFile = $this->dataFile('git-updates');
    $reposFile  = $this->dataFile('repos-info');

    // 确保 data 目录存在
    $dataDir = dirname($outputFile);
    if (!is_dir($dataDir)) {
      mkdir($dataDir, 0755, true);
    }

    // 逐个仓库取提交日期，合并统计成一张贡献图
    $repos = $this->repos();
    $counts = [];
    $repoStats = [];
    $ok = 0;

    foreach ($repos as $repo) {
      [$rc, $raw, $err] = $this->git($repo['path'], ['log', '--format=%ad', '--date=short']);

      if ($rc !== 0) {
        // 单个仓库失败不影响其它仓库，但要留下日志和页面标记
        $repoStats[] = ['name' => $repo['name'], 'count' => 0, 'last' => '', 'ok' => false];
        trace("Workspace: 仓库 {$repo['name']} 读取失败 - " . trim($err), 'error');
        continue;
      }

      $ok++;
      $dates = array_filter(explode("\n", trim($raw)));
      $repoStats[] = [
        'name'  => $repo['name'],
        'count' => count($dates),
        // YYYY-MM-DD 字典序即时间序，直接 max 就是最近一次提交
        'last'  => $dates ? max($dates) : '',
        'ok'    => true,
      ];

      foreach ($dates as $date) {
        $counts[$date] = ($counts[$date] ?? 0) + 1;
      }
    }

    // 仓库列表始终写出（只含名字和数量，不含服务器路径），失败状态才能显示到页面上
    file_put_contents(
      $reposFile,
      json_encode($repoStats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );

    // 一个仓库都没读成功时保留上一次的结果，避免把图清空
    if ($ok === 0) {
      trace('Workspace: 所有仓库都读取失败，保留上一次的统计结果', 'error');
      return die_json(200);
    }

    ksort($counts);

    $result = [];
    foreach ($counts as $date => $count) {
      $result[] = ['date' => $date, 'count' => $count];
    }

    file_put_contents(
      $outputFile,
      json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );

    return die_json(200);
  }

  /**
   * GET /workspace/repo?name=thin-glass
   * 单个仓库的概况：当前分支、提交总数、最近一次提交、远程地址。
   *
   * 和 commit() 一样按名字在配置里查，绝不拿用户输入直接当路径用。
   * 和 day()/commit() 一样不要求登录，所以远程地址是对外可读的。
   */
  public function repo()
  {
    $repoName = trim((string)input('param.name', ''));

    $target = null;
    foreach ($this->repos() as $repo) {
      if ($repo['name'] === $repoName) {
        $target = $repo;
        break;
      }
    }
    if ($target === null) {
      return die_json(404, '仓库不存在');
    }

    // 远程地址。每行是 "<名字>\t<地址> (fetch|push)"，同一个名字的两行合并成一条
    [$rc, $raw, $err] = $this->git($target['path'], ['remote', '-v']);
    if ($rc !== 0) {
      trace("Workspace: 仓库 {$target['name']} 信息读取失败 - " . trim($err), 'error');
      return die_json(data: ['name' => $target['name'], 'ok' => false]);
    }

    $byName = [];
    foreach (explode("\n", trim($raw)) as $line) {
      if (preg_match('/^(\S+)\s+(\S+)\s+\((fetch|push)\)$/', trim($line), $m)) {
        $byName[$m[1]][$m[3]] = $m[2];
      }
    }
    $remotes = [];
    foreach ($byName as $name => $urls) {
      $remotes[] = [
        'name'  => $name,
        'fetch' => $urls['fetch'] ?? '',
        'push'  => $urls['push'] ?? '',
      ];
    }

    // 游离 HEAD 时 rev-parse 返回字面量 "HEAD"；空仓库三项都会失败，留空即可
    [$rcB, $branch] = $this->git($target['path'], ['rev-parse', '--abbrev-ref', 'HEAD']);
    [$rcC, $count]  = $this->git($target['path'], ['rev-list', '--count', 'HEAD']);
    [$rcL, $last]   = $this->git($target['path'], ['log', '-1', '--format=%ad', '--date=short']);

    return die_json(data: [
      'name'    => $target['name'],
      'ok'      => true,
      'branch'  => $rcB === 0 ? trim($branch) : '',
      'count'   => $rcC === 0 ? (int)trim($count) : 0,
      'last'    => $rcL === 0 ? trim($last) : '',
      'remotes' => $remotes,
    ]);
  }

  /**
   * GET /workspace/day?date=2026-08-05
   * 某一天的提交明细
   */
  public function day()
  {
    $date = input('param.date', '');
    // 校验日期格式与合法性
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
      || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
      return die_json(400, 'date 参数格式错误');
    }

    $nextDay = date('Y-m-d', strtotime($date . ' +1 day'));

    $repos = $this->repos();
    [$commits, $failed] = $this->commitsOfDay($repos, $date, $nextDay);

    // 只有全部仓库都失败才算真失败；部分失败仍返回已取到的数据
    if ($failed && count($failed) === count($repos)) {
      return die_json(500, 'git 执行失败');
    }

    return die_json(data: $commits);
  }

  /**
   * GET /workspace/commit?repo=thin-glass&hash=a554e22
   * 某次提交的改动内容
   */
  public function commit()
  {
    $repoName = trim((string)input('param.repo', ''));
    $hash = trim((string)input('param.hash', ''));

    // 限定十六进制：既是格式校验，也避免 hash 被 git 当成 --help 这类选项解析
    if (!preg_match('/^[0-9a-fA-F]{4,40}$/', $hash)) {
      return die_json(400, 'hash 参数格式错误');
    }

    // 仓库按名字在配置里查，绝不拿用户输入直接当路径用
    $target = null;
    foreach ($this->repos() as $repo) {
      if ($repo['name'] === $repoName) {
        $target = $repo;
        break;
      }
    }
    if ($target === null) {
      return die_json(404, '仓库不存在');
    }

    // 元信息
    [$rc, $meta, $err] = $this->git($target['path'], [
      'show', '-s',
      '--format=%H%x1f%an%x1f%ae%x1f%ad%x1f%s',
      '--date=format:%Y-%m-%d %H:%M',
      $hash,
    ]);
    if ($rc !== 0) {
      return die_json(404, '提交不存在或读取失败');
    }

    // 限制切 5 段：主题里万一出现分隔符也不会让字段错位
    $parts = explode("\x1f", trim($meta), 5);
    if (count($parts) < 5) {
      return die_json(500, '提交信息解析失败');
    }
    [$full, $author, $email, $when, $subject] = $parts;

    // 改动内容。限制读取大小，超大提交不至于把内存吃爆
    $limit = 512 * 1024;
    [$rc2, $patch, $err2] = $this->git(
      $target['path'],
      ['show', '--patch', '--format=', $hash],
      $limit
    );
    if ($rc2 !== 0) {
      return die_json(500, '读取提交内容失败');
    }

    return die_json(data: [
      'repo'      => $target['name'],
      'hash'      => $full,
      'short'     => substr($full, 0, 7),
      'author'    => $author,
      'email'     => $email,
      'date'      => $when,
      'subject'   => $subject,
      'truncated' => strlen($patch) >= $limit,
      'files'     => $this->splitPatch($patch),
    ]);
  }
}
