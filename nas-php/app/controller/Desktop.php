<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class Desktop extends BaseController
{
  private $userId = 1;

  /**
   * GET /desktop/loadGrid
   * 读取图标网格排列顺序
   */
  public function loadGrid()
  {
    $row = Db::name('vb_user_info')
      ->where('user_id', $this->userId)
      ->find();

    $grid = [];
    if ($row && !empty($row['desktop_grid_remote'])) {
      $grid = json_decode($row['desktop_grid_remote'], true);
      if (!is_array($grid)) $grid = [];
    }

    return die_json(data: $grid);
  }

  /**
   * POST /desktop/saveGrid
   * 保存图标网格排列顺序
   * Body: { grid: [...] }
   */
  public function saveGrid()
  {
    $grid = input('param.grid');
    if ($grid === null) {
      return die_json(code: 400, msg: 'grid 参数不能为空');
    }

    $gridJson = json_encode($grid);

    $exists = Db::name('vb_user_info')
      ->where('user_id', $this->userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_info')
        ->where('user_id', $this->userId)
        ->update(['desktop_grid_remote' => $gridJson]);
    } else {
      Db::name('vb_user_info')
        ->insert([
          'user_id' => $this->userId,
          'desktop_grid_remote' => $gridJson,
        ]);
    }

    return die_json(msg: '网格已保存');
  }

  /**
   * GET /desktop/loadSites
   * 读取站点列表
   */
  public function loadSites()
  {
    $row = Db::name('vb_user_info')
      ->where('user_id', $this->userId)
      ->find();

    $sites = [];
    if ($row && !empty($row['siteStore_sites_remote'])) {
      $sites = json_decode($row['siteStore_sites_remote'], true);
      if (!is_array($sites)) $sites = [];
    }

    return die_json(data: $sites);
  }

  /**
   * POST /desktop/saveSites
   * 保存站点列表
   * Body: { sites: [...] }
   */
  public function saveSites()
  {
    $sites = input('param.sites');
    if ($sites === null) {
      return die_json(code: 400, msg: 'sites 参数不能为空');
    }

    $sitesJson = json_encode($sites);

    $exists = Db::name('vb_user_info')
      ->where('user_id', $this->userId)
      ->find();

    if ($exists) {
      Db::name('vb_user_info')
        ->where('user_id', $this->userId)
        ->update(['siteStore_sites_remote' => $sitesJson]);
    } else {
      Db::name('vb_user_info')
        ->insert([
          'user_id' => $this->userId,
          'siteStore_sites_remote' => $sitesJson,
        ]);
    }

    return die_json(msg: '站点已保存');
  }
}
