<script setup>
import { useCustomerStore } from '@/stores/customerStore'
import { getStatusMeta } from '@/utils/statusHelper'

const store = useCustomerStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 class="font-semibold text-surface-900 dark:text-surface-100">Customer details</h2>
        <p class="mt-1 text-xs text-surface-500 dark:text-surface-400">Profile, order activity and recent orders.</p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <Button v-if="store.canManageCustomers" label="Edit" size="small" :disabled="!store.customerDetail" @click="store.openEditForm(store.customerDetail)" />
        <Button label="×" size="small" severity="secondary" text rounded aria-label="Close details" @click="store.closeRightPane" />
      </div>
    </header>

    <div v-if="store.detailLoading" class="animate-pulse space-y-5 p-5" aria-label="Loading customer details">
      <div class="flex items-center gap-4"><span class="size-14 rounded-full bg-surface-200 dark:bg-surface-700"></span><div class="flex-1 space-y-2"><div class="h-4 w-1/2 rounded bg-surface-200 dark:bg-surface-700"></div><div class="h-3 w-2/3 rounded bg-surface-200 dark:bg-surface-700"></div></div></div>
      <div class="grid grid-cols-2 gap-3 sm:grid-cols-3"><div v-for="item in 6" :key="item" class="h-20 rounded-lg bg-surface-100 dark:bg-surface-800"></div></div>
      <div class="h-36 rounded-lg bg-surface-100 dark:bg-surface-800"></div>
    </div>

    <div v-else-if="store.detailError" class="flex justify-end p-4">
      <Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchCustomerDetail(store.selectedCustomer?.id)" />
    </div>

    <template v-else-if="store.customerDetail" >
      <div class="flex flex-col gap-4 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-center">
        <Avatar :label="store.customerDetail.name?.slice(0, 1).toUpperCase() || 'C'" size="xlarge" shape="circle" />
        <div class="min-w-0 flex-1">
          <h3 class="truncate text-lg font-semibold text-surface-900 dark:text-surface-100">{{ store.customerDetail.name }}</h3>
          <p class="mt-1 break-all text-sm text-surface-500 dark:text-surface-400">{{ store.customerDetail.email || store.customerDetail.mobile || 'No contact details' }}</p>
          <p class="mt-1 text-xs text-surface-500 dark:text-surface-400">{{ store.customerDetail.customer_number }}</p>
        </div>
        <Tag :value="getStatusMeta('entity', store.customerDetail.is_active).label" :severity="getStatusMeta('entity', store.customerDetail.is_active).severity" />
      </div>

      <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 sm:p-5">
        <article class="rounded-lg border border-surface-200 p-3 dark:border-surface-700"><p class="text-xs text-surface-500 dark:text-surface-400">Total orders</p><p class="mt-2 text-xl font-semibold text-surface-900 dark:text-surface-100">{{ store.customerDetail.orders_count ?? 0 }}</p></article>
        <article class="rounded-lg border border-surface-200 p-3 dark:border-surface-700"><p class="text-xs text-surface-500 dark:text-surface-400">Pending</p><p class="mt-2 text-xl font-semibold text-amber-600 dark:text-amber-400">{{ store.customerDetail.pending_orders_count ?? 0 }}</p></article>
        <article class="rounded-lg border border-surface-200 p-3 dark:border-surface-700"><p class="text-xs text-surface-500 dark:text-surface-400">Completed</p><p class="mt-2 text-xl font-semibold text-emerald-600 dark:text-emerald-400">{{ store.customerDetail.completed_orders_count ?? 0 }}</p></article>
        <article class="rounded-lg border border-surface-200 p-3 dark:border-surface-700"><p class="text-xs text-surface-500 dark:text-surface-400">Cancelled</p><p class="mt-2 text-xl font-semibold text-surface-700 dark:text-surface-200">{{ store.customerDetail.cancelled_orders_count ?? 0 }}</p></article>
        <article class="col-span-2 rounded-lg border border-surface-200 p-3 dark:border-surface-700 sm:col-span-2"><p class="text-xs text-surface-500 dark:text-surface-400">Total order value</p><p class="mt-2 text-xl font-semibold text-surface-900 dark:text-surface-100">{{ store.formatOrderValue(store.customerDetail) }}</p></article>
      </div>

      <div class="border-t border-surface-200 p-4 dark:border-surface-700 sm:p-5">
        <div class="mb-3 flex items-center justify-between gap-3"><h3 class="font-semibold text-surface-900 dark:text-surface-100">Recent orders</h3><span class="text-xs text-surface-500 dark:text-surface-400">Latest 10</span></div>
        <div v-if="!store.customerDetail.orders?.length" class="rounded-lg bg-surface-50 px-4 py-8 text-center text-sm text-surface-500 dark:bg-surface-800 dark:text-surface-400">No orders for this customer yet.</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full min-w-[30rem] text-left text-sm">
            <thead class="text-xs uppercase text-surface-500 dark:text-surface-400"><tr><th class="pb-2 font-medium">Order</th><th class="pb-2 font-medium">Date</th><th class="pb-2 font-medium">Status</th><th class="pb-2 text-right font-medium">Total</th></tr></thead>
            <tbody>
              <tr v-for="order in store.customerDetail.orders" :key="order.id" class="border-t border-surface-100 dark:border-surface-800">
                <td class="py-3 font-medium text-surface-800 dark:text-surface-200">{{ order.order_number }}</td>
                <td class="py-3 text-surface-500 dark:text-surface-400">{{ store.formatDate(order.order_date, true) }}</td>
                <td class="py-3"><Tag :value="getStatusMeta('order', order.status).label" :severity="getStatusMeta('order', order.status).severity" /></td>
                <td class="py-3 text-right text-surface-800 dark:text-surface-200">{{ store.formatCurrency(order.total_amount) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <dl class="grid grid-cols-1 gap-4 border-t border-surface-200 p-4 text-sm dark:border-surface-700 sm:grid-cols-2 sm:p-5">
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Phone</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.customerDetail.mobile || '—' }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Address</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatAddress(store.customerDetail.billing_address) }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500 dark:text-surface-400">Added</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatDate(store.customerDetail.created_at) }}</dd></div>
      </dl>
    </template>
  </section>
</template>
