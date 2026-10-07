import { createApp } from 'vue'
import App from './App.vue'
import installElementPlus from './plugins/element'
import router from './router'

//全站主题
import './assets/styles/theme.css'

const app = createApp(App).use(router)
installElementPlus(app)

//读取公共方法
import Common from './common.js'
for (let key in Common) app.config.globalProperties[key] = Common[key]

//读取配置文件
import Config from './config.js'
app.config.globalProperties._config = Config


app.mount('#app')

