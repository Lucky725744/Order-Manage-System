<script setup>
import { useUserStore } from '@/stores/userStore'
import { getStatusMeta } from '@/utils/statusHelper'

const store = useUserStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div><h2 class="font-semibold text-surface-900 dark:text-surface-100">Users</h2><p class="mt-1 text-xs text-surface-500">{{ store.pagination.total }} {{ store.pagination.total === 1 ? 'account' : 'accounts' }}</p></div>
      <Button label="Create" @click="store.openCreateForm" />
    </header>
    <div class="min-w-0 overflow-x-auto">
  <DataTable
    v-model:selection="store.selectedUser"
    :value="store.users"
    :loading="store.loading"
    data-key="id"
    selection-mode="single"
    lazy
    paginator
    :rows="store.pagination.per_page"
    :first="(store.pagination.current_page - 1) * store.pagination.per_page"
    :total-records="store.pagination.total"
    :rows-per-page-options="[store.pagination.per_page]"
    paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink"
    striped-rows
    class="user-crud-table min-w-[34rem] overflow-hidden sm:min-w-0"
    @page="store.fetchUsers($event.page + 1)"
    @row-select="store.openEditForm($event.data)"
  >
    <template #empty>
      <div class="flex min-h-48 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-surface-500">
        <strong class="text-base text-surface-700 dark:text-surface-200">No users found</strong>
        <span>Change the filters or create a new user.</span>
      </div>
    </template>
    <Column header="User" style="min-width: 15rem">
      <template #body="{ data }">
        <div class="flex min-w-0 items-center gap-3">
          <Avatar :label="data.name.slice(0, 1).toUpperCase()" shape="circle" />
          <div class="min-w-0"><p class="truncate font-semibold text-surface-900 dark:text-surface-100">{{ data.name }}</p><p class="truncate text-xs text-surface-500">{{ data.email }}</p></div>
        </div>
      </template>
    </Column>
    <Column header="Role" header-class="hidden md:table-cell" body-class="hidden md:table-cell" style="min-width: 9rem">
      <template #body="{ data }"><span class="text-sm text-surface-600 dark:text-surface-300">{{ store.formatRoleNames(data) }}</span></template>
    </Column>
    <Column header="Status" style="min-width: 7rem">
      <template #body="{ data }">
        <div class="flex items-center gap-2" @click.stop>
          <Tag :value="getStatusMeta('entity', data.is_active).label" :severity="getStatusMeta('entity', data.is_active).severity" />
          <ToggleSwitch
            :model-value="data.is_active"
            :disabled="store.statusUpdatingIds.includes(data.id)"
            :aria-label="`Set ${data.name} ${data.is_active ? 'inactive' : 'active'}`"
            @click.stop
            @update:model-value="store.toggleUserStatus(data.id)"
          />
        </div>
      </template>
    </Column>
    <Column header="Joined" header-class="hidden lg:table-cell" body-class="hidden lg:table-cell" style="min-width: 8rem">
      <template #body="{ data }"><span class="text-sm text-surface-500">{{ store.formatDate(data.created_at, true) }}</span></template>
    </Column>
    <Column header="Actions" style="min-width: 9rem">
      <template #body="{ data }">
        <div class="flex items-center gap-1">
          <Button label="Edit" size="small" text @click.stop="store.openEditForm(data)" />
          <Button label="View" size="small" text @click.stop="store.openUserDetail(data)" />
          <Button label="Delete" size="small" severity="danger" text :disabled="!data.is_active" @click.stop="store.deleteUser(data.id)" />
        </div>
      </template>
    </Column>
  </DataTable>
    </div>
  </section>
</template>
