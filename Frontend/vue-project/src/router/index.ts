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
  scrollBehavior(to, from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, top: 90 }
    return to.path === from.path ? undefined : { top: 0 }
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
