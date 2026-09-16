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
  private function git(string $repoPath, array $args): array
  {
    $cmd = array_merge(['git', '-C', $repoPath], $args);

    $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($p)) {
      return [null, '', 'proc_open 失败'];
    }

    // 从管道逐字节读取，避免被 PHP 剥掉行尾 0xa0 字节（中文"造"=e9 80 a0）破坏 UTF-8
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    return [proc_close($p), $out, $err];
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
   * 读取 config/repos.json 的仓库列表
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

    $file = dirname(__DIR__, 2) . '/config/repos.json';
    if (!is_file($file)) {
      trace('Workspace: 缺少 config/repos.json，已回退到本仓库', 'warning');
      return $fallback;
    }

    $list = json_decode(file_get_contents($file), true);
    if (!is_array($list)) {
      trace('Workspace: config/repos.json 不是合法 JSON，已回退到本仓库', 'error');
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
      [$rc, $raw, $err] = $this->git($repo['path'], [
        'log',
        '--since=' . $date . ' 00:00',
        '--until=' . $nextDay . ' 00:00',
        '--date=format:%Y-%m-%dT%H:%M',
        '--format=%h%x1f%an%x1f%ad%x1f%s',
      ]);

      if ($rc !== 0) {
        // 单个仓库失败不影响其它仓库，但要留下日志
        $failed[] = $repo['name'];
        trace("Workspace: 仓库 {$repo['name']} 读取失败 - " . trim($err), 'error');
        continue;
      }

      foreach (explode("\n", $raw) as $line) {
        $parts = explode("\x1f", $line);
        if (count($parts) !== 4) continue;
        [$hash, $author, $when, $subject] = $parts;
        // 过滤 author date 与 committer date 不一致导致的串日提交
        if (strncmp($when, $date, 10) !== 0) continue;
        $commits[] = [
          'repo'    => $repo['name'],
          'hash'    => $hash,
          'author'  => $author,
          'date'    => $when,
          'subject' => $subject,
        ];
      }
    }

    // 多仓库合并后按时间倒序，前端顺序才稳定
    usort($commits, fn($a, $b) => strcmp($b['date'], $a['date']));

    return [$commits, $failed];
  }

  public function index()
  {
    $outputFile = dirname(__DIR__, 2) . '/public/json/git-updates.json';
    $reposFile = dirname(__DIR__, 2) . '/public/json/repos.json';

    // 确保 json 目录存在
    $jsonDir = dirname($outputFile);
    if (!is_dir($jsonDir)) {
      mkdir($jsonDir, 0755, true);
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
      return view();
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

    return view();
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
}
