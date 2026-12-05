<script setup>
import { useUserStore } from '@/stores/userStore'

const store = useUserStore()
</script>

<template>
  <form class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-2 xl:grid-cols-4" @submit.prevent="store.applyFilters">
    <FloatLabel variant="on" class="w-full">
      <InputText id="user-filter-search" v-model="store.filters.search" class="w-full" autocomplete="off" />
      <label for="user-filter-search">Search name or email</label>
    </FloatLabel>
    <FloatLabel v-if="store.canAssignRoles" variant="on" class="w-full">
      <Dropdown id="user-filter-role" v-model="store.filters.role" :options="store.roles" option-label="name" option-value="id" show-clear class="w-full" />
      <label for="user-filter-role">Role</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="user-filter-status" v-model="store.filters.status" :options="store.statusOptions" option-label="label" option-value="value" class="w-full" />
      <label for="user-filter-status">Status</label>
    </FloatLabel>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-1 xl:justify-end">
      <Button type="submit" label="Apply" class="flex-1 xl:flex-none" />
      <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 xl:flex-none" @click="store.resetFilters" />
    </div>
  </form>
</template>
