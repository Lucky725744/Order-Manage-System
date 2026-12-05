<script setup>
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useOrderStore } from '@/stores/orderStore'
import { showToast } from '@/utils/toast'
import OrderWizardForm from './Components/OrderWizardForm.vue'

const route = useRoute()
const store = useOrderStore()
const mode = computed(() => route.name === 'order-edit' ? 'edit' : 'create')

watch(
  () => [route.name, route.params.id],
  async ([routeName, orderId]) => {
    const formMode = routeName === 'order-edit' ? 'edit' : 'create'
    await store.initializeForm(formMode, orderId || null)
    if (formMode === 'edit' && store.currentOrder && !store.canEditOrder()) {
      showToast({ severity: 'warn', summary: 'Order cannot be edited', detail: 'Only draft and pending orders can be edited.' })
    }
  },
  { immediate: true },
)
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-5xl space-y-5">
      <header>
        <div class="eyebrow"><span></span> {{ mode === 'edit' ? 'UPDATE ORDER' : 'NEW ORDER' }}</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">{{ mode === 'edit' ? 'Edit order' : 'Create order' }}</h1>
        <p class="mt-1 text-sm text-surface-500">Complete each step to review and save the order.</p>
      </header>
      <div v-if="store.error && !store.currentOrder && mode === 'edit'" class="flex justify-end">
        <Button label="Back to orders" severity="secondary" outlined @click="$router.push({ name: 'orders' })" />
      </div>
      <div v-else-if="mode === 'edit' && store.currentOrder && !store.canEditOrder()" class="flex justify-end">
        <Button label="Back to orders" severity="secondary" outlined @click="$router.push({ name: 'orders' })" />
      </div>
      <OrderWizardForm v-else />
    </main>
  </AppShell>
</template>
