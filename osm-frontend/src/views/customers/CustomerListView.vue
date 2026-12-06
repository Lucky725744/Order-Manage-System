<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useCustomerStore } from '@/stores/customerStore'
import { useStoreToasts } from '@/composables/useStoreToasts'
import CustomerDetailPane from './Components/CustomerDetailPane.vue'
import CustomerFilter from './Components/CustomerFilter.vue'
import CustomerForm from './Components/CustomerForm.vue'
import CustomerTable from './Components/CustomerTable.vue'

const store = useCustomerStore()
useStoreToasts(store, [
  { key: 'error', summary: 'Customer request failed' },
  { key: 'notice', severity: 'success', summary: 'Customer updated' },
  { key: 'detailError', summary: 'Customer details could not be loaded' },
])
const route = useRoute()

onMounted(() => store.initialize(route.query.edit || null))
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header>
        <div class="eyebrow"><span></span> CUSTOMER MANAGEMENT</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Customers</h1>
        <p class="mt-1 text-sm text-surface-500 dark:text-surface-400">Manage customer records and review their order history.</p>
      </header>

      <CustomerFilter />

      <div class="grid grid-cols-1 items-start gap-5" :class="{ 'lg:grid-cols-2': store.rightPaneMode }">
        <CustomerTable />
        <CustomerForm v-if="store.rightPaneMode === 'form'" />
        <CustomerDetailPane v-else-if="store.rightPaneMode === 'detail'" />
      </div>
    </main>
  </AppShell>
</template>
