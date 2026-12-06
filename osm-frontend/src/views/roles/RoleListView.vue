<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useRolePermissionStore } from '@/stores/rolePermissionStore'
import RoleTable from './Components/RoleTable.vue'
import RoleForm from './Components/RoleForm.vue'
import RolePermissionsPane from './Components/RolePermissionsPane.vue'

const store = useRolePermissionStore()

onMounted(() => {
  if (!store.loaded) store.fetchRolesAndPermissions()
})
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">Access control</p>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Roles &amp; permissions</h1>
          <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Define role access and manage permission assignments.</p>
        </div>
      </header>

      <section v-if="store.error && !store.loaded" class="rounded-xl border border-rose-200 bg-rose-50 p-6 dark:border-rose-900 dark:bg-rose-950/40" role="alert">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div><h2 class="font-semibold text-rose-900 dark:text-rose-200">Access settings could not be loaded</h2><p class="mt-1 text-sm text-rose-800 dark:text-rose-300">{{ store.error }}</p></div>
          <Button label="Try again" icon="pi pi-refresh" severity="danger" outlined :loading="store.loading" @click="store.fetchRolesAndPermissions" />
        </div>
      </section>

      <section v-else-if="store.loading && !store.loaded" class="animate-pulse overflow-hidden rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800" aria-label="Loading roles">
        <div class="mb-6 flex justify-between"><div><div class="h-5 w-24 rounded bg-slate-200 dark:bg-slate-700" /><div class="mt-2 h-3 w-32 rounded bg-slate-100 dark:bg-slate-700" /></div><div class="h-9 w-28 rounded-lg bg-slate-200 dark:bg-slate-700" /></div>
        <div class="space-y-3"><div v-for="row in 6" :key="row" class="grid grid-cols-4 gap-4 border-t border-slate-100 py-4 dark:border-slate-700"><div class="h-4 rounded bg-slate-200 dark:bg-slate-700" /><div class="col-span-2 h-4 rounded bg-slate-100 dark:bg-slate-700" /><div class="h-4 rounded bg-slate-100 dark:bg-slate-700" /></div></div>
      </section>

      <div v-else class="grid grid-cols-1 items-start gap-5" :class="store.rightPaneMode ? 'lg:grid-cols-2' : 'lg:grid-cols-1'">
        <RoleTable />
        <RoleForm v-if="store.rightPaneMode === 'form'" />
        <RolePermissionsPane v-else-if="store.rightPaneMode === 'permissions'" />
      </div>
    </main>
  </AppShell>
</template>
