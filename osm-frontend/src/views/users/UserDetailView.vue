<script setup>
import { onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useUserStore } from '@/stores/userStore'
import UserDetailPanel from './Components/UserDetailPanel.vue'

const route = useRoute()
const router = useRouter()
const store = useUserStore()

onMounted(() => store.loadUser(route.params.id))
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-4xl space-y-5">
      <header><div class="eyebrow"><span></span> USER PROFILE</div><h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">User details</h1><p class="mt-1 text-sm text-surface-500">View account information, assigned roles and status.</p></header>
      <div class="flex justify-end"><Button label="Back to List" severity="secondary" outlined @click="store.closeRightPane(); router.push({ name: 'users' })" /></div>
      <UserDetailPanel :user="store.detailUser" :loading="store.detailLoading" :error="store.error" @edit="store.openEditForm($event); router.push({ name: 'users' })" @close="store.closeRightPane(); router.push({ name: 'users' })" />
    </main>
  </AppShell>
</template>
