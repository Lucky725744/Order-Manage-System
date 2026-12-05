<script setup>
import { computed } from 'vue'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'

const props = defineProps({ order: { type: Object, required: true } })
const systemOptions = useSystemOptionsStore()
const steps = computed(() => systemOptions.lifecycleSteps)
const activeStatus = computed(() => {
  if (props.order.status !== 'cancelled') return props.order.status
  return props.order.statusHistories?.at(-1)?.from_status || 'draft'
})
const activeIndex = computed(() => steps.value.findIndex((step) => step.value === activeStatus.value))
</script>

<template>
  <section class="rounded-xl border border-surface-200 bg-surface-0 p-5 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div><h2 class="font-semibold text-surface-900 dark:text-slate-100">Order lifecycle</h2><p class="mt-1 text-xs text-surface-500">Current progress through fulfillment.</p></div>
      <Tag v-if="order.status === 'cancelled'" :value="systemOptions.getStatusMeta('order', order.status).label" :severity="systemOptions.getStatusMeta('order', order.status).severity" />
    </div>
    <ol class="mt-6 grid grid-cols-3 gap-x-2 gap-y-5 sm:grid-cols-6">
      <li v-for="(step, index) in steps" :key="step.value" class="min-w-0">
        <div class="flex items-center">
          <span class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold" :class="index <= activeIndex ? 'bg-emerald-600 text-white' : 'bg-surface-100 text-surface-500 dark:bg-surface-800 dark:text-slate-400'">{{ index < activeIndex ? '✓' : index + 1 }}</span>
          <span v-if="index < steps.length - 1" class="ml-2 h-0.5 flex-1" :class="index < activeIndex ? 'bg-emerald-500' : 'bg-surface-200 dark:bg-surface-700'"></span>
        </div>
        <p class="mt-2 truncate text-xs" :class="step.value === activeStatus ? 'font-semibold text-emerald-700 dark:text-emerald-300' : 'text-surface-500'">{{ step.label }}</p>
      </li>
    </ol>
    <p v-if="order.status === 'cancelled'" class="mt-5 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">This order was cancelled after {{ systemOptions.getStatusMeta('order', activeStatus).label }}.</p>
  </section>
</template>
