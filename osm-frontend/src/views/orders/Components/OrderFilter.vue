<script setup>
import { useOrderStore } from '@/stores/orderStore'

const store = useOrderStore()
</script>

<template>
  <form
    class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-2 xl:grid-cols-4"
    @submit.prevent="store.applyFilters"
  >
    <FloatLabel variant="on" class="w-full xl:col-span-2">
      <InputText id="order-filter-search" v-model="store.filters.search" class="w-full" autocomplete="off" />
      <label for="order-filter-search">Search order, customer, product or employee</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="order-filter-status" v-model="store.filters.status" :options="store.statusOptions" option-label="label" option-value="value" show-clear class="w-full" />
      <label for="order-filter-status">Status</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="order-filter-priority" v-model="store.filters.priority" :options="store.priorityOptions" option-label="label" option-value="value" show-clear class="w-full" />
      <label for="order-filter-priority">Priority</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="order-filter-customer" v-model="store.filters.customerId" :options="store.customers" option-label="name" option-value="id" show-clear filter class="w-full" />
      <label for="order-filter-customer">Customer</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="order-filter-assignee" v-model="store.filters.assigneeId" :options="store.assignees" option-label="name" option-value="id" show-clear filter class="w-full" />
      <label for="order-filter-assignee">Assigned employee</label>
    </FloatLabel>
   <div class="w-full">
      <FloatLabel variant="on" class="w-full">
        <DatePicker input-id="order-filter-date-from" v-model="store.filters.dateFrom" date-format="yy-mm-dd" update-model-type="string" show-icon icon-display="input" class="w-full" input-class="w-full" />
        <label for="order-filter-date-from">From date</label>
      </FloatLabel>
    </div>
    <div class="w-full">
      <FloatLabel variant="on" class="w-full">
        <DatePicker input-id="order-filter-date-to" v-model="store.filters.dateTo" date-format="yy-mm-dd" update-model-type="string" show-icon icon-display="input" class="w-full" input-class="w-full" />
        <label for="order-filter-date-to">To date</label>
      </FloatLabel>
    </div>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-4 xl:justify-end">
      <Button type="submit" label="Apply" class="flex-1 sm:flex-none" />
      <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 sm:flex-none" @click="store.resetFilters" />
    </div>
  </form>
</template>
