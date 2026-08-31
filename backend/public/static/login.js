const app = new Vue({
    data: {
        username: '',
        password: ''
    },
    methods: {
        login: function () {
            if (!this.username) layer.msg('请输入用户名')
            else if (this.password.length < 6) layer.msg('密码是6位以上的')
            else {
                let formData = {
                    username: this.username,
                    password: this.password
                }

                axios.post('/admin/login/login', formData)
                    .then(function (res) {
                        //显示消息
                        layer.msg(res.data.msg)
                        console.log(res)

                        //登录成功则跳转
                        if (res.data.code == 200) window.location.href = "/admin"
                    })
                    .catch(function (error) {
                        console.log(error)
                    })
            }
        }
    }
}).$mount('#app')