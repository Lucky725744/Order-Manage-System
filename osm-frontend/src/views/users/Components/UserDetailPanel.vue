<script setup>
import { useUserStore } from '@/stores/userStore'

defineProps({
  user: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['edit', 'close'])
const store = useUserStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div><h2 class="font-semibold text-surface-900 dark:text-surface-100">User details</h2><p class="mt-1 text-xs text-surface-500">Profile, access and account metadata.</p></div>
      <div class="flex shrink-0 items-center gap-2">
        <Button label="Edit" size="small" :disabled="!user" @click="emit('edit', user)" />
        <Button label="×" size="small" severity="secondary" text rounded aria-label="Close details" @click="emit('close')" />
      </div>
    </header>

    <Message v-if="error" severity="error" :closable="false" class="m-4">{{ error }}</Message>
    <div v-if="loading" class="p-8 text-center text-sm text-surface-500">Loading user details…</div>
    <template v-else-if="user">
      <div class="flex flex-col gap-4 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-center">
        <Avatar :label="user.name.slice(0, 1).toUpperCase()" size="xlarge" shape="circle" />
        <div class="min-w-0 flex-1"><h3 class="truncate text-lg font-semibold text-surface-900 dark:text-surface-100">{{ user.name }}</h3><p class="mt-1 break-all text-sm text-surface-500">{{ user.email }}</p></div>
        <Tag :value="user.is_active ? 'Active' : 'Inactive'" :severity="user.is_active ? 'success' : 'secondary'" />
      </div>
      <dl class="grid grid-cols-1 gap-5 p-5">
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Roles</dt><dd class="mt-2 flex flex-wrap gap-2"><Tag v-for="role in user.roles" :key="role.id" :value="role.name" severity="secondary" /><span v-if="!user.roles?.length" class="text-sm text-surface-600 dark:text-surface-300">No role assigned</span></dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Account status</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ user.is_active ? 'Active — can sign in' : 'Inactive — sign-in disabled' }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">User ID</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ user.id }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Joined</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ store.formatDate(user.created_at) }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Last updated</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ store.formatDate(user.updated_at) }}</dd></div>
      </dl>
    </template>
    <div v-else class="p-8 text-center text-sm text-surface-500">Select a user to see their details.</div>
  </section>
</template>
