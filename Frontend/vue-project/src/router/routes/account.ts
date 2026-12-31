import type { RouteRecordRaw } from 'vue-router'

export default [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/account/AuthView.vue'),
    meta: { title: 'Log in', page: 'auth' },
  },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/account/AuthView.vue'),
    meta: { title: 'Create account', page: 'auth' },
  },
  {
    path: '/recover',
    name: 'recover',
    component: () => import('@/views/account/RecoverView.vue'),
    meta: { title: 'Recover your account' },
  },
  {
    path: '/account',
    name: 'account',
    component: () => import('@/views/account/ProfileView.vue'),
    meta: { title: 'Your account', auth: true },
  },
  {
    path: '/account/addresses',
    name: 'addresses',
    component: () => import('@/views/account/AddressesView.vue'),
    meta: { title: 'Your addresses', auth: true },
  },
] satisfies RouteRecordRaw[]
