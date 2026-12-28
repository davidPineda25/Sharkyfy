import type { RouteRecordRaw } from 'vue-router'

export default [
  {
    path: '/checkout',
    name: 'checkout',
    component: () => import('@/views/checkout/CheckoutView.vue'),
    meta: { title: 'Checkout', auth: true },
  },
  {
    path: '/checkout/:number',
    name: 'pay',
    component: () => import('@/views/checkout/PayView.vue'),
    props: true,
    meta: { title: 'Payment', auth: true },
  },
  {
    path: '/account/orders',
    name: 'orders',
    component: () => import('@/views/account/OrdersView.vue'),
    meta: { title: 'Your orders', auth: true },
  },
  {
    path: '/account/orders/:number',
    name: 'order',
    component: () => import('@/views/account/OrderView.vue'),
    props: true,
    meta: { title: 'Order', auth: true, keyByPath: true },
  },
] satisfies RouteRecordRaw[]
