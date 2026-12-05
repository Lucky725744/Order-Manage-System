<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useNotificationStore } from '@/stores/notificationStore'

const store = useNotificationStore()
const filters = [
  { label: 'All', value: 'all' },
  { label: 'Unread', value: 'unread' },
  { label: 'Read', value: 'read' },
]

onMounted(() => store.fetchNotifications(1))
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-5xl space-y-5">
      <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
          <div class="eyebrow"><span></span> WORKSPACE UPDATES</div>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">Notifications</h1>
          <p class="mt-1 text-sm text-surface-500">Updates about assigned orders and activity that needs your attention.</p>
        </div>
        <Button label="Mark all as read" severity="secondary" outlined :disabled="!store.unreadCount || store.updating" :loading="store.updating" @click="store.markAllAsRead" />
      </header>

      <section class="overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900" aria-labelledby="notifications-heading">
        <div class="flex flex-col gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:flex-row sm:items-center sm:justify-between sm:px-5">
          <div>
            <h2 id="notifications-heading" class="font-semibold text-surface-900 dark:text-slate-100">Your activity</h2>
            <p class="mt-1 text-xs text-surface-500">{{ store.unreadCount }} unread</p>
          </div>
          <div class="flex gap-1 rounded-lg bg-surface-50 p-1 dark:bg-surface-800" role="tablist" aria-label="Filter notifications">
            <button v-for="tab in filters" :key="tab.value" type="button" role="tab" :aria-selected="store.filter === tab.value" class="rounded-md px-3 py-2 text-sm font-medium transition-colors" :class="store.filter === tab.value ? 'bg-surface-0 text-surface-900 shadow-sm dark:bg-surface-700 dark:text-white' : 'text-surface-500 hover:text-surface-800 dark:hover:text-slate-200'" @click="store.setFilter(tab.value)">{{ tab.label }}</button>
          </div>
        </div>

        <div v-if="store.loading" class="space-y-3 p-4 sm:p-5" aria-label="Loading notifications" aria-busy="true">
          <div v-for="row in 5" :key="row" class="flex animate-pulse gap-3 rounded-lg border border-surface-100 p-4 dark:border-surface-800">
            <span class="size-10 shrink-0 rounded-full bg-surface-200 dark:bg-surface-700"></span>
            <div class="flex-1 space-y-2"><span class="block h-4 w-1/3 rounded bg-surface-200 dark:bg-surface-700"></span><span class="block h-3 w-2/3 rounded bg-surface-100 dark:bg-surface-800"></span></div>
          </div>
        </div>

        <div v-else-if="store.error" class="flex flex-col items-center gap-3 px-5 py-12 text-center">
          <p class="text-sm text-surface-500">Notifications are temporarily unavailable.</p>
          <Button label="Retry" severity="secondary" outlined @click="store.fetchNotifications()" />
        </div>

        <div v-else-if="!store.notifications.length" class="flex flex-col items-center px-5 py-14 text-center">
          <span class="grid size-12 place-items-center rounded-full bg-emerald-50 text-xl text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">✓</span>
          <h3 class="mt-4 font-semibold text-surface-900 dark:text-slate-100">You’re all caught up</h3>
          <p class="mt-1 text-sm text-surface-500">There are no {{ store.filter === 'all' ? '' : store.filter }} notifications to show.</p>
        </div>

        <ul v-else class="divide-y divide-surface-100 dark:divide-surface-800">
          <li v-for="notification in store.notifications" :key="notification.id" class="flex gap-3 p-4 transition-colors hover:bg-surface-50 dark:hover:bg-surface-800/60 sm:gap-4 sm:px-5">
            <span class="mt-0.5 grid size-10 shrink-0 place-items-center rounded-full" :class="notification.read_at ? 'bg-surface-100 text-surface-500 dark:bg-surface-800 dark:text-slate-400' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'" aria-hidden="true">{{ notification.read_at ? '•' : '●' }}</span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                <component :is="store.target(notification) ? 'RouterLink' : 'span'" :to="store.target(notification) || undefined" class="font-medium text-surface-900 hover:text-emerald-700 dark:text-slate-100 dark:hover:text-emerald-300" @click="store.markAsRead(notification.id)">{{ store.title(notification) }}</component>
                <time class="text-xs text-surface-500">{{ store.formatDate(notification.created_at) }}</time>
              </div>
              <p class="mt-1 whitespace-pre-line text-sm leading-6 text-surface-600 dark:text-slate-300">{{ store.description(notification) }}</p>
              <div class="mt-3 flex items-center justify-between gap-3">
                <span v-if="notification.read_at" class="text-xs text-surface-500">Read {{ store.formatDate(notification.read_at) }}</span>
                <span v-else class="text-xs font-medium text-emerald-700 dark:text-emerald-300">Unread</span>
                <Button v-if="!notification.read_at" label="Mark as read" size="small" text :disabled="store.updating" @click="store.markAsRead(notification.id)" />
              </div>
            </div>
          </li>
        </ul>

        <footer v-if="store.pagination.total > store.pagination.perPage" class="flex flex-col gap-3 border-t border-surface-200 px-4 py-3 text-sm dark:border-surface-700 sm:flex-row sm:items-center sm:justify-between sm:px-5">
          <span class="text-xs text-surface-500">{{ store.pagination.total }} notifications</span>
          <div class="flex items-center justify-between gap-3 sm:justify-end">
            <Button label="Previous" size="small" severity="secondary" outlined :disabled="store.pagination.currentPage <= 1 || store.loading" @click="store.changePage(store.pagination.currentPage - 1)" />
            <span class="whitespace-nowrap text-xs text-surface-500">Page {{ store.pagination.currentPage }} of {{ store.totalPages }}</span>
            <Button label="Next" size="small" severity="secondary" outlined :disabled="store.pagination.currentPage >= store.totalPages || store.loading" @click="store.changePage(store.pagination.currentPage + 1)" />
          </div>
        </footer>
      </section>
    </main>
  </AppShell>
</template>
