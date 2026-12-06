<script setup>
import { computed } from 'vue'
import { getStatusMeta } from '@/utils/statusHelper'

const props = defineProps({
  events: { type: Array, default: () => [] },
  hasMore: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  formatDate: { type: Function, required: true },
})

const emit = defineEmits(['load-more'])
const activities = computed(() => props.events.map((event) => {
  const title = event.action === 'order.status_changed'
    ? event.from_status
      ? `Status changed from ${getStatusMeta('order', event.from_status).label} to ${getStatusMeta('order', event.to_status).label}`
      : `Order created as ${getStatusMeta('order', event.to_status).label}`
    : event.action === 'order.note_added'
      ? 'Note added'
      : event.action === 'order.assigned'
        ? 'Assignment changed'
        : event.action === 'order.created'
          ? 'Order created'
          : 'Order updated'
  return { ...event, title, type: event.source === 'status' ? 'status' : event.source === 'note' ? 'note' : 'system' }
}))
</script>

<template>
  <section class="rounded-xl border border-surface-200 bg-surface-0 p-5 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <h2 class="font-semibold text-surface-900 dark:text-slate-100">Status history & activity</h2>
    <ol v-if="activities.length" class="mt-4 space-y-4">
      <li v-for="activity in activities" :key="activity.id" class="flex gap-3">
        <span class="mt-1.5 size-2.5 shrink-0 rounded-full" :class="{ 'bg-emerald-500': activity.type === 'status', 'bg-blue-500': activity.type === 'note', 'bg-violet-500': activity.type === 'system' }"></span>
        <div class="min-w-0 flex-1 border-b border-surface-100 pb-4 dark:border-surface-800 last:border-0 last:pb-0">
          <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <p class="text-sm font-medium text-surface-800 dark:text-slate-200">{{ activity.title }}</p>
            <time class="text-xs text-surface-500">{{ formatDate(activity.created_at) }}</time>
          </div>
          <p class="mt-1 text-xs text-surface-500">{{ activity.actor }}</p>
          <p v-if="activity.body || activity.remarks" class="mt-2 whitespace-pre-line text-sm leading-6 text-surface-600 dark:text-slate-300">{{ activity.body || activity.remarks }}</p>
        </div>
      </li>
    </ol>
    <p v-else-if="!loading" class="mt-4 text-sm text-surface-500">No activity has been recorded.</p>
    <div v-if="hasMore" class="mt-4 flex justify-center"><Button label="Load older activity" text size="small" :loading="loading" @click="emit('load-more')" /></div>
  </section>
</template>
