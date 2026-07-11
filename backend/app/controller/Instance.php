<?php

namespace app\controller;

use app\BaseController;

class Instance extends BaseController
{
  function add()
  {
    die_json(data: [
      'claycms' => true,
      'name'    => '可类云',
      'logo'    => 'https://www.class4ever.com/fff2.png',
    ]);
  }
}
