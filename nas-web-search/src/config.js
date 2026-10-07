//用于保存全局变量
export default {
  //网站名称
  site_name: '灵通资源网',

  //api配置
  api_base: (function () {
    let table = {
      //开发和生成都直接访问远程后端
      development: 'https://api.class4ever.com/v3',
      production: 'https://api.class4ever.com/v3',
    }

    return table[process.env.NODE_ENV]
  })(),


  use_dev_user: true
}
