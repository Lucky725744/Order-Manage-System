<script setup>
import { computed } from 'vue'

const props = defineProps({
  points: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  currency: { type: String, default: 'USD' },
  timeframe: { type: String, required: true },
})
const emit = defineEmits(['update:timeframe'])
const options = [
  { label: 'Day', value: 'day' },
  { label: 'Week', value: 'week' },
  { label: 'Month', value: 'month' },
]
const maxValue = computed(() => Math.max(...props.points.map((point) => Number(point.value || 0)), 0))
const hasRevenue = computed(() => maxValue.value > 0)

function height(value) {
  if (!maxValue.value) return '0%'
  return `${Math.max((Number(value || 0) / maxValue.value) * 100, Number(value) > 0 ? 3 : 0)}%`
}

function money(value) {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: props.currency, notation: 'compact', maximumFractionDigits: 1 }).format(Number(value || 0))
}
</script>

<template>
  <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="revenue-trend-title">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 id="revenue-trend-title" class="text-base font-semibold text-slate-900 dark:text-white">Revenue trend</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Revenue from non-cancelled orders</p>
      </div>
      <div class="inline-flex rounded-lg bg-slate-100 p-1 dark:bg-slate-700" aria-label="Revenue timeframe">
        <button v-for="option in options" :key="option.value" type="button" class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors" :class="timeframe === option.value ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-600 dark:text-white' : 'text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-white'" :aria-pressed="timeframe === option.value" @click="emit('update:timeframe', option.value)">{{ option.label }}</button>
      </div>
    </div>
    <div v-if="loading" class="flex h-52 animate-pulse items-end gap-2" aria-label="Loading revenue chart">
      <div v-for="item in 12" :key="item" class="flex-1 rounded-t bg-slate-200 dark:bg-slate-700" :style="{ height: `${20 + ((item * 19) % 65)}%` }" />
    </div>
    <div v-else-if="!hasRevenue" class="grid h-52 place-items-center text-center text-sm text-slate-500 dark:text-slate-400">No revenue recorded for this period.</div>
    <div v-else class="flex h-52 min-w-0 items-end gap-1.5 border-b border-slate-200 pb-0.5 dark:border-slate-700 sm:gap-2">
      <div v-for="(point, index) in points" :key="point.date || point.label" class="group flex h-full min-w-0 flex-1 flex-col justify-end">
        <div class="relative flex h-[calc(100%-1.5rem)] items-end">
          <div class="w-full rounded-t bg-emerald-500/80 transition-colors group-hover:bg-emerald-400" :style="{ height: height(point.value) }" :title="`${point.label}: ${money(point.value)}`" :aria-label="`${point.label}: ${money(point.value)}`" />
        </div>
        <span class="mt-1 truncate text-center text-[10px] text-slate-500 dark:text-slate-400">{{ point.label }}</span>
        <span v-if="points.length <= 7 && (index === 0 || index === points.length - 1 || points.length <= 5)" class="sr-only">{{ money(point.value) }}</span>
      </div>
    </div>
    <div v-if="hasRevenue" class="mt-3 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400"><span>{{ points[0]?.label }}</span><span>Peak {{ money(maxValue) }}</span><span>{{ points.at(-1)?.label }}</span></div>
  </section>
</template>
