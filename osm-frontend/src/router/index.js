import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { guestOnly: true } },
    { path: '/', name: 'dashboard', component: () => import('@/views/dashboard/OverviewView.vue'), meta: { requiresAuth: true } },
    { path: '/users', name: 'users', component: () => import('@/views/users/UserListView.vue'), meta: { requiresAuth: true, permission: 'can-manage-users' } },
    { path: '/users/:id', name: 'user-detail', component: () => import('@/views/users/UserDetailView.vue'), meta: { requiresAuth: true, permission: 'can-manage-users' } },
    { path: '/roles', name: 'roles', component: () => import('@/views/roles/RoleListView.vue'), meta: { requiresAuth: true, permission: 'can-manage-roles' } },
    { path: '/customers', name: 'customers', component: () => import('@/views/customers/CustomerListView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/customers/:id', name: 'customer-detail', component: () => import('@/views/customers/CustomerDetailView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/products', name: 'products', component: () => import('@/views/products/ProductListView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/products/:id', name: 'product-detail', component: () => import('@/views/products/ProductDetailView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/orders', name: 'orders', component: () => import('@/views/orders/OrderListView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/orders/create', name: 'order-create', component: () => import('@/views/orders/OrderFormView.vue'), meta: { requiresAuth: true, permission: 'can-create-orders' } },
    { path: '/orders/:id/edit', name: 'order-edit', component: () => import('@/views/orders/OrderFormView.vue'), meta: { requiresAuth: true, permission: 'can-update-orders' } },
    { path: '/orders/:id', name: 'order-detail', component: () => import('@/views/orders/OrderDetailView.vue'), meta: { requiresAuth: true, permission: 'can-view-orders' } },
    { path: '/notifications', name: 'notifications', component: () => import('@/views/notifications/NotificationListView.vue'), meta: { requiresAuth: true } },
    { path: '/audit-logs', name: 'audit-logs', component: () => import('@/views/audit-logs/AuditLogListView.vue'), meta: { requiresAuth: true, permission: 'can-view-audit-logs' } },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const { useAuthStore } = await import('@/stores/auth')
  const auth = useAuthStore()

  if (auth.token && !auth.user) {
    try {
      await auth.restoreSession()
    } catch {
      if (to.meta.requiresAuth) return { name: 'login', query: { redirect: to.fullPath } }
    }
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.permission && !auth.hasPermission(to.meta.permission)) return { name: 'dashboard' }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    const redirect = to.query.redirect
    return typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
      ? redirect
      : { name: 'dashboard' }
  }
  return true
})

export default router
