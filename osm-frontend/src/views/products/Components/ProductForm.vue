<script setup>
import { useProductStore } from '@/stores/productStore'

const store = useProductStore()
</script>

<template>
  <form
    class="min-w-0 rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900"
    @submit.prevent="store.saveProduct"
  >
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 class="font-semibold text-surface-900 dark:text-surface-100">
          {{ store.formMode === 'edit' ? 'Edit product' : 'Create product' }}
        </h2>
        <p class="mt-1 text-xs text-surface-500">Product details, price and inventory.</p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <Button type="submit" :label="store.saving ? 'Saving…' : 'Save'" :disabled="store.saving" />
        <Button type="button" label="×" severity="secondary" text rounded aria-label="Close form" @click="store.closeRightPane" />
      </div>
    </header>

    <Message v-if="store.error" severity="error" :closable="false" class="mx-4 mt-4 sm:mx-5">{{ store.error }}</Message>

    <div class="grid grid-cols-1 gap-5 p-4 sm:grid-cols-2 sm:p-5">
      <FloatLabel variant="on" class="w-full">
        <InputText id="product-name" v-model.trim="store.formData.name" class="w-full" maxlength="255" required />
        <label for="product-name">Product name</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="product-sku" v-model.trim="store.formData.sku" class="w-full" maxlength="255" required />
        <label for="product-sku">SKU</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full sm:col-span-2">
        <Textarea id="product-description" v-model.trim="store.formData.description" class="w-full" rows="3" auto-resize />
        <label for="product-description">Description</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="product-price" v-model="store.formData.unit_price" class="w-full" type="number" min="0" step="0.01" required />
        <label for="product-price">Unit price</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="product-currency" v-model.trim="store.formData.currency" class="w-full" maxlength="3" required />
        <label for="product-currency">Currency code</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText
          id="product-stock"
          v-model="store.formData.stock_quantity"
          class="w-full"
          type="number"
          min="0"
          step="0.001"
          required
          :disabled="store.formMode === 'edit' && !store.canAdjustInventory"
        />
        <label for="product-stock">Stock quantity</label>
      </FloatLabel>
      <p class="self-center text-xs leading-5 text-surface-500">
        {{ store.formMode === 'edit' && !store.canAdjustInventory
          ? 'Stock is managed through inventory adjustments.'
          : `Low stock is ${store.lowStockThreshold} units or fewer.` }}
      </p>
      <div class="flex items-center justify-between rounded-lg border border-surface-200 px-3 py-3 dark:border-surface-700 sm:col-span-2">
        <div>
          <p class="text-sm font-medium text-surface-800 dark:text-surface-100">Active product</p>
          <p class="mt-1 text-xs text-surface-500">Inactive products cannot be selected for new orders.</p>
        </div>
        <ToggleSwitch v-model="store.formData.is_active" aria-label="Active product" />
      </div>
    </div>
  </form>
</template>
