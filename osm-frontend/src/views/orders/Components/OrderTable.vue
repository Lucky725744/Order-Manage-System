<script setup>
import AppDataTable from '@/components/AppDataTable.vue'
import { useOrderStore } from '@/stores/orderStore'

const store = useOrderStore()
</script>

<template>
  <section class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900" aria-labelledby="orders-table-title">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 id="orders-table-title" class="font-semibold text-surface-900 dark:text-surface-100">Orders</h2>
        <p class="mt-1 text-xs text-surface-500">{{ store.pagination.total }} {{ store.pagination.total === 1 ? 'order' : 'orders' }}</p>
      </div>
    </header>

    <div v-if="store.loading" class="space-y-3 p-4 sm:p-5" aria-label="Loading orders" aria-busy="true">
      <div v-for="row in 7" :key="row" class="flex animate-pulse items-center gap-4 rounded-lg border border-surface-100 p-4 dark:border-surface-800">
        <span class="h-4 w-20 rounded bg-surface-200 dark:bg-surface-700"></span>
        <span class="h-4 flex-1 rounded bg-surface-200 dark:bg-surface-700"></span>
        <span class="hidden h-4 w-24 rounded bg-surface-200 dark:bg-surface-700 sm:block"></span>
        <span class="h-7 w-20 rounded bg-surface-200 dark:bg-surface-700"></span>
      </div>
    </div>

    <div v-else-if="store.listError" class="flex min-h-48 items-center justify-center">
      <Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchOrders()" />
    </div>

    <div v-else class="min-w-0 overflow-x-auto">
      <AppDataTable
        :value="store.orders"
        data-key="id"
        lazy
        paginator
        :first="(store.pagination.currentPage - 1) * store.pagination.perPage"
        :rows="store.pagination.perPage"
        :total-records="store.pagination.total"
        :sort-field="store.filters.sortBy"
        :sort-order="store.filters.sortDir === 'asc' ? 1 : -1"
        
        striped-rows
        class="orders-data-table overflow-hidden"
        @page="store.changePage($event.page + 1, $event.rows)"
        @sort="store.setSorting($event.sortField, $event.sortOrder)"
      >
        <template #empty>
          <div class="flex min-h-48 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-surface-500">
            <strong class="text-base text-surface-700 dark:text-surface-200">No orders found</strong>
            <span>Adjust the filters or create a new order.</span>
          </div>
        </template>

        <Column field="order_number" header="Order" style="min-width: 10rem">
          <template #body="{ data: order }">
            <RouterLink :to="{ name: 'order-detail', params: { id: order.id } }" class="font-mono text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300" @click.stop>
              {{ order.order_number }}
            </RouterLink>
          </template>
        </Column>
        <Column field="customer_id" header="Customer" sortable style="min-width: 12rem">
          <template #body="{ data: order }">
            <div class="min-w-0">
              <p class="truncate font-medium text-surface-800 dark:text-surface-200">{{ store.customerName(order) }}</p>
              <p class="truncate text-xs text-surface-500">{{ order.customer?.email || '—' }}</p>
            </div>
          </template>
        </Column>
        <Column field="status" header="Status" sortable style="min-width: 8rem">
          <template #body="{ data: order }"><Tag :value="store.statusMeta(order.status).label" :severity="store.statusMeta(order.status).severity" /></template>
        </Column>
        <Column field="priority" header="Priority" sortable style="min-width: 7rem">
          <template #body="{ data: order }"><Tag :value="store.priorityMeta(order.priority).label" :severity="store.priorityMeta(order.priority).severity" /></template>
        </Column>
        <Column header="Assigned to" style="min-width: 10rem">
          <template #body="{ data: order }"><span class="text-sm text-surface-600 dark:text-surface-300">{{ order.assignedTo?.name || 'Unassigned' }}</span></template>
        </Column>
        <Column field="total_amount" header="Total" sortable style="min-width: 8rem">
          <template #body="{ data: order }"><span class="font-medium text-surface-800 dark:text-surface-200">{{ store.formatCurrency(order.total_amount) }}</span></template>
        </Column>
        <Column field="order_date" header="Order date" sortable style="min-width: 10rem">
          <template #body="{ data: order }"><span class="text-sm text-surface-500">{{ store.formatDate(order.order_date, true) }}</span></template>
        </Column>
        <Column field="created_at" header="Created at" sortable style="min-width: 10rem">
          <template #body="{ data: order }"><span class="text-sm text-surface-500">{{ store.formatDate(order.created_at, true) }}</span></template>
        </Column>
        <Column header="Actions" style="min-width: 11rem">
          <template #body="{ data: order }">
            <div class="flex items-center gap-1">
              <RouterLink :to="{ name: 'order-detail', params: { id: order.id } }" class="rounded px-2 py-1 text-sm text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-surface-800" @click.stop>View</RouterLink>
              <RouterLink v-if="store.canEditOrder(order)" :to="{ name: 'order-edit', params: { id: order.id } }" class="rounded px-2 py-1 text-sm text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-surface-800" @click.stop>Edit</RouterLink>
              <Button v-if="store.canDeleteOrder(order)" label="Delete" size="small" severity="danger" text @click.stop="store.deleteOrder(order.id)" />
            </div>
          </template>
        </Column>
      </AppDataTable>
    </div>
  </section>
</template>

<style scoped>
.orders-data-table :deep(.p-datatable-thead > tr > th) {
  background: transparent !important;
  color: #64748b !important;
  border-color: #e2e8f0 !important;
}

:global(html.app-dark) .orders-data-table :deep(.p-datatable-thead > tr > th) {
  background: transparent !important;
  color: #94a3b8 !important;
  border-color: #334155 !important;
}
</style>
