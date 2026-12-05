<script setup>
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useProductStore } from '@/stores/productStore'
import { useStoreToasts } from '@/composables/useStoreToasts'
import { getStatusMeta } from '@/utils/statusHelper'

const route = useRoute()
const store = useProductStore()
useStoreToasts(store, [{ key: 'detailError', summary: 'Product details could not be loaded' }])

onMounted(() => store.fetchProductDetail(route.params.id))
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-5xl space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="eyebrow"><span></span> PRODUCT PROFILE</div>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-surface-100">Product details</h1>
        </div>
        <div class="flex gap-2">
          <Button label="Back to products" severity="secondary" outlined @click="$router.push({ name: 'products' })" />
          <RouterLink
            v-if="store.canManageProducts && store.productDetail"
            :to="{ name: 'products', query: { edit: store.productDetail.id } }"
            class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
          >Edit</RouterLink>
        </div>
      </header>

      <section v-if="store.detailLoading" class="animate-pulse space-y-4 rounded-xl border border-surface-200 bg-surface-0 p-6 dark:border-surface-700 dark:bg-surface-900" aria-label="Loading product">
        <div class="h-5 w-1/3 rounded bg-surface-200 dark:bg-surface-700"></div>
        <div class="h-4 w-1/2 rounded bg-surface-200 dark:bg-surface-700"></div>
        <div class="h-32 rounded bg-surface-100 dark:bg-surface-800"></div>
      </section>

      <div v-else-if="store.detailError" class="flex justify-end"><Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchProductDetail(route.params.id)" /></div>

      <section v-else-if="store.productDetail" class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
        <header class="flex flex-col gap-4 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-start">
          <div class="min-w-0 flex-1">
            <p class="font-mono text-sm text-surface-500">{{ store.productDetail.sku }}</p>
            <h2 class="mt-1 text-xl font-semibold text-surface-900 dark:text-surface-100">{{ store.productDetail.name }}</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-surface-600 dark:text-surface-300">{{ store.productDetail.description || 'No description provided.' }}</p>
          </div>
          <Tag :value="getStatusMeta('entity', store.productDetail.is_active).label" :severity="getStatusMeta('entity', store.productDetail.is_active).severity" />
        </header>

        <dl class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2">
          <div class="rounded-lg border border-surface-200 p-4 dark:border-surface-700">
            <dt class="text-xs text-surface-500">Unit price</dt>
            <dd class="mt-2 text-xl font-semibold text-surface-900 dark:text-surface-100">{{ store.formatCurrency(store.productDetail.unit_price) }}</dd>
          </div>
          <div class="rounded-lg border border-surface-200 p-4 dark:border-surface-700">
            <dt class="text-xs text-surface-500">Stock level</dt>
            <dd class="mt-2 flex flex-wrap items-center gap-2 text-xl font-semibold text-surface-900 dark:text-surface-100">
              {{ Number(store.productDetail.stock_quantity || 0).toLocaleString() }}
              <Tag :value="store.stockStatus(store.productDetail.stock_quantity)" :severity="store.stockSeverity(store.productDetail.stock_quantity)" />
            </dd>
          </div>
          <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Created</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ store.formatDate(store.productDetail.created_at) }}</dd></div>
          <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Last updated</dt><dd class="mt-1 text-sm text-surface-800 dark:text-surface-200">{{ store.formatDate(store.productDetail.updated_at) }}</dd></div>
        </dl>
      </section>
    </main>
  </AppShell>
</template>
