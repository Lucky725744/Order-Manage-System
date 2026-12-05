<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useProductStore } from '@/stores/productStore'
import { useStoreToasts } from '@/composables/useStoreToasts'
import ProductDetailPane from './Components/ProductDetailPane.vue'
import ProductFilter from './Components/ProductFilter.vue'
import ProductForm from './Components/ProductForm.vue'
import ProductTable from './Components/ProductTable.vue'

const store = useProductStore()
useStoreToasts(store, [
  { key: 'error', summary: 'Product request failed' },
  { key: 'notice', severity: 'success', summary: 'Product updated' },
  { key: 'detailError', summary: 'Product details could not be loaded' },
])
const route = useRoute()

onMounted(() => store.initialize(route.query.edit || null))
</script>

<template>
  <AppShell>
    <main class="space-y-5">
      <header>
        <div class="eyebrow"><span></span> CATALOG MANAGEMENT</div>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Products</h1>
        <p class="mt-1 text-sm text-surface-500">Manage product details, pricing and available stock.</p>
      </header>

      <ProductFilter />

      <div class="grid grid-cols-1 items-start gap-5" :class="{ 'lg:grid-cols-2': store.rightPaneMode }">
        <ProductTable />
        <ProductForm v-if="store.rightPaneMode === 'form'" />
        <ProductDetailPane v-else-if="store.rightPaneMode === 'detail'" />
      </div>
    </main>
  </AppShell>
</template>
