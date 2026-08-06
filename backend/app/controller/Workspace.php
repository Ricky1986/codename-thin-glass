<?php

namespace app\controller;

use app\BaseController;

class Workspace extends BaseController
{
  public function index()
  {
    // git 仓库根目录 = backend/../ = 项目根
    $repoRoot = dirname(__DIR__, 3);
    $outputFile = dirname(__DIR__, 2) . '/public/json/git-updates.json';

    // 确保 json 目录存在
    $jsonDir = dirname($outputFile);
    if (!is_dir($jsonDir)) {
      mkdir($jsonDir, 0755, true);
    }

    // 重新生成 git-updates.json
    $cmd = 'cd ' . escapeshellarg($repoRoot) . ' && git log --format="%ad" --date=short 2>/dev/null';
    $raw = shell_exec($cmd);

    if ($raw !== null) {
      $dates = array_filter(explode("\n", trim($raw)));
      $counts = array_count_values($dates);
      ksort($counts);

      $result = [];
      foreach ($counts as $date => $count) {
        $result[] = ['date' => $date, 'count' => $count];
      }

      file_put_contents(
        $outputFile,
        json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
      );
    }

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

    $repoRoot = dirname(__DIR__, 3);
    $nextDay = date('Y-m-d', strtotime($date . ' +1 day'));

    // 取 [当天 00:00, 次日 00:00) 的提交，格式: hash|作者|日期时间|主题
    $cmd = 'cd ' . escapeshellarg($repoRoot) . ' && git log'
      . ' --since=' . escapeshellarg($date . ' 00:00')
      . ' --until=' . escapeshellarg($nextDay . ' 00:00')
      . ' --date=format:%Y-%m-%dT%H:%M'
      . ' --format=' . escapeshellarg('%h%x1f%an%x1f%ad%x1f%s')
      . ' 2>/dev/null';
    // 注意: exec() 会剥掉行尾 0xa0 字节（如中文"造"=e9 80 a0），破坏 UTF-8，
    // 必须用 popen 逐字节读取再自行切行
    $p = popen($cmd, 'r');
    if ($p === false) {
      return die_json(500, 'git 执行失败');
    }
    $raw = stream_get_contents($p);
    $rc = pclose($p);

    if ($rc !== 0) {
      return die_json(500, 'git 执行失败');
    }

    $commits = [];
    foreach (explode("\n", $raw) as $line) {
      $parts = explode("\x1f", $line);
      if (count($parts) !== 4) continue;
      [$hash, $author, $when, $subject] = $parts;
      // 过滤 author date 与 committer date 不一致导致的串日提交
      if (strncmp($when, $date, 10) !== 0) continue;
      $commits[] = [
        'hash'    => $hash,
        'author'  => $author,
        'date'    => $when,
        'subject' => $subject,
      ];
    }

    return die_json(data: $commits);
  }
}
