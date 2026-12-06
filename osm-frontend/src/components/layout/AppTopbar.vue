<script setup>
import { useAuthStore } from '@/stores/auth'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useThemeStore } from '@/stores/theme'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const breadcrumbItems = computed(() => {
  const routeName = route.name
  if (routeName === 'order-create') return [{ label: 'Orders', to: { name: 'orders' } }, { label: 'Create' }]
  if (routeName === 'order-edit') return [{ label: 'Orders', to: { name: 'orders' } }, { label: 'Edit' }]
  if (routeName === 'order-detail') return [{ label: 'Orders', to: { name: 'orders' } }, { label: 'Details' }]

  const labels = {
    dashboard: 'Overview', users: 'Users', 'user-detail': 'User details', roles: 'Roles & permissions',
    customers: 'Customers', 'customer-detail': 'Customer details',
    products: 'Products', 'product-detail': 'Product details', orders: 'Orders',
    notifications: 'Notifications', 'audit-logs': 'Audit logs',
  }
  return [{ label: labels[routeName] || 'Overview' }]
})
const theme = useThemeStore()
const emit = defineEmits(['toggleNavigation'])

async function logout() {
  try {
    await auth.logout()
  } finally {
    await router.push('/login')
  }
}
</script>

<template>
  <header class="topbar">
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" @click="emit('toggleNavigation')"><i class="pi pi-bars" aria-hidden="true" /></button>
    <nav class="breadcrumb" aria-label="Breadcrumb"><span>Workspace</span><template v-for="(item, index) in breadcrumbItems" :key="item.label"><span class="crumb-slash">/</span><RouterLink v-if="item.to" :to="item.to">{{ item.label }}</RouterLink><strong v-else :aria-current="index === breadcrumbItems.length - 1 ? 'page' : undefined">{{ item.label }}</strong></template></nav>
    <div class="topbar-actions">
      <button class="theme-toggle" type="button" :aria-label="theme.isDark ? 'Switch to light mode' : 'Switch to dark mode'" @click="theme.toggleTheme"><span aria-hidden="true">{{ theme.isDark ? '☼' : '◐' }}</span><span class="theme-toggle-label">{{ theme.isDark ? 'Light' : 'Dark' }}</span></button>
      <div class="user-summary"><span class="avatar">{{ auth.user?.name?.slice(0, 1)?.toUpperCase() || 'U' }}</span><span class="user-name">{{ auth.user?.name }}</span></div>
      <button class="logout-button" type="button" @click="logout" aria-label="Log out">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h5a2 2 0 012 2v12a2 2 0 01-2 2h-5"/></svg><span>Log out</span>
      </button>
    </div>
  </header>
</template>
