<script setup>
import { useCustomerStore } from '@/stores/customerStore'

const store = useCustomerStore()
</script>

<template>
  <form class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-[minmax(0,1fr)_12rem_auto]" @submit.prevent="store.applyFilters">
    <FloatLabel variant="on" class="w-full">
      <InputText id="customer-filter-search" v-model="store.filters.search" class="w-full" autocomplete="off" />
      <label for="customer-filter-search">Search name, email or phone</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="customer-filter-status" v-model="store.filters.status" :options="store.statusOptions" option-label="label" option-value="value" class="w-full" />
      <label for="customer-filter-status">Status</label>
    </FloatLabel>
    <div class="flex gap-2">
      <Button type="submit" label="Apply" class="flex-1 sm:flex-none" />
      <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 sm:flex-none" @click="store.resetFilters" />
    </div>
  </form>
</template>
