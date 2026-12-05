<script setup>
import { useRolePermissionStore } from '@/stores/rolePermissionStore'

const store = useRolePermissionStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 dark:border-slate-700 sm:px-5">
      <div class="flex min-w-0 items-center gap-2">
        <Button icon="pi pi-times" aria-label="Close permissions" text rounded severity="secondary" class="shrink-0" @click="store.closeRightPane" />
        <div class="min-w-0"><h2 class="truncate font-semibold text-slate-900 dark:text-white">{{ store.selectedRole?.name }} permissions</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ store.permissionIds.length }} selected</p></div>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <Button label="Close" icon="pi pi-times" severity="secondary" outlined size="small" @click="store.closeRightPane" />
        <Button label="Save" icon="pi pi-check" size="small" :loading="store.saving" @click="store.syncRolePermissions" />
      </div>
    </header>

    <div v-if="store.error" class="mx-4 mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200 sm:mx-5" role="alert">{{ store.error }}</div>

    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-700 sm:px-5">
      <p class="text-xs text-slate-500 dark:text-slate-400">Choose the capabilities available to this role.</p>
      <div class="flex items-center gap-1">
        <Button label="Select all" size="small" text @click="store.selectAllPermissions" />
        <Button label="Clear" size="small" text severity="secondary" @click="store.clearPermissions" />
      </div>
    </div>

    <div v-if="store.loading && !store.permissions.length" class="space-y-4 p-4 sm:p-5" aria-label="Loading permissions">
      <div v-for="group in 4" :key="group" class="animate-pulse rounded-lg border border-slate-200 p-4 dark:border-slate-700"><div class="h-4 w-28 rounded bg-slate-200 dark:bg-slate-700" /><div class="mt-4 h-8 rounded bg-slate-100 dark:bg-slate-700" /></div>
    </div>
    <div v-else-if="!store.groupedPermissions.length" class="grid min-h-48 place-items-center p-5 text-center text-sm text-slate-500 dark:text-slate-400">No permissions are available.</div>
    <div v-else class="max-h-[70vh] space-y-4 overflow-y-auto p-4 sm:p-5">
      <section v-for="group in store.groupedPermissions" :key="group.key" class="overflow-hidden rounded-lg border border-slate-200 dark:border-slate-700">
        <header class="flex items-center justify-between gap-3 bg-slate-50 px-4 py-3 dark:bg-slate-700/50">
          <div><h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ group.label }}</h3><p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ group.permissions.length }} permissions</p></div>
          <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
            <span>{{ store.isPermissionGroupSelected(group) ? 'Clear group' : 'Select group' }}</span>
            <input type="checkbox" :checked="store.isPermissionGroupSelected(group)" :indeterminate="store.isPermissionGroupPartiallySelected(group)" class="size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-800" :aria-label="`Toggle all ${group.label} permissions`" @change="store.togglePermissionGroup(group)" />
          </label>
        </header>
        <div class="divide-y divide-slate-100 dark:divide-slate-700">
          <label v-for="permission in group.permissions" :key="permission.id" class="flex cursor-pointer items-start gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-700/30">
            <input type="checkbox" :checked="store.permissionIds.includes(permission.id)" class="mt-0.5 size-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-800" @change="store.togglePermission(permission.id)" />
            <span class="min-w-0"><span class="block text-sm font-medium capitalize text-slate-800 dark:text-slate-100">{{ permission.name }}</span><span v-if="permission.description" class="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">{{ permission.description }}</span></span>
          </label>
        </div>
      </section>
    </div>
  </section>
</template>
