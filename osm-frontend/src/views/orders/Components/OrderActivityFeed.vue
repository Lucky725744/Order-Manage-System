<script setup>
import { computed } from 'vue'
import { getStatusMeta } from '@/utils/statusHelper'

const props = defineProps({
  statusHistory: { type: Array, default: () => [] },
  auditLogs: { type: Array, default: () => [] },
  notes: { type: Array, default: () => [] },
  assignees: { type: Array, default: () => [] },
  formatDate: { type: Function, required: true },
})

const activities = computed(() => {
  const statusEvents = props.statusHistory.map((event) => ({
    id: `status-${event.id}`,
    type: 'status',
    title: event.from_status
      ? `Status changed from ${getStatusMeta('order', event.from_status).label} to ${getStatusMeta('order', event.to_status).label}`
      : `Order created as ${getStatusMeta('order', event.to_status).label}`,
    actor: event.changedBy?.name || 'System',
    date: event.created_at,
    body: event.remarks,
  }))

  const auditEvents = props.auditLogs
    .filter((event) => ['order.created', 'order.updated', 'order.assigned'].includes(event.action))
    .map((event) => {
      const previousId = event.old_values?.assigned_to
      const nextId = event.new_values?.assigned_to
      const findAssignee = (id) => props.assignees.find((user) => Number(user.id) === Number(id))?.name || (id ? `Employee #${id}` : 'Unassigned')
      const titles = {
        'order.created': 'Order created',
        'order.updated': 'Order details updated',
        'order.assigned': `Assignment changed from ${findAssignee(previousId)} to ${findAssignee(nextId)}`,
      }
      return {
        id: `audit-${event.id}`,
        type: 'system',
        title: titles[event.action] || 'Order activity',
        actor: event.actor?.name || 'System',
        date: event.created_at,
      }
    })

  const noteEvents = props.notes.map((note) => ({
    id: `note-${note.id}`,
    type: 'note',
    title: 'Note added',
    actor: note.user?.name || 'User',
    date: note.created_at,
    body: note.body,
  }))

  return [...statusEvents, ...auditEvents, ...noteEvents]
    .sort((first, second) => new Date(second.date) - new Date(first.date))
})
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
            <time class="text-xs text-surface-500">{{ formatDate(activity.date) }}</time>
          </div>
          <p class="mt-1 text-xs text-surface-500">{{ activity.actor }}</p>
          <p v-if="activity.body" class="mt-2 whitespace-pre-line text-sm leading-6 text-surface-600 dark:text-slate-300">{{ activity.body }}</p>
        </div>
      </li>
    </ol>
    <p v-else class="mt-4 text-sm text-surface-500">No activity has been recorded.</p>
  </section>
</template>
