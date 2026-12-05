<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useOrderStore } from '@/stores/orderStore'
import OrderWizardForm from './Components/OrderWizardForm.vue'

const route = useRoute()
const store = useOrderStore()
const mode = route.name === 'order-edit' ? 'edit' : 'create'

onMounted(() => store.initializeForm(mode, route.params.id || null))
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-5xl space-y-5">
      <header>
        <div class="eyebrow"><span></span> {{ mode === 'edit' ? 'UPDATE ORDER' : 'NEW ORDER' }}</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">{{ mode === 'edit' ? 'Edit order' : 'Create order' }}</h1>
        <p class="mt-1 text-sm text-surface-500">Complete each step to review and save the order.</p>
      </header>
      <Message v-if="store.error && !store.currentOrder && mode === 'edit'" severity="error" :closable="false">
        <div class="flex flex-wrap items-center justify-between gap-3"><span>{{ store.error }}</span><Button label="Back to orders" size="small" text @click="$router.push({ name: 'orders' })" /></div>
      </Message>
      <Message v-else-if="mode === 'edit' && store.currentOrder && !store.canEditOrder()" severity="warn" :closable="false">Only draft and pending orders can be edited.</Message>
      <OrderWizardForm v-else />
    </main>
  </AppShell>
</template>
