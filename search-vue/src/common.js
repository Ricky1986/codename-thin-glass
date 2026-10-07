//用于保存全局方法
import $ from 'jquery'

//轻提示的dom与定时器（全局只留一个，重复调用时复用同一个节点）
let toast_el = null
let toast_timer = null

export default {

  /**
   * 设置页面标题
   *
   * @param {*} title
   */
  set_title(title) {
    $('title').text(title)
  },


  /**
   * 轻提示（替代原先 layui 的 layer.msg）
   *
   * 样式见 assets/styles/theme.css 的 .toast
   *
   * @param {*} msg
   */
  toast(msg) {
    if (!toast_el) {
      toast_el = document.createElement('div')
      toast_el.className = 'toast'
      document.body.appendChild(toast_el)
    }

    toast_el.textContent = msg

    //强制重排，让连续弹出的提示也能重放一次动画
    void toast_el.offsetWidth

    toast_el.classList.add('show')

    clearTimeout(toast_timer)
    toast_timer = setTimeout(() => toast_el.classList.remove('show'), 1800)
  },



  /**
   * api请求方法
   * 
   * @param {*} obj 
   * 
   *   请求示例1（默认方法为get）：
   *     this.api({
   *       uri: 'user/19820',
   *       success(res){
   *         console.log(res)
   *       }
   *     })
   * 
   *   请求示例2(post)：
   *     this.api({
   *       uri:'user/19820',
   *       method:'post',
   *       data:{
   *         nickname: 'ricky2020'
   *       },
   *       success(res){
   *         console.log(res)
   *       }
   *     })
   * 
   *   请求示例3(put)
   *     this.api({
   *       uri:'user',
   *       method:'put',
   *       data:{
   *         username:'小明',
   *         password:'abcd1234'
   *       },
   *       success(res){
   *         console.log(res)
   *       }
   *    })
   * 
   *   请求示例4(delete):
   *     this.api({
   *       uri:'user/19820',
   *       method:'delete',
   *       success(res){
   *         console.log(res)
   *       }
   *     })
   */
  api(obj) {
    let
      //取得api最终访问地址
      uri = this.config('api_base') + '/' + obj.uri,
      //取得data
      data = obj.data ?? {},
      //取得method
      method = obj.method ?? 'get'

    //显示cover
    if (obj.mute ?? true)
      this.$root.is_loading = true

    //映射对象
    var that = this

    //组装query
    let query = {
      url: uri,
      type: method,
      data,
      success(res) {
        obj.success && obj.success(res)

        //取消cover显示
        that.$root.is_loading = false
      },
      error(xhr, status, error) {
        console.log('错误')
        console.log(xhr)
        console.log(status)
        console.log(error)

        obj.error && obj.error(xhr, status, error)

        //取消cover显示
        that.$root.is_loading = false
      },
      //加入access_token（未登录时不发，免得无谓的自定义头触发CORS预检）
      beforeSend(xhr) {
        if (localStorage.access_token)
          xhr.setRequestHeader('access-token', localStorage.access_token)
      },
      cache: false,
    }

    //实际请求
    $.ajax(query)
  },


  /**
   * 取出配置
   *   示例1：this.config('site_name')  // 灵通资源网
   *   示例2：this.config('api.base_uri')  // /api
   */
  config(path) {
    //分解path
    let arr = path.split('.')

    //指向配置文件
    var pointer = this._config

    //深入配置文件
    for (let key of arr)
      pointer = pointer[key]

    return pointer
  },


  /**
   * 应用时间格式
   * @param {*} format 
   * @param {*} unixtime 
   * @returns 
   */
  date(format, unixtime) {
    let t = new Date(unixtime * 1000)
    let Y = t.getFullYear()
    let m =
      t.getMonth() + 1 < 10 ? '0' + (t.getMonth() + 1) : t.getMonth() + 1
    let d = t.getDate() < 10 ? '0' + t.getDate() : t.getDate()
    let H = t.getHours() < 10 ? '0' + t.getHours() : t.getHours()
    let i = t.getMinutes() < 10 ? '0' + t.getMinutes() : t.getMinutes()
    let s = t.getSeconds() < 10 ? '0' + t.getSeconds() : t.getSeconds()

    return format
      .replace(/Y/g, Y)
      .replace(/m/g, m)
      .replace(/d/g, d)
      .replace(/H/g, H)
      .replace(/i/g, i)
      .replace(/s/g, s)
  },


  /**
   * 取得前端用户
   */
  get_user() {
    if (process.env.NODE_ENV === 'development' && this.config('use_dev_user'))
      return this.config('dev_user')

    return {
      id: localStorage.user_id ?? '',
      token: localStorage.token ?? '',
    }
  },


  /**
   * 跳转至登录页
   */
  go_to_login_page() {
    return window.location.href = '/dk/#/login'
  }



}
