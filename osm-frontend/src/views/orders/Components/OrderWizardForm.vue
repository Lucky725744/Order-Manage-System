<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useOrderStore } from '@/stores/orderStore'

const router = useRouter()
const store = useOrderStore()
const minOrderDate = computed(() => {
  const [year, month, day] = store.minimumOrderDate.split('-').map(Number)
  return new Date(year, month - 1, day)
})
const steps = ['Customer', 'Products', 'Pricing', 'Assignment', 'Review']
const stepTitles = ['Select customer', 'Choose products', 'Review pricing', 'Assignment and schedule', 'Review order']

async function submitOrder() {
  if (store.wizardStep < steps.length - 1) {
    store.nextStep()
    return
  }
  const order = await store.submitWizard()
  if (order) router.push({ name: 'order-detail', params: { id: order.id } })
}

</script>

<template>
  <section class="overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-6">
      <div>
        <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ stepTitles[store.wizardStep] }}</h2>
        <p class="mt-1 text-sm text-surface-500 dark:text-slate-400">{{ steps[store.wizardStep] }} · Step {{ store.wizardStep + 1 }} of {{ steps.length }}</p>
      </div>
      <Button label="Cancel" severity="secondary" outlined @click="router.push({ name: 'orders' })" />
    </header>

    <nav class="grid grid-cols-5 gap-1 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-6" aria-label="Order form progress">
      <div v-for="(step, index) in steps" :key="step" class="flex min-w-0 flex-col gap-2" :aria-current="index === store.wizardStep ? 'step' : undefined">
        <span class="h-1 rounded-full" :class="index <= store.wizardStep ? 'bg-emerald-500' : 'bg-surface-200 dark:bg-surface-700'"></span>
        <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
          <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full text-[10px] font-semibold" :class="index <= store.wizardStep ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-surface-100 text-surface-500 dark:bg-surface-800 dark:text-slate-400'">{{ index + 1 }}</span>
          <span class="truncate text-[10px] font-medium sm:text-xs" :class="index === store.wizardStep ? 'text-slate-900 dark:text-slate-100' : 'text-surface-500 dark:text-slate-400'">{{ step }}</span>
        </div>
      </div>
    </nav>

    <div v-if="store.referencesLoading || store.detailLoading" class="animate-pulse space-y-4 p-5" aria-label="Loading order form options">
      <div class="h-12 rounded-lg bg-surface-100 dark:bg-surface-800"></div>
      <div class="h-12 rounded-lg bg-surface-100 dark:bg-surface-800"></div>
      <div class="h-32 rounded-lg bg-surface-100 dark:bg-surface-800"></div>
    </div>

    <div v-else-if="store.referencesError && !store.customers.length" class="flex justify-end p-5">
      <Button label="Retry" size="small" severity="secondary" outlined @click="store.fetchFormOptions" />
    </div>

    <form v-else class="space-y-5 p-4 sm:p-6" @submit.prevent="submitOrder">
      <div v-if="store.referencesError" class="flex justify-end">
        <Button label="Retry loading options" size="small" severity="secondary" outlined @click="store.fetchFormOptions" />
      </div>

      <section v-if="store.wizardStep === 0" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <FloatLabel variant="on" class="w-full">
          <Dropdown id="order-customer" v-model="store.formData.customer_id" :options="store.customers" option-label="name" option-value="id" filter class="w-full" @filter="store.searchOptions('customers', $event.value)" />
          <label for="order-customer">Customer</label>
        </FloatLabel>
        <Button v-if="store.optionHasMore.customers" label="Load more customers" text size="small" @click="store.loadMoreOptions('customers')" />
        <div v-if="store.formMode === 'edit'" class="rounded-lg bg-surface-50 p-4 text-sm text-surface-600 dark:bg-surface-800 dark:text-surface-300 sm:col-span-2">
          Editing is available for draft and pending orders. Existing order lines are shown in the next step.
        </div>
      </section>

      <section v-else-if="store.wizardStep === 1" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div><h3 class="font-semibold text-surface-900 dark:text-slate-100">Order items</h3><p class="mt-1 text-xs text-surface-500">Prices are shown in {{ store.currencyCode }}.</p></div>
          <Button v-if="store.formMode === 'create'" label="Add product" size="small" severity="secondary" outlined @click="store.addLineItem" />
        </div>

        <div class="space-y-3">
          <div v-for="(item, index) in store.formData.items" :key="index" class="grid grid-cols-1 items-start gap-3 rounded-lg border border-surface-200 p-3 dark:border-surface-700 sm:grid-cols-[minmax(0,1fr)_6rem_7rem_7rem_auto] sm:items-center">
            <FloatLabel variant="on" class="w-full">
              <Dropdown :id="`order-product-${index}`" :model-value="item.product_id" :options="store.products" option-label="name" option-value="id" filter class="w-full" @filter="store.searchOptions('products', $event.value)" @update:model-value="store.setLineProduct(index, $event)" />
              <label :for="`order-product-${index}`">Product</label>
            </FloatLabel>
            <Button v-if="store.optionHasMore.products" label="Load more products" text size="small" @click="store.loadMoreOptions('products')" />
            <FloatLabel variant="on" class="w-full">
              <InputText :id="`order-quantity-${index}`" :model-value="item.quantity" class="w-full" type="number" min="1" step="1" @update:model-value="store.setLineQuantity(index, $event)" />
              <label :for="`order-quantity-${index}`">Quantity</label>
            </FloatLabel>
            <div class="rounded-md bg-surface-50 px-3 py-2 dark:bg-surface-800">
              <p class="text-[10px] uppercase text-surface-500">Unit price</p>
              <p class="mt-1 text-sm font-medium text-surface-800 dark:text-slate-100">{{ store.formatCurrency(store.lineItems[index]?.unitPrice) }}</p>
            </div>
            <div class="rounded-md bg-surface-50 px-3 py-2 dark:bg-surface-800">
              <p class="text-[10px] uppercase text-surface-500">Line total</p>
              <p class="mt-1 text-sm font-semibold text-surface-800 dark:text-slate-100">{{ store.formatCurrency(store.lineItems[index]?.lineTotal) }}</p>
            </div>
            <Button label="Remove" severity="danger" text size="small" :disabled="store.formData.items.length === 1" @click="store.removeLineItem(index)" />
          </div>
        </div>
      </section>

      <section v-else-if="store.wizardStep === 2" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="space-y-4">
          <h3 class="font-semibold text-surface-900 dark:text-slate-100">Pricing</h3>
          <FloatLabel variant="on" class="w-full">
            <InputText id="order-discount" v-model="store.formData.discount_amount" class="w-full" type="number" min="0" :max="store.subtotal" step="0.01" />
            <label for="order-discount">Discount amount</label>
          </FloatLabel>
          <FloatLabel variant="on" class="w-full">
            <InputText id="order-tax-rate" v-model="store.formData.tax_rate" class="w-full" type="number" min="0" max="100" step="0.0001" />
            <label for="order-tax-rate">Tax rate (%)</label>
          </FloatLabel>
          <p class="text-xs leading-5 text-surface-500">The API recalculates totals from current product prices, discount, and the configured tax rate.</p>
        </div>
        <dl class="space-y-3 rounded-lg bg-surface-50 p-4 dark:bg-surface-800">
          <div class="flex justify-between gap-3 text-sm"><dt class="text-surface-500">Subtotal</dt><dd class="font-medium">{{ store.formatCurrency(store.subtotal) }}</dd></div>
          <div class="flex justify-between gap-3 text-sm"><dt class="text-surface-500">Discount</dt><dd class="font-medium">−{{ store.formatCurrency(store.discountTotal) }}</dd></div>
          <div class="flex justify-between gap-3 text-sm"><dt class="text-surface-500">Tax</dt><dd class="font-medium">{{ store.formatCurrency(store.taxTotal) }}</dd></div>
          <div class="flex justify-between gap-3 border-t border-surface-200 pt-3 text-base dark:border-surface-700"><dt class="font-semibold">Grand total</dt><dd class="font-semibold">{{ store.formatCurrency(store.grandTotal) }}</dd></div>
        </dl>
      </section>

      <section v-else-if="store.wizardStep === 3" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <FloatLabel v-if="store.canAssign" variant="on" class="w-full">
          <Dropdown id="order-assignee" v-model="store.formData.assigned_to" :options="store.assignees" option-label="name" option-value="id" show-clear filter class="w-full" @filter="store.searchOptions('assignees', $event.value)" />
          <label for="order-assignee">Assigned employee</label>
        </FloatLabel>
        <Button v-if="store.canAssign && store.optionHasMore.assignees" label="Load more employees" text size="small" @click="store.loadMoreOptions('assignees')" />
        <FloatLabel variant="on" class="w-full">
          <Dropdown id="order-priority" v-model="store.formData.priority" :options="store.priorityOptions" option-label="label" option-value="value" class="w-full" />
          <label for="order-priority">Priority</label>
        </FloatLabel>
        <FloatLabel variant="on" class="w-full">
          <DatePicker input-id="order-date" v-model="store.formData.order_date" :min-date="store.formMode === 'create' ? minOrderDate : undefined" date-format="yy-mm-dd" update-model-type="string" show-icon icon-display="input" class="w-full" input-class="w-full" />
          <label for="order-date">Order date</label>
        </FloatLabel>
        <FloatLabel v-if="store.formMode === 'create' && store.canAddNotes" variant="on" class="w-full sm:col-span-2">
          <Textarea id="order-initial-note" v-model.trim="store.formData.notes" class="w-full" rows="3" auto-resize />
          <label for="order-initial-note">Initial note (optional)</label>
        </FloatLabel>
        <p v-else-if="store.formMode === 'create'" class="rounded-lg bg-surface-50 p-4 text-xs leading-5 text-surface-500 dark:bg-surface-800 sm:col-span-2">Your role does not have permission to add order notes.</p>
        <p v-else class="rounded-lg bg-surface-50 p-4 text-xs leading-5 text-surface-500 dark:bg-surface-800 sm:col-span-2">Add or review order notes from the order details page.</p>
      </section>

      <section v-else class="space-y-4">
        <h3 class="font-semibold text-surface-900 dark:text-slate-100">Review order</h3>
        <div class="overflow-x-auto rounded-lg border border-surface-200 dark:border-surface-700">
          <table class="w-full min-w-[35rem] text-left text-sm">
            <thead class="bg-surface-50 text-xs uppercase text-surface-500 dark:bg-surface-800"><tr><th class="px-3 py-3">Product</th><th class="px-3 py-3">SKU</th><th class="px-3 py-3 text-right">Qty</th><th class="px-3 py-3 text-right">Unit price</th><th class="px-3 py-3 text-right">Line total</th></tr></thead>
            <tbody><tr v-for="(item, index) in store.lineItems" :key="index" class="border-t border-surface-100 dark:border-surface-800"><td class="px-3 py-3 font-medium">{{ item.name }}</td><td class="px-3 py-3 font-mono text-xs">{{ item.sku }}</td><td class="px-3 py-3 text-right">{{ item.quantity }}</td><td class="px-3 py-3 text-right">{{ store.formatCurrency(item.unitPrice) }}</td><td class="px-3 py-3 text-right">{{ store.formatCurrency(item.lineTotal) }}</td></tr></tbody>
          </table>
        </div>
        <dl class="grid grid-cols-1 gap-4 rounded-lg bg-surface-50 p-4 text-sm dark:bg-surface-800 sm:grid-cols-2">
          <div><dt class="text-xs text-surface-500">Order number</dt><dd class="mt-1 font-medium">{{ store.currentOrder?.order_number || 'Assigned after creation' }}</dd></div>
          <div><dt class="text-xs text-surface-500">Customer</dt><dd class="mt-1 font-medium">{{ store.customerNameById(store.formData.customer_id) }}</dd></div>
          <div><dt class="text-xs text-surface-500">Priority</dt><dd class="mt-1 font-medium">{{ store.priorityMeta(store.formData.priority).label }}</dd></div>
          <div><dt class="text-xs text-surface-500">Order date</dt><dd class="mt-1 font-medium">{{ store.formData.order_date }}</dd></div>
          <div><dt class="text-xs text-surface-500">Items</dt><dd class="mt-1 font-medium">{{ store.formData.items.length }}</dd></div>
          <div><dt class="text-xs text-surface-500">Assigned to</dt><dd class="mt-1 font-medium">{{ store.assigneeNameById(store.formData.assigned_to) }}</dd></div>
        </dl>
        <div class="flex justify-between gap-3 rounded-lg border border-surface-200 p-4 dark:border-surface-700"><span class="font-semibold">Grand total</span><span class="font-semibold">{{ store.formatCurrency(store.grandTotal) }}</span></div>
      </section>

      <footer class="flex flex-col-reverse justify-between gap-3 border-t border-surface-200 pt-4 dark:border-surface-700 sm:flex-row">
        <Button v-if="store.wizardStep > 0" type="button" label="Back" severity="secondary" outlined @click="store.previousStep" />
        <span v-else></span>
        <Button v-if="store.wizardStep < steps.length - 1" type="button" label="Continue" @click="store.nextStep" />
        <Button v-else type="button" :label="store.saving ? 'Saving…' : store.formMode === 'edit' ? 'Save changes' : 'Create order'" :disabled="store.saving" @click="submitOrder" />
      </footer>
    </form>
  </section>
</template>
