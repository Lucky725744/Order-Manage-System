<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  icon: { type: String, required: true },
  tone: { type: String, default: 'violet' },
})
</script>

<template>
  <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-5">
    <div class="flex items-center justify-between gap-3">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ label }}</p>
    </div>
    <p class="mt-4 truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ value }}</p>
  </article>
</template>
