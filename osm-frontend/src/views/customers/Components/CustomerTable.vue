<script setup>
import AppDataTable from '@/components/AppDataTable.vue'
import { useCustomerStore } from '@/stores/customerStore'
import { useStoreToasts } from '@/composables/useStoreToasts'

const store = useCustomerStore()
useStoreToasts(store, [{ key: 'listError', summary: 'Customers could not be loaded' }])
</script>

<template>
  <section
    class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900"
    aria-labelledby="customers-table-title"
  >
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 id="customers-table-title" class="font-semibold text-surface-900 dark:text-surface-100">Customers</h2>
        <p class="mt-1 text-xs text-surface-500 dark:text-surface-400">
          {{ store.pagination.total }}
          {{ store.pagination.total === 1 ? 'customer' : 'customers' }}
        </p>
      </div>
      <Button v-if="store.canManageCustomers" label="Create" @click="store.openCreateForm" />
    </header>

    <div v-if="store.loading" class="space-y-3 p-4 sm:p-5" aria-label="Loading customers" aria-busy="true">
      <div
        v-for="row in 6"
        :key="row"
        class="flex animate-pulse items-center gap-4 rounded-lg border border-surface-100 p-4 dark:border-surface-800"
      >
        <span class="size-10 shrink-0 rounded-full bg-surface-200 dark:bg-surface-700"></span>
        <span class="h-4 flex-1 rounded bg-surface-200 dark:bg-surface-700"></span>
        <span class="hidden h-4 w-24 rounded bg-surface-200 dark:bg-surface-700 sm:block"></span>
        <span class="h-7 w-20 rounded bg-surface-200 dark:bg-surface-700"></span>
      </div>
    </div>

    <div v-else-if="store.listError" class="flex min-h-48 items-center justify-center">
      <Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchCustomers" />
    </div>

    <div v-else class="min-w-0 overflow-x-auto">
      <AppDataTable
        v-model:selection="store.selectedCustomer"
        :value="store.customers"
        data-key="id"
        selection-mode="single"
        lazy
        paginator
        :first="(store.pagination.currentPage - 1) * store.pagination.perPage"
        :rows="store.pagination.perPage"
        :total-records="store.pagination.total"
        :sort-field="store.filters.sortBy"
        :sort-order="store.filters.sortDir === 'asc' ? 1 : -1"
        
        striped-rows
        class="overflow-hidden"
        @page="store.changePage($event.page + 1, $event.rows)"
        @sort="store.setSorting($event.sortField, $event.sortOrder)"
        @row-select="store.selectCustomerRow($event.data)"
      >
        <template #empty>
          <div class="flex min-h-48 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-surface-500 dark:text-surface-400">
            <strong class="text-base text-surface-700 dark:text-surface-200">No customers found</strong>
            <span>Adjust the filters or create a customer record.</span>
          </div>
        </template>

        <Column field="name" header="Customer" sortable style="min-width: 14rem">
          <template #body="{ data: customer }">
            <div class="flex min-w-0 items-center gap-3">
              <Avatar :label="customer.name?.slice(0, 1).toUpperCase() || 'C'" shape="circle" />
              <div class="min-w-0">
                <p class="truncate font-semibold text-surface-900 dark:text-surface-100">{{ customer.name }}</p>
                <p class="truncate text-xs text-surface-500 dark:text-surface-400">
                  {{ customer.email || customer.mobile || 'No contact details' }}
                </p>
              </div>
            </div>
          </template>
        </Column>

        <Column
          field="customer_number"
          header="Customer #"
          sortable
          header-class="hidden md:table-cell"
          body-class="hidden md:table-cell"
          style="min-width: 9rem"
        >
          <template #body="{ data: customer }">
            <span class="text-sm text-surface-600 dark:text-surface-300">{{ customer.customer_number }}</span>
          </template>
        </Column>

        <Column header="Status" style="min-width: 9rem" v-if="store.canManageCustomers">
          <template #body="{ data: customer }">
            <div class="flex items-center gap-2" @click.stop>
              <ToggleSwitch
                v-if="store.canManageCustomers"
                :model-value="customer.is_active"
                :disabled="store.statusUpdatingIds.includes(customer.id)"
                :aria-label="`Set ${customer.name} ${customer.is_active ? 'inactive' : 'active'}`"
                @click.stop
                @update:model-value="store.toggleCustomerStatus(customer.id)"
              />
            </div>
          </template>
        </Column>

        <Column
          field="created_at"
          header="Added"
          sortable
          header-class="hidden lg:table-cell"
          body-class="hidden lg:table-cell"
          style="min-width: 8rem"
        >
          <template #body="{ data: customer }">
            <span class="text-sm text-surface-500 dark:text-surface-400">{{ store.formatDate(customer.created_at, true) }}</span>
          </template>
        </Column>

        <Column header="Actions" style="min-width: 12rem">
          <template #body="{ data: customer }">
            <div class="flex flex-wrap items-center gap-1" @click.stop>
              <Button label="View" size="small" text @click.stop="store.openCustomerDetail(customer)" />
              <Button
                v-if="store.canManageCustomers"
                label="Edit"
                size="small"
                text
                @click.stop="store.openEditForm(customer)"
              />
              <Button
                v-if="store.canManageCustomers"
                label="Delete"
                size="small"
                severity="danger"
                text
                @click.stop="store.deleteCustomer(customer.id)"
              />
            </div>
          </template>
        </Column>
      </AppDataTable>
    </div>
  </section>
</template>
