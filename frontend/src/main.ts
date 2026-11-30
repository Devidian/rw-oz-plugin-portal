import { createApp } from 'vue'
import PrimeVue from 'primevue/config'
import Aura from '@primeuix/themes/aura'
import App from './app.vue'
import router from './router'
import './style.css'

createApp(App)
  .use(PrimeVue, { theme: { preset: Aura } })
  .use(router)
  .mount('#app')
