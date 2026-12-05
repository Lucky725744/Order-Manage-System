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
      <span class="grid size-9 shrink-0 place-items-center rounded-lg text-base" :class="{
        'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300': tone === 'violet',
        'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300': tone === 'blue',
        'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300': tone === 'amber',
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300': tone === 'green',
        'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300': tone === 'rose',
      }" aria-hidden="true"><i :class="icon" /></span>
    </div>
    <p class="mt-4 truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ value }}</p>
  </article>
</template>
