<script setup>
import { computed, onMounted, ref } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import MetricCard from '@/components/dashboard/MetricCard.vue'
import { dashboardApi } from '@/api/dashboard'
import { useAuthStore } from '@/stores/auth'
import { showToast } from '@/utils/toast'

const auth = useAuthStore()
const overview = ref(null)
const errorMessage = ref('')
const loading = ref(true)
const today = new Intl.DateTimeFormat('en', { weekday: 'long', month: 'long', day: 'numeric' }).format(new Date())
const orders = computed(() => overview.value?.orders?.data || [])
const totalOrders = computed(() => overview.value?.orders?.total ?? 0)

function money(amount, currency = 'USD') {
  return new Intl.NumberFormat('en', { style: 'currency', currency, maximumFractionDigits: 2 }).format(Number(amount || 0))
}

function statusClass(status) {
  return `status-${String(status || 'unknown').toLowerCase().replaceAll('_', '-')}`
}

async function loadOverview() {
  loading.value = true
  errorMessage.value = ''
  try {
    overview.value = await dashboardApi.overview(auth.token)
  } catch (error) {
    errorMessage.value = error.message || 'We could not load the dashboard.'
    showToast({ severity: 'error', summary: 'Dashboard could not be loaded', detail: errorMessage.value })
  } finally {
    loading.value = false
  }
}

onMounted(loadOverview)
</script>

<template>
  <AppShell>
    <div class="dashboard-heading"><div><div class="eyebrow"><span></span> {{ today.toUpperCase() }}</div><h1>Good {{ new Date().getHours() < 12 ? 'morning' : new Date().getHours() < 18 ? 'afternoon' : 'evening' }}, {{ auth.user?.name?.split(' ')[0] || 'there' }} <span class="wave">✦</span></h1><p>Here’s what’s happening across your workspace.</p></div><button class="refresh-button" type="button" :disabled="loading" @click="loadOverview"><span :class="{ spinning: loading }">↻</span> Refresh</button></div>
    <div v-if="errorMessage" class="flex justify-end"><button type="button" class="refresh-button" @click="loadOverview">Try again</button></div>
    <section class="metrics-grid" aria-label="Workspace summary">
      <MetricCard label="Total orders" :value="loading ? '—' : totalOrders.toLocaleString()" hint="Orders in your workspace" icon="↗" tone="violet" />
      <MetricCard label="Customers" :value="loading ? '—' : (overview?.customers ?? '—').toLocaleString()" hint="Customer records" icon="◎" tone="blue" />
      <MetricCard label="Products" :value="loading ? '—' : (overview?.products ?? '—').toLocaleString()" hint="Products in your catalog" icon="◇" tone="amber" />
    </section>
    <section class="content-grid">
      <article class="panel orders-panel"><div class="panel-heading"><div><div class="eyebrow">YOUR WORK, AT A GLANCE</div><h2>Recent orders</h2></div><span class="panel-count">{{ totalOrders }} total</span></div>
        <div v-if="loading" class="table-state"><span class="loader"></span> Loading your orders…</div>
        <div v-else-if="!orders.length" class="table-state empty-state"><span class="empty-icon">⌁</span><strong>No orders yet</strong><span>Orders will appear here when they’re created.</span></div>
        <div v-else class="table-scroll"><table><thead><tr><th>ORDER</th><th>CUSTOMER</th><th>DATE</th><th>STATUS</th><th class="align-right">TOTAL</th></tr></thead><tbody><tr v-for="order in orders" :key="order.id"><td><span class="order-number">{{ order.order_number }}</span></td><td><span class="customer-name">{{ order.customer?.name || order.customer_snapshot?.name || '—' }}</span></td><td>{{ new Date(order.order_date).toLocaleDateString('en', { month: 'short', day: 'numeric', year: 'numeric' }) }}</td><td><span class="status-pill" :class="statusClass(order.status)"><i></i>{{ order.status }}</span></td><td class="align-right amount-cell">{{ money(order.total_amount, order.currency || 'USD') }}</td></tr></tbody></table></div>
      </article>
      <aside class="panel welcome-panel"><div class="welcome-art"><span class="art-star star-a">✦</span><span class="art-star star-b">✧</span><div class="art-circle circle-a"></div><div class="art-circle circle-b"></div><div class="art-box">O</div></div><div class="welcome-copy"><div class="eyebrow">A NOTE FOR TODAY</div><h2>One place.<br />A clearer picture.</h2><p>Your workspace brings orders, customers and products together so you can spend more time moving things forward.</p></div><div class="welcome-bottom"><span>KEEP THINGS MOVING</span><span>✦</span></div></aside>
    </section>
    <footer class="dashboard-footer"><span>Made for teams that keep things moving.</span><span>ORDERLY <i>·</i> WORKSPACE</span></footer>
  </AppShell>
</template>
