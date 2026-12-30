import { fileURLToPath, URL } from 'node:url'

import { defineConfig, loadEnv, type ProxyOptions } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.API_PROXY_TARGET || 'http://127.0.0.1:8000'
  const forward: ProxyOptions = {
    target,
    configure: (proxy) => {
      // Tells the store that the API is down, instead of the empty error Vite sends.
      proxy.on('error', (_error, _request, response) => {
        if (!('writeHead' in response) || response.headersSent) return
        response.writeHead(503, { 'Content-Type': 'application/json' }).end('{"message":"The API is not running."}')
      })
    },
  }
  const proxy = { '/api': forward, '/storage': forward }

  return {
    // Vue DevTools puts a button over the store, so it is off unless VUE_DEVTOOLS=1 is set in .env.
    plugins: [vue(), tailwindcss(), env.VUE_DEVTOOLS === '1' && vueDevTools()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    // Found before the first visit, so opening the login never reloads the page to prepare them.
    optimizeDeps: { include: ['gsap', 'three'] },
    server: { port: 5173, strictPort: true, proxy },
    preview: { port: 5173, proxy },
  }
})
