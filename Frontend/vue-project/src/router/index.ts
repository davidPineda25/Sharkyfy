import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    /** Only for signed-in people. */
    auth?: boolean
    /** Shown inside the admin panel layout. */
    panel?: boolean
    /** Permission needed to enter. */
    can?: string
    /** Rebuilds the page when only the URL parameters change. */
    keyByPath?: boolean
    /** Routes with the same value share one page, which stays on screen between them. */
    page?: string
  }
}

// Every feature adds its own file under router/routes.
const modules = import.meta.glob<{ default: RouteRecordRaw[] }>('./routes/*.ts', { eager: true })

export const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    ...Object.values(modules).flatMap((m) => m.default),
    {
      path: '/:path(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
      meta: { title: 'Page not found' },
    },
  ],
  async scrollBehavior(to, from, saved) {
    const samePage = to.path === from.path || (!!to.meta.page && to.meta.page === from.meta.page)
    if (samePage && !to.hash) return saved ?? undefined
    // The old page fades out first (see .page-leave-active), so the jump is never seen.
    if (to.path !== from.path) await new Promise((done) => setTimeout(done, 200))
    if (saved) return { ...saved, behavior: 'instant' }
    if (to.hash) return { el: to.hash, top: 140 }
    return { top: 0, behavior: 'instant' }
  },
})

router.beforeEach(async (to) => {
  if (!to.meta.auth && !to.meta.can) return true

  const auth = useAuthStore()
  await auth.ready()
  if (!auth.user) return { name: 'login', query: { next: to.fullPath } }
  if (to.meta.can && !auth.can(to.meta.can)) return { name: 'home' }
  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | Sharkyfy` : 'Sharkyfy'
})
