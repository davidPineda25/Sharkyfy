import type { RouteRecordRaw } from 'vue-router'

const page = (path: string, name: string, title: string, can: string, component: RouteRecordRaw['component']) =>
  ({ path, name, component, meta: { title, can, auth: true, panel: true } }) as RouteRecordRaw

export default [
  page('/panel', 'panel', 'Overview', 'panel.view', () => import('@/views/panel/DashboardView.vue')),
  page('/panel/products', 'panel-products', 'Products', 'catalog.manage', () => import('@/views/panel/ProductsView.vue')),
  {
    ...page('/panel/products/:id', 'panel-product', 'Edit product', 'catalog.manage', () => import('@/views/panel/ProductEditView.vue')),
    props: true,
    meta: { title: 'Edit product', can: 'catalog.manage', auth: true, panel: true, keyByPath: true },
  } as RouteRecordRaw,
  page('/panel/categories', 'panel-categories', 'Categories', 'catalog.manage', () => import('@/views/panel/CategoriesView.vue')),
  page('/panel/inventory', 'panel-inventory', 'Inventory', 'stock.manage', () => import('@/views/panel/InventoryView.vue')),
  page('/panel/orders', 'panel-orders', 'Orders', 'orders.view', () => import('@/views/panel/OrdersView.vue')),
  {
    ...page('/panel/orders/:number', 'panel-order', 'Order', 'orders.view', () => import('@/views/panel/OrderView.vue')),
    props: true,
  } as RouteRecordRaw,
  page('/panel/payments', 'panel-payments', 'Payments', 'payments.view', () => import('@/views/panel/PaymentsView.vue')),
  page('/panel/coupons', 'panel-coupons', 'Coupons', 'coupons.manage', () => import('@/views/panel/CouponsView.vue')),
  page('/panel/support', 'panel-support', 'Support', 'support.manage', () => import('@/views/panel/SupportView.vue')),
  {
    ...page('/panel/support/:number', 'panel-ticket', 'Conversation', 'support.manage', () => import('@/views/panel/TicketView.vue')),
    props: true,
  } as RouteRecordRaw,
  page('/panel/reviews', 'panel-reviews', 'Reviews', 'reviews.moderate', () => import('@/views/panel/ReviewsView.vue')),
  page('/panel/users', 'panel-users', 'Users', 'users.manage', () => import('@/views/panel/UsersView.vue')),
]
