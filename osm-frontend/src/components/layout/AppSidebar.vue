<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notificationStore'

const route = useRoute()
const auth = useAuthStore()
const notifications = useNotificationStore()
defineProps({ mobileOpen: Boolean })
const emit = defineEmits(['navigate'])

onMounted(() => notifications.fetchUnreadCount())
</script>

<template>
  <aside class="sidebar" :class="{ 'mobile-open': mobileOpen }" @click="emit('navigate')">
    <RouterLink class="brand" to="/" aria-label="Orderly home">
      <span class="brand-mark">O</span><span>orderly<span class="brand-dot">.</span></span>
    </RouterLink>
    <div class="nav-caption">WORKSPACE</div>
    <nav class="navigation" aria-label="Main navigation">
      <RouterLink class="nav-link" :class="{ active: route.name === 'dashboard' }" to="/">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
        <span>Overview</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-manage-users')" class="nav-link" :class="{ active: ['users', 'user-detail'].includes(route.name) }" to="/users">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 20v-1.5A5.5 5.5 0 018.5 13h1a5.5 5.5 0 015.5 5.5V20zM17 8h4m-2-2v4m-1.5 4.3a5.5 5.5 0 013.5 5.2V20"/></svg>
        <span>Users</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-manage-roles')" class="nav-link" :class="{ active: route.name === 'roles' }" to="/roles">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.4 8.3-8 10-4.6-1.7-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>Roles &amp; permissions</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-view-orders')" class="nav-link" :class="{ active: ['customers', 'customer-detail'].includes(route.name) }" to="/customers">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 20v-1.5A5.5 5.5 0 018.5 13h1a5.5 5.5 0 015.5 5.5V20zM17 8h4m-2-2v4m-1.5 4.3a5.5 5.5 0 013.5 5.2V20"/></svg>
        <span>Customers</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-view-orders')" class="nav-link" :class="{ active: ['products', 'product-detail'].includes(route.name) }" to="/products">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 12l9 5 9-5M3 16l9 5 9-5M12 8v5"/></svg>
        <span>Products</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-view-orders')" class="nav-link" :class="{ active: ['orders', 'order-create', 'order-edit', 'order-detail'].includes(route.name) }" to="/orders">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/><path d="M8 2v4m8-4v4"/></svg>
        <span>Orders</span>
      </RouterLink>
      <RouterLink class="nav-link" :class="{ active: route.name === 'notifications' }" to="/notifications">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
        <span>Notifications</span>
        <span v-if="notifications.unreadCount" class="ml-auto rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-semibold leading-4 text-white" :aria-label="`${notifications.unreadCount} unread notifications`">{{ notifications.unreadCount > 99 ? '99+' : notifications.unreadCount }}</span>
      </RouterLink>
      <RouterLink v-if="auth.hasPermission('can-view-audit-logs')" class="nav-link" :class="{ active: route.name === 'audit-logs' }" to="/audit-logs">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/><path d="M7 2v4m10-4v4"/></svg>
        <span>Audit logs</span>
      </RouterLink>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-note"><span class="note-icon">✦</span><div><strong>Good work starts here</strong><small>Your orders, all in one place.</small></div></div>
      <div class="sidebar-foot">ORDER MANAGEMENT <span>·</span> V1.0</div>
    </div>
  </aside>
</template>
