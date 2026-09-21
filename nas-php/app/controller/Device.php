<?php

namespace app\controller;

use app\BaseController;

class Device extends BaseController
{
  public function index()
  {
    $siteUrl = "http://192.168.31.157:8000";
    return view('', ['siteUrl' => $siteUrl]);
  }

  function test()
  {

    return view();
  }
}
