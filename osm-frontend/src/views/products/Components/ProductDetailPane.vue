<script setup>
import { useProductStore } from '@/stores/productStore'

const store = useProductStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 class="font-semibold text-surface-900 dark:text-surface-100">Product details</h2>
        <p class="mt-1 text-xs text-surface-500">Pricing, inventory and product metadata.</p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <Button v-if="store.canManageProducts" label="Edit" size="small" :disabled="!store.productDetail" @click="store.openEditForm(store.productDetail)" />
        <Button label="×" size="small" severity="secondary" text rounded aria-label="Close details" @click="store.closeRightPane" />
      </div>
    </header>

    <div v-if="store.detailLoading" class="animate-pulse space-y-5 p-5" aria-label="Loading product details">
      <div class="space-y-2"><div class="h-5 w-1/2 rounded bg-surface-200 dark:bg-surface-700"></div><div class="h-4 w-1/3 rounded bg-surface-200 dark:bg-surface-700"></div></div>
      <div class="grid grid-cols-2 gap-3"><div v-for="item in 4" :key="item" class="h-20 rounded-lg bg-surface-100 dark:bg-surface-800"></div></div>
      <div class="h-24 rounded-lg bg-surface-100 dark:bg-surface-800"></div>
    </div>

    <Message v-else-if="store.detailError" severity="error" :closable="false" class="m-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <span>{{ store.detailError }}</span>
        <Button label="Retry" size="small" text @click="store.fetchProductDetail(store.selectedProduct?.id)" />
      </div>
    </Message>

    <template v-else-if="store.productDetail">
      <div class="flex flex-col gap-3 border-b border-surface-200 p-5 dark:border-surface-700 sm:flex-row sm:items-start">
        <div class="min-w-0 flex-1">
          <p class="font-mono text-xs text-surface-500">{{ store.productDetail.sku }}</p>
          <h3 class="mt-1 break-words text-lg font-semibold text-surface-900 dark:text-surface-100">{{ store.productDetail.name }}</h3>
          <p class="mt-2 whitespace-pre-line text-sm leading-6 text-surface-600 dark:text-surface-300">{{ store.productDetail.description || 'No description provided.' }}</p>
        </div>
        <Tag :value="store.productDetail.is_active ? 'Active' : 'Inactive'" :severity="store.productDetail.is_active ? 'success' : 'secondary'" />
      </div>

      <dl class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-2 sm:p-5">
        <div class="rounded-lg border border-surface-200 p-3 dark:border-surface-700">
          <dt class="text-xs text-surface-500">Unit price</dt>
          <dd class="mt-2 text-lg font-semibold text-surface-900 dark:text-surface-100">{{ store.formatCurrency(store.productDetail.unit_price, store.productDetail.currency || 'USD') }}</dd>
        </div>
        <div class="rounded-lg border border-surface-200 p-3 dark:border-surface-700">
          <dt class="text-xs text-surface-500">Stock quantity</dt>
          <dd class="mt-2 flex flex-wrap items-center gap-2 text-lg font-semibold text-surface-900 dark:text-surface-100">
            {{ Number(store.productDetail.stock_quantity || 0).toLocaleString() }}
            <Tag :value="store.stockStatus(store.productDetail.stock_quantity)" :severity="store.stockSeverity(store.productDetail.stock_quantity)" />
          </dd>
        </div>
      </dl>

      <dl class="grid grid-cols-1 gap-4 border-t border-surface-200 p-4 text-sm dark:border-surface-700 sm:grid-cols-2 sm:p-5">
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Product ID</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.productDetail.id }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Currency</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.productDetail.currency || 'USD' }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Created</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatDate(store.productDetail.created_at) }}</dd></div>
        <div><dt class="text-xs font-medium uppercase tracking-wide text-surface-500">Last updated</dt><dd class="mt-1 text-surface-800 dark:text-surface-200">{{ store.formatDate(store.productDetail.updated_at) }}</dd></div>
      </dl>
    </template>
  </section>
</template>
