<script setup>
import { useRolePermissionStore } from '@/stores/rolePermissionStore'

const store = useRolePermissionStore()
</script>

<template>
  <section class="min-w-0 rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 dark:border-slate-700 sm:px-5">
      <div class="flex min-w-0 items-center gap-2">
        <Button icon="pi pi-times" aria-label="Close form" text rounded severity="secondary" class="shrink-0" @click="store.closeRightPane" />
        <div><h2 class="font-semibold text-slate-900 dark:text-white">{{ store.formMode === 'create' ? 'Create role' : 'Edit role' }}</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Role slugs are generated automatically.</p></div>
      </div>
      <div class="flex shrink-0 items-center gap-1.5">
        <Button label="Save" icon="pi pi-check" size="small" :loading="store.saving" @click="store.saveRole" />
        <Button severity="secondary" outlined size="small" aria-label="Close" @click="store.closeRightPane">
          <span aria-hidden="true">×</span>
        </Button>
      </div>
    </header>

    <form class="grid gap-5 p-4 sm:p-5" @submit.prevent="store.saveRole">
      <div class="grid gap-2">
        <label for="role-name" class="text-sm font-medium text-slate-700 dark:text-slate-200">Role name <span class="text-rose-600">*</span></label>
        <InputText id="role-name" v-model="store.formData.name" autocomplete="off" maxlength="255" placeholder="e.g. Operations manager" required class="w-full" />
      </div>
      <div class="grid gap-2">
        <label for="role-description" class="text-sm font-medium text-slate-700 dark:text-slate-200">Description</label>
        <Textarea id="role-description" v-model="store.formData.description" rows="4" auto-resize maxlength="2000" placeholder="Describe what this role can do" class="w-full" />
      </div>
      <div v-if="store.error" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200" role="alert">{{ store.error }}</div>
      <div v-if="store.formMode === 'edit'" class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-700/50 dark:text-slate-300">
        To change this role’s access, use <strong class="text-slate-900 dark:text-white">Permissions</strong> from the roles table.
      </div>
    </form>
  </section>
</template>
