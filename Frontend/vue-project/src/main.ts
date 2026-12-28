import '@fontsource-variable/unbounded/index.css'
import '@fontsource-variable/instrument-sans/wght.css'
import './styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import { router } from './router'
import { vReveal } from './directives/reveal'

const app = createApp(App).use(createPinia()).use(router).directive('reveal', vReveal)

// Waits for the first page, so the store layout never flashes before the panel.
void router.isReady().finally(() => app.mount('#app'))
