<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useCustomerStore } from '@/stores/customerStore'
import { useStoreToasts } from '@/composables/useStoreToasts'
import { getStatusMeta } from '@/utils/statusHelper'

const route = useRoute()
const store = useCustomerStore()
useStoreToasts(store, [{ key: 'detailError', summary: 'Customer details could not be loaded' }])

onMounted(() => store.fetchCustomerDetail(route.params.id))
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-5xl space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div><div class="eyebrow"><span></span> CUSTOMER PROFILE</div><h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Customer details</h1></div>
        <div class="flex gap-2">
          <Button label="Back to customers" severity="secondary" outlined @click="$router.push({ name: 'customers' })" />
          <RouterLink v-if="store.canManageCustomers && store.customerDetail" :to="{ name: 'customers', query: { edit: store.customerDetail.id } }" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">Edit</RouterLink>
        </div>
      </header>

      <section v-if="store.detailLoading" class="animate-pulse space-y-4 rounded-xl border border-surface-200 bg-surface-0 p-6 dark:border-surface-700 dark:bg-surface-900" aria-label="Loading customer">
        <div class="h-6 w-1/3 rounded bg-surface-200 dark:bg-surface-700"></div><div class="h-4 w-1/2 rounded bg-surface-200 dark:bg-surface-700"></div><div class="h-48 rounded bg-surface-100 dark:bg-surface-800"></div>
      </section>
      <div v-else-if="store.detailError" class="flex justify-end"><Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchCustomerDetail(route.params.id)" /></div>
      <section v-else-if="store.customerDetail" class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
        <header class="flex flex-col gap-4 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-center">
          <Avatar :label="store.customerDetail.name?.slice(0, 1).toUpperCase() || 'C'" size="xlarge" shape="circle" />
          <div class="min-w-0 flex-1"><h2 class="text-xl font-semibold text-surface-900 dark:text-surface-100">{{ store.customerDetail.name }}</h2><p class="mt-1 break-all text-sm text-surface-500 dark:text-surface-400">{{ store.customerDetail.email || store.customerDetail.mobile || 'No contact details' }}</p><p class="mt-1 text-xs text-surface-500 dark:text-surface-400">{{ store.customerDetail.customer_number }}</p></div>
          <Tag :value="getStatusMeta('entity', store.customerDetail.is_active).label" :severity="getStatusMeta('entity', store.customerDetail.is_active).severity" />
        </header>
        <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-3">
          <article v-for="metric in [
            { label: 'Total orders', value: store.customerDetail.orders_count ?? 0 },
            { label: 'Pending orders', value: store.customerDetail.pending_orders_count ?? 0 },
            { label: 'Completed orders', value: store.customerDetail.completed_orders_count ?? 0 },
            { label: 'Cancelled orders', value: store.customerDetail.cancelled_orders_count ?? 0 },
            { label: 'Total order value', value: store.formatOrderValue(store.customerDetail) },
          ]" :key="metric.label" class="rounded-lg border border-surface-200 p-4 dark:border-surface-700"><p class="text-xs text-surface-500 dark:text-surface-400">{{ metric.label }}</p><p class="mt-2 text-lg font-semibold text-surface-900 dark:text-surface-100">{{ metric.value }}</p></article>
        </div>
        <div class="border-t border-surface-200 p-5 dark:border-surface-700">
          <h3 class="mb-3 font-semibold text-surface-900 dark:text-surface-100">Recent orders</h3>
          <p v-if="!store.customerDetail.orders?.length" class="rounded-lg bg-surface-50 px-4 py-8 text-center text-sm text-surface-500 dark:bg-surface-800 dark:text-surface-400">No orders for this customer yet.</p>
          <div v-else class="overflow-x-auto"><table class="w-full min-w-[32rem] text-left text-sm"><thead class="text-xs uppercase text-surface-500 dark:text-surface-400"><tr><th class="pb-2">Order</th><th class="pb-2">Date</th><th class="pb-2">Status</th><th class="pb-2 text-right">Total</th></tr></thead><tbody><tr v-for="order in store.customerDetail.orders" :key="order.id" class="border-t border-surface-100 dark:border-surface-800"><td class="py-3 font-medium text-surface-900 dark:text-surface-100">{{ order.order_number }}</td><td class="py-3 text-surface-600 dark:text-surface-300">{{ store.formatDate(order.order_date, true) }}</td><td class="py-3"><Tag :value="getStatusMeta('order', order.status).label" :severity="getStatusMeta('order', order.status).severity" /></td><td class="py-3 text-right font-medium text-surface-900 dark:text-surface-100">{{ store.formatCurrency(order.total_amount) }}</td></tr></tbody></table></div>
        </div>
        <dl class="grid grid-cols-1 gap-4 border-t border-surface-200 p-5 text-sm dark:border-surface-700 sm:grid-cols-2"><div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Phone</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.customerDetail.mobile || '—' }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Address</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatAddress(store.customerDetail.billing_address) }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Created</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatDate(store.customerDetail.created_at) }}</dd></div></dl>
      </section>
    </main>
  </AppShell>
</template>
