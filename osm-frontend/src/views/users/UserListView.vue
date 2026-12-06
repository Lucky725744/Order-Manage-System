<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useUserStore } from '@/stores/userStore'
import { useStoreToasts } from '@/composables/useStoreToasts'
import UserFilter from './Components/UserFilter.vue'
import UserForm from './Components/UserForm.vue'
import UserDetailPanel from './Components/UserDetailPanel.vue'
import UserTable from './Components/UserTable.vue'

const store = useUserStore()
useStoreToasts(store, [
  { key: 'error', summary: 'User request failed' },
  { key: 'notice', severity: 'success', summary: 'User updated' },
])
onMounted(store.loadPage)
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><div class="eyebrow"><span></span> WORKSPACE SETTINGS</div><h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Users</h1><p class="mt-1 text-sm text-surface-500">Manage team accounts, roles and access.</p></div>
      </header>

      <UserFilter />

      <div class="grid grid-cols-1 items-start gap-5" :class="{ 'lg:grid-cols-2': store.rightPaneMode }">
        <UserTable />
        <UserForm
          v-if="store.rightPaneMode === 'form'"
        />
        <UserDetailPanel
          v-else-if="store.rightPaneMode === 'detail'"
          :user="store.detailUser"
          :loading="store.detailLoading"
          :error="store.error"
          @edit="store.openEditForm"
          @close="store.closeRightPane"
        />
      </div>
    </main>
  </AppShell>
</template>
