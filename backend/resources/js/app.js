import './bootstrap';
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { auth } from './stores/auth'

const app = createApp(App)
app.use(router)

auth.hydrate().finally(() => app.mount('#app'))
