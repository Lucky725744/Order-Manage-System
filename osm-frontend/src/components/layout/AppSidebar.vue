<script setup>
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
</script>

<template>
  <aside class="sidebar">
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
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-note"><span class="note-icon">✦</span><div><strong>Good work starts here</strong><small>Your orders, all in one place.</small></div></div>
      <div class="sidebar-foot">ORDER MANAGEMENT <span>·</span> V1.0</div>
    </div>
  </aside>
</template>
