// 后端(nas-php)地址 —— 全站就这一处,换机器/换端口只改这一行。
//
// 这是模板,本身不会被任何页面加载。部署时拷一份改名再用:
//   cp env.example.js env.js
// env.js 已经进 .gitignore,是每台机器自己的东西,不进库。
//
// 页面这样引:
//   <script src="/env.js"></script>
// 然后拿全局的 API_BASE 拼接口地址:
//   fetch(API_BASE + '/users/members')
//
// 不能省成相对地址:fetch('/users/members') 里的 '/' 指的是**本页所在的源**,
// 也就是 nas-web 这个静态站自己,它会去站里找一个叫 users 的文件,404。
// 接口全在后端,必须写全域名(跨域由 nas-php 的 Cors 中间件放行)。
window.API_BASE = 'http://localhost:8000';
