<script setup>
import { useProductStore } from '@/stores/productStore'

const store = useProductStore()
</script>

<template>
  <form
    class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]"
    @submit.prevent="store.applyFilters"
  >
    <FloatLabel variant="on" class="w-full">
      <InputText id="product-filter-search" v-model="store.filters.search" class="w-full" autocomplete="off" />
      <label for="product-filter-search">Search product name or SKU</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="product-filter-status" v-model="store.filters.status" :options="store.statusOptions" option-label="label" option-value="value" class="w-full" />
      <label for="product-filter-status">Status</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="product-filter-stock" v-model="store.filters.stockStatus" :options="store.stockStatusOptions" option-label="label" option-value="value" class="w-full" />
      <label for="product-filter-stock">Stock level</label>
    </FloatLabel>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-1">
      <Button type="submit" label="Apply" class="flex-1 xl:flex-none" />
      <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 xl:flex-none" @click="store.resetFilters" />
    </div>
  </form>
</template>
