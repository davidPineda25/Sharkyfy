import type { RouteRecordRaw } from 'vue-router'

export default [
  {
    path: '/support',
    name: 'support',
    component: () => import('@/views/support/SupportView.vue'),
    meta: { title: 'Help center' },
  },
  {
    path: '/support/track',
    name: 'track',
    component: () => import('@/views/support/TrackView.vue'),
    meta: { title: 'Track an order' },
  },
  {
    path: '/legal/:page',
    name: 'legal',
    component: () => import('@/views/LegalView.vue'),
    props: true,
  },
  {
    path: '/account/support',
    name: 'tickets',
    component: () => import('@/views/account/TicketsView.vue'),
    meta: { title: 'Support messages', auth: true },
  },
  {
    path: '/account/support/:number',
    name: 'ticket',
    component: () => import('@/views/account/TicketView.vue'),
    props: true,
    meta: { title: 'Support', auth: true, keyByPath: true },
  },
] satisfies RouteRecordRaw[]
