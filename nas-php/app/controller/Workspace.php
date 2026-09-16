<?php

namespace app\controller;

use app\BaseController;

class Workspace extends BaseController
{
  /**
   * 执行 git 命令，返回 [返回码, stdout, stderr]
   *
   * 必须用 proc_open 的数组形式：字符串命令会交给 cmd.exe(Windows)/sh 解析，
   * 导致 2>/dev/null 解析失败、escapeshellarg 吃掉 % 号，跨平台不可用。
   */
  private function git(array $args): array
  {
    // 仓库根 = 当前目录上退三级：controller → app → nas-php → 项目根
    $cmd = array_merge(['git', '-C', dirname(__DIR__, 3)], $args);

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

  public function index()
  {
    $outputFile = dirname(__DIR__, 2) . '/public/json/git-updates.json';

    // 确保 json 目录存在
    $jsonDir = dirname($outputFile);
    if (!is_dir($jsonDir)) {
      mkdir($jsonDir, 0755, true);
    }

    // 重新生成 git-updates.json
    [$rc, $raw, $err] = $this->git(['log', '--format=%ad', '--date=short']);

    if ($rc !== 0) {
      // 失败时保留上一次的结果，但不再静默
      trace('Workspace: git log 失败 - ' . trim($err), 'error');
      return view();
    }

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

    // 取 [当天 00:00, 次日 00:00) 的提交，格式: hash|作者|日期时间|主题
    [$rc, $raw, $err] = $this->git([
      'log',
      '--since=' . $date . ' 00:00',
      '--until=' . $nextDay . ' 00:00',
      '--date=format:%Y-%m-%dT%H:%M',
      '--format=%h%x1f%an%x1f%ad%x1f%s',
    ]);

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
