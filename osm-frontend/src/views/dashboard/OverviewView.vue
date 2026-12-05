<script setup>
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import AppShell from '@/components/layout/AppShell.vue'
import { useDashboardStore } from '@/stores/dashboardStore'
import DashboardStatCard from './components/DashboardStatCard.vue'
import OrderStatusDistribution from './components/OrderStatusDistribution.vue'
import RevenueTrendChart from './components/RevenueTrendChart.vue'

const store = useDashboardStore()
const {
  totalOrders,
  pendingOrders,
  confirmedOrders,
  processingOrders,
  completedOrders,
  cancelledOrders,
  totalRevenue,
  averageOrderValue,
  totalCustomers,
  totalProducts,
  statusDistribution,
  revenueTrend,
  recentOrders,
  currency,
  timeframe,
  loading,
  loaded,
  error,
} = storeToRefs(store)

const cards = computed(() => [
  { label: 'Total orders', value: totalOrders.value.toLocaleString(), icon: 'pi pi-shopping-bag', tone: 'violet' },
  { label: 'Pending', value: pendingOrders.value.toLocaleString(), icon: 'pi pi-clock', tone: 'amber' },
  { label: 'Confirmed', value: confirmedOrders.value.toLocaleString(), icon: 'pi pi-check-circle', tone: 'blue' },
  { label: 'Processing', value: processingOrders.value.toLocaleString(), icon: 'pi pi-sync', tone: 'violet' },
  { label: 'Completed', value: completedOrders.value.toLocaleString(), icon: 'pi pi-check', tone: 'green' },
  { label: 'Cancelled', value: cancelledOrders.value.toLocaleString(), icon: 'pi pi-times-circle', tone: 'rose' },
  { label: 'Total revenue', value: formatMoney(totalRevenue.value), icon: 'pi pi-wallet', tone: 'green' },
  { label: 'Average order value', value: formatMoney(averageOrderValue.value), icon: 'pi pi-chart-line', tone: 'blue' },
  { label: 'Total customers', value: totalCustomers.value.toLocaleString(), icon: 'pi pi-users', tone: 'violet' },
  { label: 'Total products', value: totalProducts.value.toLocaleString(), icon: 'pi pi-box', tone: 'amber' },
])

function formatMoney(value) {
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency.value, maximumFractionDigits: 2 }).format(Number(value || 0))
  } catch {
    return `${currency.value} ${Number(value || 0).toLocaleString()}`
  }
}

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(new Date(value))
}

onMounted(() => {
  if (!loaded.value) store.fetchDashboard()
})
</script>

<template>
  <AppShell>
    <main class="space-y-6">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">Workspace overview</p>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Dashboard</h1>
          <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">A live view of orders, revenue, customers, and products.</p>
        </div>
        <Button label="Refresh" icon="pi pi-refresh" severity="secondary" outlined :loading="loading" @click="store.fetchDashboard()" />
      </header>

      <section v-if="error && !loaded" class="rounded-xl border border-rose-200 bg-rose-50 p-6 dark:border-rose-900 dark:bg-rose-950/40" role="alert">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex gap-3"><i class="pi pi-exclamation-circle mt-0.5 text-rose-600 dark:text-rose-400" aria-hidden="true" /><div><h2 class="font-semibold text-rose-900 dark:text-rose-200">Dashboard data could not be loaded</h2><p class="mt-1 text-sm text-rose-800 dark:text-rose-300">{{ error }}</p></div></div>
          <Button label="Try again" icon="pi pi-refresh" severity="danger" outlined @click="store.fetchDashboard()" />
        </div>
      </section>

      <template v-else>
        <div v-if="error" class="flex flex-col gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200 sm:flex-row sm:items-center sm:justify-between" role="alert">
          <span>{{ error }}</span>
          <Button label="Retry" icon="pi pi-refresh" severity="danger" text size="small" @click="store.fetchDashboard()" />
        </div>
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Dashboard metrics" aria-live="polite">
          <template v-if="loading && !loaded">
            <div v-for="index in 10" :key="index" class="h-28 animate-pulse rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800"><div class="h-3 w-24 rounded bg-slate-200 dark:bg-slate-700" /><div class="mt-5 h-7 w-32 rounded bg-slate-200 dark:bg-slate-700" /></div>
          </template>
          <DashboardStatCard v-for="card in cards" v-else :key="card.label" v-bind="card" />
        </section>

        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
          <OrderStatusDistribution :items="statusDistribution" :loading="loading && !loaded" />
          <RevenueTrendChart :points="revenueTrend[timeframe]" :loading="loading && !loaded" :currency="currency" :timeframe="timeframe" @update:timeframe="store.setTimeframe" />
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="recent-orders-title">
          <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
            <div><h2 id="recent-orders-title" class="font-semibold text-slate-900 dark:text-white">Recent orders</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">The latest orders in your workspace</p></div>
            <RouterLink to="/orders" class="text-sm font-medium text-emerald-700 hover:text-emerald-600 dark:text-emerald-400">View orders <span aria-hidden="true">→</span></RouterLink>
          </div>
          <div v-if="loading && !loaded" class="space-y-3 p-5" aria-label="Loading recent orders"><div v-for="row in 4" :key="row" class="h-9 animate-pulse rounded bg-slate-100 dark:bg-slate-700" /></div>
          <div v-else-if="!recentOrders.length" class="grid min-h-36 place-items-center px-5 text-center text-sm text-slate-500 dark:text-slate-400">No orders to show yet.</div>
          <div v-else class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-sm">
              <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-900/50 dark:text-slate-400"><tr><th class="px-5 py-3 font-medium">Order</th><th class="px-5 py-3 font-medium">Customer</th><th class="px-5 py-3 font-medium">Date</th><th class="px-5 py-3 font-medium">Status</th><th class="px-5 py-3 text-right font-medium">Total</th></tr></thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                <tr v-for="order in recentOrders" :key="order.id" class="text-slate-600 dark:text-slate-300">
                  <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white">{{ order.order_number }}</td><td class="px-5 py-3">{{ order.customer?.name || order.customer_snapshot?.name || '—' }}</td><td class="px-5 py-3">{{ formatDate(order.order_date) }}</td><td class="px-5 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs capitalize text-slate-700 dark:bg-slate-700 dark:text-slate-200">{{ order.status }}</span></td><td class="px-5 py-3 text-right font-medium tabular-nums text-slate-900 dark:text-white">{{ formatMoney(order.total_amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>
    </main>
  </AppShell>
</template>
