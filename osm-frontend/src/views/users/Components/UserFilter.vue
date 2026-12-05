<script setup>
defineProps({
  roles: { type: Array, default: () => [] },
  canFilterRole: { type: Boolean, default: false },
})

const emit = defineEmits(['apply', 'reset'])
const search = defineModel('search', { type: String, default: '' })
const role = defineModel('role', { default: null })
const status = defineModel('status', { default: null })

const statusOptions = [
  { label: 'All statuses', value: null },
  { label: 'Active', value: true },
  { label: 'Inactive', value: false },
]

function reset() {
  search.value = ''
  role.value = null
  status.value = null
  emit('reset')
}
</script>

<template>
  <form class="grid grid-cols-1 gap-3 rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:grid-cols-2 xl:grid-cols-4" @submit.prevent="emit('apply')">
    <FloatLabel variant="on" class="w-full">
      <InputText id="user-filter-search" v-model="search" class="w-full" autocomplete="off" />
      <label for="user-filter-search">Search name or email</label>
    </FloatLabel>
    <FloatLabel v-if="canFilterRole" variant="on" class="w-full">
      <Dropdown id="user-filter-role" v-model="role" :options="roles" option-label="name" option-value="id" show-clear class="w-full" />
      <label for="user-filter-role">Role</label>
    </FloatLabel>
    <FloatLabel variant="on" class="w-full">
      <Dropdown id="user-filter-status" v-model="status" :options="statusOptions" option-label="label" option-value="value" class="w-full" />
      <label for="user-filter-status">Status</label>
    </FloatLabel>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-1 xl:justify-end">
      <Button type="submit" label="Apply" class="flex-1 xl:flex-none" />
      <Button type="button" label="Reset" severity="secondary" outlined class="flex-1 xl:flex-none" @click="reset" />
    </div>
  </form>
</template>
