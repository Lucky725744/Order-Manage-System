<script setup>
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'

const systemOptions = useSystemOptionsStore()

defineProps({
  order: { type: Object, required: true },
  formatCurrency: { type: Function, required: true },
  formatDate: { type: Function, required: true },
  assigneeName: { type: String, required: true },
})
</script>

<template>
  <section class="overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex flex-col gap-5 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-start sm:justify-between">
      <div class="min-w-0">
        <p class="font-mono text-sm text-surface-500">{{ order.order_number }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
          <Tag :value="systemOptions.getStatusMeta('order', order.status).label" :severity="systemOptions.getStatusMeta('order', order.status).severity" />
          <Tag :value="systemOptions.getStatusMeta('priority', order.priority).label" :severity="systemOptions.getStatusMeta('priority', order.priority).severity" />
        </div>
        <h2 class="mt-3 text-lg font-semibold text-surface-900 dark:text-slate-100">{{ order.customer?.name || order.customer_snapshot?.name || 'Unknown customer' }}</h2>
        <p class="mt-1 text-sm text-surface-500">Order date {{ formatDate(order.order_date, true) }}</p>
      </div>
      <dl class="grid grid-cols-2 gap-x-8 gap-y-4 text-sm sm:min-w-72">
        <div><dt class="text-xs text-surface-500">Assigned employee</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ assigneeName }}</dd></div>
        <div><dt class="text-xs text-surface-500">Currency</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ order.currency || systemOptions.currency.code }}</dd></div>
        <div><dt class="text-xs text-surface-500">Line items</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ order.items?.length || 0 }}</dd></div>
        <div><dt class="text-xs text-surface-500">Grand total</dt><dd class="mt-1 font-semibold text-surface-900 dark:text-slate-100">{{ formatCurrency(order.total_amount, order.currency) }}</dd></div>
      </dl>
    </header>
  </section>
</template>
