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
}
