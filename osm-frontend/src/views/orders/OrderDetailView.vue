<script setup>
import { onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useOrderStore } from '@/stores/orderStore'

const route = useRoute()
const router = useRouter()
const store = useOrderStore()

onMounted(() => store.loadOrderDetail(route.params.id))

async function deleteAndReturn() {
  if (await store.deleteOrder(route.params.id)) router.push({ name: 'orders' })
}
</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-7xl space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="eyebrow"><span></span> ORDER DETAILS</div>
          <h1 class="mt-2 text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">{{ store.currentOrder?.order_number || 'Order' }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
          <Button label="Back to orders" severity="secondary" outlined @click="router.push({ name: 'orders' })" />
          <RouterLink v-if="store.canEditOrder() && store.currentOrder" :to="{ name: 'order-edit', params: { id: store.currentOrder.id } }" class="inline-flex items-center rounded-lg border border-surface-300 px-4 py-2 text-sm font-medium text-surface-700 hover:bg-surface-50 dark:border-surface-600 dark:text-surface-200 dark:hover:bg-surface-800">Edit</RouterLink>
          <Button v-if="store.canDeleteOrder()" label="Delete" severity="danger" outlined @click="deleteAndReturn" />
        </div>
      </header>

      <div v-if="store.detailLoading" class="animate-pulse space-y-4" aria-label="Loading order">
        <div class="h-32 rounded-xl bg-surface-100 dark:bg-surface-800"></div>
        <div class="h-64 rounded-xl bg-surface-100 dark:bg-surface-800"></div>
        <div class="h-48 rounded-xl bg-surface-100 dark:bg-surface-800"></div>
      </div>

      <Message v-else-if="store.error && !store.currentOrder" severity="error" :closable="false">
        <div class="flex flex-wrap items-center justify-between gap-3"><span>{{ store.error }}</span><Button label="Retry" size="small" text @click="store.loadOrderDetail(route.params.id)" /></div>
      </Message>

      <template v-else-if="store.currentOrder">
        <Message v-if="store.notice" severity="success" :closable="false">{{ store.notice }}</Message>
        <Message v-if="store.error" severity="error" :closable="false">{{ store.error }}</Message>

        <section class="rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900">
          <div class="flex flex-col gap-5 border-b border-surface-200 p-5 dark:border-surface-700 lg:flex-row lg:items-start">
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <Tag :value="store.currentOrder.status" :severity="store.statusSeverity(store.currentOrder.status)" />
                <Tag :value="store.currentOrder.priority" :severity="store.prioritySeverity(store.currentOrder.priority)" />
              </div>
              <h2 class="mt-3 text-lg font-semibold text-surface-900 dark:text-slate-100">{{ store.customerName(store.currentOrder) }}</h2>
              <p class="mt-1 text-sm text-surface-500">{{ store.currentOrder.customer?.email || store.currentOrder.customer_snapshot?.email || 'No customer email' }}</p>
              <p class="mt-1 text-xs text-surface-500">Order date {{ store.formatDate(store.currentOrder.order_date, true) }}</p>
            </div>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm sm:min-w-72">
              <div><dt class="text-xs text-surface-500">Assigned to</dt><dd class="mt-1 font-medium text-surface-800 dark:text-surface-200">{{ store.assigneeNameById(store.currentOrder.assigned_to) }}</dd></div>
              <div><dt class="text-xs text-surface-500">Currency</dt><dd class="mt-1 font-medium text-surface-800 dark:text-surface-200">{{ store.currentOrder.currency }}</dd></div>
              <div><dt class="text-xs text-surface-500">Items</dt><dd class="mt-1 font-medium text-surface-800 dark:text-surface-200">{{ store.currentOrder.items?.length || 0 }}</dd></div>
              <div><dt class="text-xs text-surface-500">Grand total</dt><dd class="mt-1 font-semibold text-surface-900 dark:text-slate-100">{{ store.formatCurrency(store.currentOrder.total_amount, store.currentOrder.currency) }}</dd></div>
            </dl>
          </div>

          <div class="overflow-x-auto p-4 sm:p-5">
            <h3 class="mb-3 font-semibold text-surface-900 dark:text-slate-100">Order items</h3>
            <table class="w-full min-w-[45rem] text-left text-sm">
              <thead class="text-xs uppercase text-surface-500"><tr><th class="pb-3 font-medium">Product</th><th class="pb-3 font-medium">SKU</th><th class="pb-3 text-right font-medium">Qty</th><th class="pb-3 text-right font-medium">Unit price</th><th class="pb-3 text-right font-medium">Discount</th><th class="pb-3 text-right font-medium">Tax</th><th class="pb-3 text-right font-medium">Total</th></tr></thead>
              <tbody>
                <tr v-for="item in store.currentOrder.items" :key="item.id" class="border-t border-surface-100 dark:border-surface-800">
                  <td class="py-3 font-medium text-surface-800 dark:text-surface-200">{{ item.product_name }}</td>
                  <td class="py-3 font-mono text-xs text-surface-500">{{ item.sku }}</td>
                  <td class="py-3 text-right tabular-nums">{{ item.quantity }}</td>
                  <td class="py-3 text-right">{{ store.formatCurrency(item.unit_price, store.currentOrder.currency) }}</td>
                  <td class="py-3 text-right">{{ store.formatCurrency(item.discount_amount, store.currentOrder.currency) }}</td>
                  <td class="py-3 text-right">{{ store.formatCurrency(item.tax_amount, store.currentOrder.currency) }}</td>
                  <td class="py-3 text-right font-medium">{{ store.formatCurrency(item.line_total, store.currentOrder.currency) }}</td>
                </tr>
                <tr v-if="!store.currentOrder.items?.length"><td colspan="7" class="py-8 text-center text-surface-500">No order items.</td></tr>
              </tbody>
            </table>
          </div>

          <dl class="grid grid-cols-2 gap-3 border-t border-surface-200 p-4 text-sm dark:border-surface-700 sm:grid-cols-4 sm:p-5">
            <div><dt class="text-xs text-surface-500">Subtotal</dt><dd class="mt-1 font-medium">{{ store.formatCurrency(store.currentOrder.subtotal, store.currentOrder.currency) }}</dd></div>
            <div><dt class="text-xs text-surface-500">Discount</dt><dd class="mt-1 font-medium">{{ store.formatCurrency(store.currentOrder.discount_amount, store.currentOrder.currency) }}</dd></div>
            <div><dt class="text-xs text-surface-500">Tax</dt><dd class="mt-1 font-medium">{{ store.formatCurrency(store.currentOrder.tax_amount, store.currentOrder.currency) }}</dd></div>
            <div><dt class="text-xs text-surface-500">Grand total</dt><dd class="mt-1 text-base font-semibold">{{ store.formatCurrency(store.currentOrder.total_amount, store.currentOrder.currency) }}</dd></div>
          </dl>
        </section>

        <section v-if="store.canChangeStatus && store.transitionOptions.length" class="rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:p-5">
          <h2 class="font-semibold text-surface-900 dark:text-slate-100">Change status</h2>
          <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
            <FloatLabel variant="on" class="w-full"><Dropdown id="order-status-next" v-model="store.statusDraft" :options="store.transitionOptions" option-label="label" option-value="value" class="w-full" /><label for="order-status-next">New status</label></FloatLabel>
            <FloatLabel variant="on" class="w-full"><Textarea id="order-status-remarks" v-model.trim="store.statusRemarks" class="w-full" rows="1" auto-resize /><label for="order-status-remarks">Remarks</label></FloatLabel>
            <Button label="Update status" :disabled="!store.statusDraft || store.workflowSaving" :loading="store.workflowSaving" @click="store.changeOrderStatus(store.statusDraft, store.statusRemarks)" />
          </div>
          <Button v-if="store.availableTransitions.includes('cancelled')" label="Cancel order" severity="danger" text class="mt-3" :disabled="store.workflowSaving" @click="store.cancelOrder(store.statusRemarks)" />
        </section>

        <section v-if="store.canAssign" class="rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:p-5">
          <h2 class="font-semibold text-surface-900 dark:text-slate-100">Assignment</h2>
          <div class="mt-4 flex flex-col gap-3 sm:flex-row">
            <FloatLabel variant="on" class="w-full"><Dropdown id="order-assignee-change" v-model="store.assigneeDraft" :options="store.assignees" option-label="name" option-value="id" show-clear filter class="w-full" /><label for="order-assignee-change">Assigned employee</label></FloatLabel>
            <Button label="Save assignment" :disabled="store.workflowSaving" :loading="store.workflowSaving" @click="store.assignOrder()" />
          </div>
        </section>

        <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <article class="rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:p-5">
            <h2 class="font-semibold text-surface-900 dark:text-slate-100">Status history</h2>
            <ol v-if="store.currentOrder.statusHistories?.length" class="mt-4 space-y-4">
              <li v-for="history in store.currentOrder.statusHistories" :key="history.id" class="relative border-l border-surface-200 pl-4 dark:border-surface-700">
                <span class="absolute -left-1.5 top-1 size-3 rounded-full bg-primary-500"></span>
                <p class="text-sm font-medium text-surface-800 dark:text-surface-200">{{ history.from_status || 'Created' }} <span v-if="history.from_status">→</span> {{ history.to_status }}</p>
                <p class="mt-1 text-xs text-surface-500">{{ history.changedBy?.name || 'System' }} · {{ store.formatDate(history.created_at) }}</p>
                <p v-if="history.remarks" class="mt-2 text-sm text-surface-600 dark:text-surface-300">{{ history.remarks }}</p>
              </li>
            </ol>
            <p v-else class="mt-4 text-sm text-surface-500">No status activity recorded.</p>
          </article>

          <article class="rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:p-5">
            <h2 class="font-semibold text-surface-900 dark:text-slate-100">Notes & activity</h2>
            <form v-if="store.canAddNotes" class="mt-4 space-y-3" @submit.prevent="store.addOrderNote()">
              <FloatLabel variant="on" class="w-full"><Textarea id="order-new-note" v-model.trim="store.newNote" class="w-full" rows="3" auto-resize /><label for="order-new-note">Add a note</label></FloatLabel>
              <div class="flex justify-end"><Button label="Add note" type="submit" :disabled="!store.newNote.trim() || store.workflowSaving" :loading="store.workflowSaving" /></div>
            </form>
            <ul v-if="store.notes.length" class="mt-4 space-y-3">
              <li v-for="note in store.notes" :key="note.id" class="rounded-lg bg-surface-50 p-3 dark:bg-surface-800">
                <p class="whitespace-pre-line text-sm text-surface-700 dark:text-surface-200">{{ note.body }}</p>
                <p class="mt-2 text-xs text-surface-500">{{ note.user?.name || 'User' }} · {{ store.formatDate(note.created_at) }}</p>
              </li>
            </ul>
            <p v-else class="mt-4 text-sm text-surface-500">No notes have been added.</p>
          </article>
        </section>
      </template>
    </main>
  </AppShell>
</template>
