<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useCustomerStore } from '@/stores/customerStore'
import CustomerDetailPane from './Components/CustomerDetailPane.vue'
import CustomerFilter from './Components/CustomerFilter.vue'
import CustomerForm from './Components/CustomerForm.vue'
import CustomerTable from './Components/CustomerTable.vue'

const store = useCustomerStore()
const route = useRoute()

onMounted(() => store.initialize(route.query.edit || null))
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header>
        <div class="eyebrow"><span></span> CUSTOMER MANAGEMENT</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Customers</h1>
        <p class="mt-1 text-sm text-surface-500">Manage customer records and review their order history.</p>
      </header>

      <Message v-if="store.notice" severity="success" :closable="false">{{ store.notice }}</Message>
      <Message v-if="store.error && store.rightPaneMode !== 'form'" severity="error" :closable="false">{{ store.error }}</Message>
      <CustomerFilter />

      <div class="grid grid-cols-1 items-start gap-5" :class="{ 'lg:grid-cols-2': store.rightPaneMode }">
        <CustomerTable />
        <CustomerForm v-if="store.rightPaneMode === 'form'" />
        <CustomerDetailPane v-else-if="store.rightPaneMode === 'detail'" />
      </div>
    </main>
  </AppShell>
</template>
