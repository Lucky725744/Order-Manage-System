<script setup>
import { onMounted } from 'vue'
import AppShell from '@/components/layout/AppShell.vue'
import { useOrderStore } from '@/stores/orderStore'
import OrderFilter from './Components/OrderFilter.vue'
import OrderTable from './Components/OrderTable.vue'

const store = useOrderStore()

onMounted(store.loadListPage)
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
          <div class="eyebrow"><span></span> ORDER MANAGEMENT</div>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">Orders</h1>
          <p class="mt-1 text-sm text-surface-500">Track orders, ownership and fulfillment progress.</p>
        </div>
        <RouterLink v-if="store.canCreate" :to="{ name: 'order-create' }" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500">Create order</RouterLink>
      </header>

      <Message v-if="store.notice" severity="success" :closable="false">{{ store.notice }}</Message>
      <Message v-if="store.error" severity="error" :closable="false">{{ store.error }}</Message>
      <OrderFilter />
      <OrderTable />
    </main>
  </AppShell>
</template>
