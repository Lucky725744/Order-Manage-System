<script setup>
import { useUserStore } from '@/stores/userStore'

const store = useUserStore()
</script>

<template>
  <form class="min-w-0 rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900" @submit.prevent="store.saveUser">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div><h2 class="font-semibold text-surface-900 dark:text-surface-100">{{ store.formMode === 'edit' ? 'Edit user' : 'Create user' }}</h2><p class="mt-1 text-xs text-surface-500">{{ store.formMode === 'edit' ? 'Update this account and its access.' : 'Add a team member to your workspace.' }}</p></div>
      <div class="flex shrink-0 items-center gap-2"><Button type="submit" :label="store.saving ? 'Saving…' : 'Save'" :disabled="store.saving" /><Button type="button" label="×" severity="secondary" text rounded aria-label="Close form" @click="store.closeRightPane" /></div>
    </header>

    <div class="grid grid-cols-1 gap-5 p-4 sm:p-5">
      <FloatLabel variant="on">
        <InputText id="user-name" v-model="store.formData.name" class="w-full" autocomplete="name" maxlength="255" required />
        <label for="user-name">Full name</label>
      </FloatLabel>
      <FloatLabel variant="on">
        <InputText id="user-email" v-model.trim="store.formData.email" class="w-full" type="email" autocomplete="email" maxlength="255" required />
        <label for="user-email">Email address</label>
      </FloatLabel>
      <FloatLabel variant="on">
        <InputText id="user-password" v-model="store.formData.password" class="w-full" type="password" autocomplete="new-password" :required="store.formMode === 'create'" :minlength="store.formData.password || store.formMode === 'create' ? 8 : undefined" />
        <label for="user-password">{{ store.formMode === 'edit' ? 'New password (optional)' : 'Password' }}</label>
      </FloatLabel>
      <FloatLabel v-if="store.canAssignRoles" variant="on">
        <MultiSelect id="user-roles" v-model="store.formData.role_ids" :options="store.roles" option-label="name" option-value="id" display="chip" class="w-full" />
        <label for="user-roles">Roles</label>
      </FloatLabel>
      <div class="flex items-center justify-between rounded-lg border border-surface-200 px-3 py-3 dark:border-surface-700">
        <div><p class="text-sm font-medium text-surface-800 dark:text-surface-100">Active account</p><p class="mt-1 text-xs text-surface-500">Inactive users cannot sign in.</p></div>
        <ToggleSwitch v-model="store.formData.is_active" aria-label="Active account" />
      </div>
    </div>
  </form>
</template>
