import { cpSync, createReadStream, readdirSync, statSync } from 'node:fs'
import { extname, resolve, sep } from 'node:path'
import { fileURLToPath, URL } from 'node:url'

import { defineConfig, loadEnv, type Connect, type Plugin, type ProxyOptions } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

const MEDIA = fileURLToPath(new URL('../../Backend/laravel/storage/app/public', import.meta.url))
const TYPES: Record<string, string> = { '.webp': 'image/webp', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.png': 'image/png' }

/** PHP answers one request at a time, so the photos are read from the disk and leave it free for the API. */
const sendPhoto: Connect.NextHandleFunction = (request, response, next) => {
  try {
    const file = resolve(MEDIA, `.${decodeURIComponent(request.url!.split('?')[0]!)}`)
    const type = TYPES[extname(file).toLowerCase()]
    if (!type || !file.startsWith(MEDIA + sep)) return next()
    response.setHeader('Content-Length', statSync(file).size)
    response.setHeader('Content-Type', type)
    response.setHeader('Cache-Control', 'max-age=86400')
    createReadStream(file).on('error', () => response.destroy()).pipe(response)
  } catch {
    // Not in this folder: the API answers, with the photo or with a 404.
    next()
  }
}
/** A public host serves the demo photos as files of the store, so they are copied next to it under the same addresses. */
const publishPhotos = () => {
  if (!process.env.VERCEL) return
  const demo = fileURLToPath(new URL('../../Backend/laravel/database/seeders/demo', import.meta.url))
  cpSync(`${demo}/photos`, 'dist/storage/products/demo', { recursive: true })
  for (const file of readdirSync(`${demo}/categories`)) cpSync(`${demo}/categories/${file}`, `dist/storage/categories/demo-${file}`)
}
const photos: Plugin = {
  name: 'sharkyfy-photos',
  configureServer: (server) => void server.middlewares.use('/storage', sendPhoto),
  configurePreviewServer: (server) => void server.middlewares.use('/storage', sendPhoto),
  closeBundle: publishPhotos,
}

const headers = {
  'X-Content-Type-Options': 'nosniff',
  'X-Frame-Options': 'DENY',
  'Referrer-Policy': 'strict-origin-when-cross-origin',
}
/** Only the code of the store runs. The development server needs inline scripts, so this one is for the built store. */
const policy = "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"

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
    plugins: [vue(), tailwindcss(), photos, env.VUE_DEVTOOLS === '1' && vueDevTools()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    // Found before the first visit, so opening the login never reloads the page to prepare them.
    optimizeDeps: { include: ['gsap', 'three'] },
    server: {
      port: 5173, strictPort: true, proxy, headers,
      // Ready before the browser asks for them.
      warmup: { clientFiles: ['./src/main.ts', './src/views/HomeView.vue', './src/components/{home,layout,product,ui}/*.vue'] },
    },
    preview: { port: 5173, proxy, headers: { ...headers, 'Content-Security-Policy': policy } },
  }
})
