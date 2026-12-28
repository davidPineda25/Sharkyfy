import type { RouteRecordRaw } from 'vue-router'

export default [
  {
    path: '/shop',
    name: 'shop',
    component: () => import('@/views/ShopView.vue'),
    meta: { title: 'Shop' },
  },
  {
    path: '/products/:slug',
    name: 'product',
    component: () => import('@/views/ProductView.vue'),
    props: true,
    meta: { keyByPath: true },
  },
  {
    path: '/wishlist',
    name: 'wishlist',
    component: () => import('@/views/WishlistView.vue'),
    meta: { title: 'Saved products' },
  },
] satisfies RouteRecordRaw[]
