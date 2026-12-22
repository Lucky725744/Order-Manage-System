<script setup>
defineProps({
  order: { type: Object, required: true },
  formatCurrency: { type: Function, required: true },
  canReturn: { type: Boolean, default: false },
})
const emit = defineEmits(['return-item'])
</script>

<template>
  <section class="overflow-hidden rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <div class="border-b border-surface-200 p-5 dark:border-surface-700">
      <h2 class="font-semibold text-surface-900 dark:text-slate-100">Order items</h2>
    </div>
    <div class="overflow-x-auto p-4 sm:p-5">
      <table class="w-full min-w-[48rem] text-left text-sm">
        <thead class="text-xs uppercase text-surface-500"><tr><th class="pb-3 font-medium">Product</th><th class="pb-3 font-medium">SKU</th><th class="pb-3 text-right font-medium">Quantity</th><th class="pb-3 text-right font-medium">Unit price</th><th class="pb-3 text-right font-medium">Discount</th><th class="pb-3 text-right font-medium">Tax</th><th class="pb-3 text-right font-medium">Line total</th><th v-if="order.status === 'completed' && canReturn" class="pb-3 text-right font-medium">Return</th></tr></thead>
        <tbody>
          <tr v-for="item in order.items || []" :key="item.id" class="border-t border-surface-100 dark:border-surface-800">
            <td class="py-3 font-medium text-surface-800 dark:text-slate-200">{{ item.product_name }}</td>
            <td class="py-3 font-mono text-xs text-surface-500">{{ item.sku || '—' }}</td>
            <td class="py-3 text-right tabular-nums text-surface-700 dark:text-slate-300">{{ item.quantity }}</td>
            <td class="py-3 text-right text-surface-700 dark:text-slate-300">{{ formatCurrency(item.unit_price) }}</td>
            <td class="py-3 text-right text-surface-700 dark:text-slate-300">{{ formatCurrency(item.discount_amount) }}</td>
            <td class="py-3 text-right text-surface-700 dark:text-slate-300">{{ formatCurrency(item.tax_amount) }}</td>
            <td class="py-3 text-right font-medium text-surface-900 dark:text-slate-100">{{ formatCurrency(item.line_total) }}</td>
            <td v-if="order.status === 'completed' && canReturn" class="py-3 text-right"><span v-if="Number(item.returned_quantity || 0) > 0" class="mr-2 text-xs text-surface-500">{{ item.returned_quantity }} / {{ item.quantity }} returned</span><Button v-if="Number(item.returned_quantity || 0) < Number(item.quantity)" label="Return product" size="small" severity="warn" outlined @click="emit('return-item', item)" /><span v-else class="text-xs text-surface-500">Complete</span></td>
          </tr>
          <tr v-if="!order.items?.length"><td colspan="7" class="py-8 text-center text-surface-500">No order items.</td></tr>
        </tbody>
      </table>
    </div>
    <dl class="grid grid-cols-2 gap-4 border-t border-surface-200 p-4 text-sm dark:border-surface-700 sm:grid-cols-4 sm:p-5">
      <div><dt class="text-xs text-surface-500">Subtotal</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ formatCurrency(order.subtotal) }}</dd></div>
      <div><dt class="text-xs text-surface-500">Discount</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ formatCurrency(order.discount_amount) }}</dd></div>
      <div><dt class="text-xs text-surface-500">Tax</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ formatCurrency(order.tax_amount) }}</dd></div>
      <div><dt class="text-xs text-surface-500">Grand total</dt><dd class="mt-1 text-base font-semibold text-surface-900 dark:text-slate-100">{{ formatCurrency(order.total_amount) }}</dd></div>
    </dl>
  </section>
</template>
