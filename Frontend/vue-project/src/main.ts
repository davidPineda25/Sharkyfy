import '@fontsource-variable/anybody/standard.css'
import '@fontsource-variable/instrument-sans/wght.css'
import './styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import { router } from './router'

const app = createApp(App).use(createPinia()).use(router)

// Waits for the first page, so the store layout never flashes before the panel.
void router.isReady().finally(() => app.mount('#app'))
