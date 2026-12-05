<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useUserStore } from '@/stores/userStore'
import UserFilter from './Components/UserFilter.vue'
import UserForm from './Components/UserForm.vue'
import UserDetailPanel from './Components/UserDetailPanel.vue'
import UserTable from './Components/UserTable.vue'

const store = useUserStore()
onMounted(store.loadPage)
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><div class="eyebrow"><span></span> WORKSPACE SETTINGS</div><h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Users</h1><p class="mt-1 text-sm text-surface-500">Manage team accounts, roles and access.</p></div>
      </header>

      <Message v-if="store.notice" severity="success" :closable="false">{{ store.notice }}</Message>
      <Message v-if="store.error" severity="error" :closable="false">{{ store.error }}</Message>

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
