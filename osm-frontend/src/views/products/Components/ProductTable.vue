<script setup>
import AppDataTable from '@/components/AppDataTable.vue'
import { useProductStore } from '@/stores/productStore'
import { useStoreToasts } from '@/composables/useStoreToasts'

const store = useProductStore()
useStoreToasts(store, [{ key: 'listError', summary: 'Products could not be loaded' }])
</script>

<template>
  <section
    class="min-w-0 overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900"
    aria-labelledby="products-table-title"
  >
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 id="products-table-title" class="font-semibold text-surface-900 dark:text-surface-100">Products</h2>
        <p class="mt-1 text-xs text-surface-500">
          {{ store.pagination.total }} {{ store.pagination.total === 1 ? 'product' : 'products' }}
        </p>
      </div>
      <Button v-if="store.canManageProducts" label="Create" @click="store.openCreateForm" />
    </header>

    <div v-if="store.loading" class="space-y-3 p-4 sm:p-5" aria-label="Loading products" aria-busy="true">
      <div
        v-for="row in 6"
        :key="row"
        class="flex animate-pulse items-center gap-4 rounded-lg border border-surface-100 p-4 dark:border-surface-800"
      >
        <span class="h-4 w-20 rounded bg-surface-200 dark:bg-surface-700"></span>
        <span class="h-4 flex-1 rounded bg-surface-200 dark:bg-surface-700"></span>
        <span class="hidden h-4 w-24 rounded bg-surface-200 dark:bg-surface-700 sm:block"></span>
        <span class="h-7 w-20 rounded bg-surface-200 dark:bg-surface-700"></span>
      </div>
    </div>

    <div v-else-if="store.listError" class="flex min-h-48 items-center justify-center">
      <Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchProducts" />
    </div>

    <div v-else class="min-w-0 overflow-x-auto">
      <AppDataTable
        v-model:selection="store.selectedProduct"
        :value="store.products"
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
        @row-select="store.selectProductRow($event.data)"
      >
        <template #empty>
          <div class="flex min-h-48 flex-col items-center justify-center gap-2 px-4 text-center text-sm text-surface-500">
            <strong class="text-base text-surface-700 dark:text-surface-200">No products found</strong>
            <span>Adjust the filters or create a product record.</span>
          </div>
        </template>

        <Column field="sku" header="SKU" sortable style="min-width: 9rem">
          <template #body="{ data: product }">
            <span class="font-mono text-sm text-surface-600 dark:text-surface-300">{{ product.sku }}</span>
          </template>
        </Column>

        <Column field="name" header="Product" sortable style="min-width: 13rem">
          <template #body="{ data: product }">
            <div class="min-w-0">
              <p class="truncate font-semibold text-surface-900 dark:text-surface-100">{{ product.name }}</p>
              <p class="truncate text-xs text-surface-500">{{ product.description || 'No description' }}</p>
            </div>
          </template>
        </Column>

        <Column field="unit_price" header="Price" sortable style="min-width: 8rem">
          <template #body="{ data: product }">
            <span class="text-sm font-medium text-surface-700 dark:text-surface-200">
              {{ store.formatCurrency(product.unit_price) }}
            </span>
          </template>
        </Column>

        <Column field="stock_quantity" header="Stock" sortable style="min-width: 9rem">
          <template #body="{ data: product }">
            <div class="flex flex-col items-start gap-1">
              <span class="text-sm tabular-nums text-surface-700 dark:text-surface-200">{{ Number(product.stock_quantity || 0).toLocaleString() }}</span>
              <Tag :value="store.stockStatus(product.stock_quantity)" :severity="store.stockSeverity(product.stock_quantity)" />
            </div>
          </template>
        </Column>

        <Column header="Status" style="min-width: 8rem" v-if="store.canManageProducts">
          <template #body="{ data: product }">
            <div class="flex items-center gap-2" @click.stop>
              <ToggleSwitch
                v-if="store.canManageProducts"
                :model-value="product.is_active"
                :disabled="store.statusUpdatingIds.includes(product.id)"
                :aria-label="`Set ${product.name} ${product.is_active ? 'inactive' : 'active'}`"
                @click.stop
                @update:model-value="store.toggleProductStatus(product.id)"
              />
            </div>
          </template>
        </Column>

        <Column header="Actions" style="min-width: 18rem">
          <template #body="{ data: product }">
            <div class="flex flex-wrap items-center gap-1" @click.stop>
              <Button label="View" size="small" text @click.stop="store.openProductDetail(product)" />
              <Button
                v-if="store.canManageProducts"
                label="Edit"
                size="small"
                text
                @click.stop="store.openEditForm(product)"
              />
              <Button
                v-if="store.canManageProducts"
                label="Delete"
                size="small"
                severity="danger"
                text
                @click.stop="store.deleteProduct(product.id)"
              />
            </div>
          </template>
        </Column>
      </AppDataTable>
    </div>
  </section>
</template>
