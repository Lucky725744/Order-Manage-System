<script setup>
import { computed } from 'vue'

const props = defineProps({ order: { type: Object, required: true } })
const customer = computed(() => props.order.customer || props.order.customer_snapshot || {})
const address = computed(() => {
  const value = customer.value.billing_address || customer.value.shipping_address
  if (!value) return 'No address provided'
  if (typeof value === 'string') return value
  return [value.line1, value.line2, value.address_line_1, value.address_line_2, value.city, value.state, value.postal_code, value.country]
    .filter(Boolean)
    .join(', ') || 'No address provided'
})
</script>

<template>
  <section class="rounded-xl border border-surface-200 bg-surface-0 p-5 shadow-sm dark:border-surface-700 dark:bg-surface-900">
    <h2 class="font-semibold text-surface-900 dark:text-slate-100">Customer information</h2>
    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
      <div><dt class="text-xs text-surface-500">Name</dt><dd class="mt-1 font-medium text-surface-800 dark:text-slate-200">{{ customer.name || 'Unknown customer' }}</dd></div>
      <div><dt class="text-xs text-surface-500">Email</dt><dd class="mt-1 break-all text-surface-800 dark:text-slate-200">{{ customer.email || '—' }}</dd></div>
      <div><dt class="text-xs text-surface-500">Phone</dt><dd class="mt-1 text-surface-800 dark:text-slate-200">{{ customer.mobile || customer.phone || '—' }}</dd></div>
      <div><dt class="text-xs text-surface-500">Address</dt><dd class="mt-1 text-surface-800 dark:text-slate-200">{{ address }}</dd></div>
    </dl>
  </section>
</template>
