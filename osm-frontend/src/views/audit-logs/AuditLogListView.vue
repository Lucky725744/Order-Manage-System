<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useAuditLogStore } from '@/stores/auditLogStore'

const store = useAuditLogStore()

onMounted(() => store.fetchEntries(1))
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header>
        <div class="eyebrow"><span></span> SECURITY & ACTIVITY</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">Audit logs</h1>
        <p class="mt-1 text-sm text-surface-500">Review who changed records and when those changes happened.</p>
      </header>

      <form class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-2 xl:grid-cols-5" @submit.prevent="store.applyFilters">
        <InputText v-model="store.filters.search" class="w-full xl:col-span-2" placeholder="Search actor, event or record" aria-label="Search audit logs" />
        <Dropdown v-model="store.filters.action" :options="store.actionOptions" option-label="label" option-value="value" class="w-full" aria-label="Filter by event" />
        <Dropdown v-model="store.filters.subjectType" :options="store.subjectOptions" option-label="label" option-value="value" class="w-full" aria-label="Filter by entity" />
        <div class="flex gap-2 sm:col-span-2 xl:col-span-5 xl:justify-end">
          <Button type="submit" label="Apply" class="flex-1 sm:flex-none" />
          <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 sm:flex-none" @click="store.resetFilters" />
        </div>
      </form>

      <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900" aria-labelledby="audit-table-heading">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
          <div><h2 id="audit-table-heading" class="font-semibold text-surface-900 dark:text-slate-100">System events</h2><p class="mt-1 text-xs text-surface-500">{{ store.pagination.total }} records</p></div>
        </header>

        <div v-if="store.loading" class="space-y-3 p-4" aria-label="Loading audit logs" aria-busy="true">
          <div v-for="row in 6" :key="row" class="h-12 animate-pulse rounded-lg bg-surface-100 dark:bg-surface-800"></div>
        </div>
        <div v-else-if="store.error" class="flex flex-col items-center gap-3 px-5 py-12 text-center">
          <p class="text-sm text-surface-500">Audit records are temporarily unavailable.</p>
          <Button label="Retry" severity="secondary" outlined @click="store.fetchEntries()" />
        </div>
        <DataTable v-else :value="store.entries" data-key="id" lazy paginator :first="(store.pagination.currentPage - 1) * store.pagination.perPage" :rows="store.pagination.perPage" :total-records="store.pagination.total" :rows-per-page-options="[store.pagination.perPage]" paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink" class="audit-log-table min-w-[54rem]" @page="store.changePage($event.page + 1)">
          <template #empty><div class="flex min-h-44 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-surface-500"><strong class="text-base text-surface-700 dark:text-slate-200">No audit events found</strong><span>Try changing your filters.</span></div></template>
          <Column header="Actor" style="min-width: 10rem"><template #body="{ data: entry }"><span class="font-medium text-surface-800 dark:text-slate-200">{{ entry.actor?.name || 'System' }}</span></template></Column>
          <Column field="action" header="Event" style="min-width: 11rem"><template #body="{ data: entry }"><span class="capitalize text-surface-700 dark:text-slate-300">{{ entry.action.replaceAll('.', ' ').replaceAll('_', ' ') }}</span></template></Column>
          <Column header="Target" style="min-width: 12rem"><template #body="{ data: entry }"><span class="text-surface-700 dark:text-slate-300">{{ store.entityName(entry.subject_type) }} <span class="font-mono text-xs text-surface-500">#{{ entry.subject_id }}</span></span></template></Column>
          <Column header="Changes" style="min-width: 8rem"><template #body="{ data: entry }"><Button :label="store.changedFields(entry).length ? `${store.changedFields(entry).length} fields` : 'View entry'" size="small" severity="secondary" text @click="store.openEntry(entry)" /></template></Column>
          <Column header="Date & time" style="min-width: 12rem"><template #body="{ data: entry }"><time class="text-sm text-surface-500">{{ store.formatDate(entry.created_at) }}</time></template></Column>
        </DataTable>
      </section>

      <Dialog :visible="Boolean(store.selectedEntry)" modal header="Audit entry" :style="{ width: 'min(42rem, calc(100vw - 2rem))' }" @update:visible="(visible) => !visible && store.closeEntry()">
        <template v-if="store.selectedEntry">
          <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-surface-500">Actor</dt><dd class="mt-1 text-surface-900 dark:text-slate-100">{{ store.selectedEntry.actor?.name || 'System' }}</dd></div>
            <div><dt class="text-xs text-surface-500">Event</dt><dd class="mt-1 capitalize text-surface-900 dark:text-slate-100">{{ store.selectedEntry.action.replaceAll('.', ' ').replaceAll('_', ' ') }}</dd></div>
            <div><dt class="text-xs text-surface-500">Target</dt><dd class="mt-1 text-surface-900 dark:text-slate-100">{{ store.entityName(store.selectedEntry.subject_type) }} #{{ store.selectedEntry.subject_id }}</dd></div>
            <div><dt class="text-xs text-surface-500">Timestamp</dt><dd class="mt-1 text-surface-900 dark:text-slate-100">{{ store.formatDate(store.selectedEntry.created_at) }}</dd></div>
          </dl>
          <div class="mt-5 space-y-3">
            <h3 class="font-semibold text-surface-900 dark:text-slate-100">Changed values</h3>
            <div v-if="store.changedFields(store.selectedEntry).length" class="overflow-x-auto rounded-lg border border-surface-200 dark:border-surface-700">
              <table class="w-full min-w-[30rem] text-left text-sm">
                <thead class="bg-surface-50 text-xs uppercase text-surface-500 dark:bg-surface-800"><tr><th class="px-3 py-2">Field</th><th class="px-3 py-2">Previous value</th><th class="px-3 py-2">New value</th></tr></thead>
                <tbody><tr v-for="change in store.changedFields(store.selectedEntry)" :key="change.key" class="border-t border-surface-100 dark:border-surface-800"><th scope="row" class="px-3 py-2 font-medium text-surface-700 dark:text-slate-200">{{ change.key.replaceAll('_', ' ') }}</th><td class="max-w-48 break-words px-3 py-2 text-surface-600 dark:text-slate-300">{{ change.oldValue == null ? '—' : JSON.stringify(change.oldValue) }}</td><td class="max-w-48 break-words px-3 py-2 text-surface-600 dark:text-slate-300">{{ change.newValue == null ? '—' : JSON.stringify(change.newValue) }}</td></tr></tbody>
              </table>
            </div>
            <div v-else class="overflow-x-auto rounded-lg bg-surface-50 p-3 text-xs text-surface-700 dark:bg-surface-800 dark:text-slate-300"><pre class="whitespace-pre-wrap break-words">{{ JSON.stringify({ old_values: store.selectedEntry.old_values, new_values: store.selectedEntry.new_values }, null, 2) }}</pre></div>
          </div>
        </template>
        <template #footer><Button label="Close" severity="secondary" outlined @click="store.closeEntry" /></template>
      </Dialog>
    </main>
  </AppShell>
</template>

<style scoped>
.audit-log-table :deep(.p-datatable-thead > tr > th) {
  background: transparent;
  color: #64748b;
}

:global(html.app-dark) .audit-log-table :deep(.p-datatable-thead > tr > th) {
  background: transparent;
  color: #94a3b8;
}
</style>
