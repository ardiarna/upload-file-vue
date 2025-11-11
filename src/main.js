import './assets/main.css'

import { createApp } from 'vue'
import router from './router.js'

import App from './App.vue'
import 'bootstrap-icons/font/bootstrap-icons.css'

const app = createApp(App)

app.use(router)

app.mount('#app')
