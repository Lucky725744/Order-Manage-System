<script setup>
import { computed } from 'vue'
import { getStatusMeta } from '@/utils/statusHelper'

const props = defineProps({
  items: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
})

const total = computed(() => props.items.reduce((sum, item) => sum + Number(item.count || 0), 0))
const colors = {
  draft: 'bg-slate-400',
  pending: 'bg-amber-500',
  confirmed: 'bg-sky-500',
  processing: 'bg-violet-500',
  ready: 'bg-cyan-500',
  completed: 'bg-emerald-500',
  cancelled: 'bg-rose-500',
}

function width(count) {
  return total.value ? `${(Number(count || 0) / total.value) * 100}%` : '0%'
}
</script>

<template>
  <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="status-distribution-title">
    <div class="mb-5 flex items-start justify-between gap-3">
      <div>
        <h2 id="status-distribution-title" class="text-base font-semibold text-slate-900 dark:text-white">Order status</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Distribution across your orders</p>
      </div>
      <span v-if="!loading" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ total }} total</span>
    </div>
    <div v-if="loading" class="space-y-4" aria-label="Loading order status">
      <div v-for="item in 5" :key="item" class="animate-pulse"><div class="mb-2 h-3 w-28 rounded bg-slate-200 dark:bg-slate-700" /><div class="h-2 rounded bg-slate-100 dark:bg-slate-700" /></div>
    </div>
    <div v-else-if="!total" class="grid min-h-44 place-items-center text-center text-sm text-slate-500 dark:text-slate-400">No order status data yet.</div>
    <ul v-else class="space-y-4">
      <li v-for="item in items" :key="item.status">
        <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
          <span class="text-slate-600 dark:text-slate-300">{{ getStatusMeta('order', item.status).label }}</span>
          <span class="font-semibold tabular-nums text-slate-900 dark:text-white">{{ item.count }}</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700" role="progressbar" :aria-label="`${item.status} orders`" :aria-valuenow="item.count" :aria-valuemax="total">
          <div class="h-full rounded-full transition-[width]" :class="colors[item.status] || 'bg-slate-500'" :style="{ width: width(item.count) }" />
        </div>
      </li>
    </ul>
  </section>
</template>
