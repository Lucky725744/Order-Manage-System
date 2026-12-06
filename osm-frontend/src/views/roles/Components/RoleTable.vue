<script setup>
import AppDataTable from '@/components/AppDataTable.vue'
import { useRolePermissionStore } from '@/stores/rolePermissionStore'

const store = useRolePermissionStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 dark:border-slate-700 sm:px-5">
      <div><h2 class="font-semibold text-slate-900 dark:text-white">Roles</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ store.roles.length }} configured</p></div>
      <Button label="Create role" icon="pi pi-plus" size="small" @click="store.openCreateRole" />
    </header>

    <div v-if="store.error && store.loaded" class="flex flex-wrap items-center justify-between gap-3 border-b border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200" role="alert">
      <span>{{ store.error }}</span><Button label="Retry" icon="pi pi-refresh" text size="small" @click="store.fetchRolesAndPermissions" />
    </div>

    <div class="min-w-0 overflow-x-auto">
      <AppDataTable
        v-model:selection="store.selectedRole"
        :value="store.roles"
        :loading="store.loading"
        data-key="id"
        selection-mode="single"
        paginator
        striped-rows
        class="min-w-[38rem] sm:min-w-0"
        @row-select="store.selectRole($event.data)"
      >
        <template #empty>
          <div class="flex min-h-48 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-slate-500 dark:text-slate-400">
            <i class="pi pi-shield text-2xl text-slate-400" aria-hidden="true" />
            <strong class="text-base text-slate-800 dark:text-slate-100">No roles yet</strong>
            <span>Create a role to start assigning access.</span>
          </div>
        </template>
        <Column field="name" header="Role" sortable style="min-width: 12rem">
          <template #body="{ data }"><div><p class="font-semibold text-slate-900 dark:text-slate-100">{{ data.name }}</p><p class="mt-1 text-xs text-slate-500">{{ data.slug }}</p></div></template>
        </Column>
        <Column field="description" header="Description" style="min-width: 12rem">
          <template #body="{ data }"><span class="line-clamp-2 text-sm text-slate-600 dark:text-slate-300">{{ data.description || '—' }}</span></template>
        </Column>
        <Column header="Permissions" style="min-width: 8rem">
          <template #body="{ data }"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200">{{ data.permissions?.length || 0 }}</span></template>
        </Column>
        <Column header="Actions" style="min-width: 14rem">
          <template #body="{ data }">
            <div class="flex items-center gap-1 whitespace-nowrap">
              <Button label="Permissions" size="small" text @click.stop="store.openManagePermissions(data)" />
              <Button label="Edit" size="small" text @click.stop="store.openEditRole(data)" />
              <Button aria-label="Delete role" icon="pi pi-trash" size="small" severity="danger" text @click.stop="store.deleteRole(data.id)" />
            </div>
          </template>
        </Column>
      </AppDataTable>
    </div>
  </section>
</template>
