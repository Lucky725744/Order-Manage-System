<script setup>
import { watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppShell from '@/components/layout/AppShell.vue'
import { useOrderStore } from '@/stores/orderStore'
import OrderActivityFeed from './Components/OrderActivityFeed.vue'
import OrderCustomerCard from './Components/OrderCustomerCard.vue'
import OrderItemsTable from './Components/OrderItemsTable.vue'
import OrderLifecycle from './Components/OrderLifecycle.vue'
import OrderSummaryCard from './Components/OrderSummaryCard.vue'

const route = useRoute()
const router = useRouter()
const store = useOrderStore()

watch(
  () => route.params.id,
  (orderId) => {
    if (orderId) store.loadOrderDetail(orderId)
  },
  { immediate: true },
)

</script>

<template>
  <AppShell>
    <main class="mx-auto max-w-7xl space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="eyebrow"><span></span> ORDER DETAILS</div>
          <h1 class="mt-2 break-all text-2xl font-bold tracking-tight text-surface-900 dark:text-slate-100">{{ store.currentOrder?.order_number || 'Order' }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
          <Button label="Back to orders" severity="secondary" outlined @click="router.push({ name: 'orders' })" />
          <Button v-if="store.currentOrder?.status === 'completed' && store.canReturnOrder" label="Return all remaining items" severity="warn" :loading="store.workflowSaving" @click="store.returnCompletedOrder()" />
          <RouterLink v-if="store.canEditOrder() && store.currentOrder" :to="{ name: 'order-edit', params: { id: store.currentOrder.id } }" class="inline-flex items-center rounded-lg border border-surface-300 px-4 py-2 text-sm font-medium text-surface-700 hover:bg-surface-50 dark:border-surface-600 dark:text-slate-200 dark:hover:bg-surface-800">Edit</RouterLink>
        </div>
      </header>

      <div v-if="store.detailLoading" class="space-y-4" aria-label="Loading order" aria-busy="true">
        <div v-for="item in 4" :key="item" class="animate-pulse rounded-xl border border-surface-200 bg-surface-0 p-5 dark:border-surface-700 dark:bg-surface-900">
          <div class="h-5 w-1/3 rounded bg-surface-200 dark:bg-surface-700"></div>
          <div class="mt-4 h-20 rounded bg-surface-100 dark:bg-surface-800"></div>
        </div>
      </div>

      <div v-else-if="store.error && !store.currentOrder" class="flex justify-end">
        <Button label="Retry" size="small" severity="secondary" outlined @click="store.loadOrderDetail(route.params.id)" />
      </div>

      <template v-else-if="store.currentOrder">
        <OrderSummaryCard
          :order="store.currentOrder"
          :format-currency="store.formatCurrency"
          :format-date="store.formatDate"
          :assignee-name="store.assigneeNameById(store.currentOrder.assigned_to)"
        />

        <OrderLifecycle :order="store.currentOrder" />
        <Message v-if="store.currentOrder.returned_at" severity="info" :closable="false">Returned. Refund of {{ store.formatCurrency(store.currentOrder.refund_amount, store.currentOrder.currency) }} recorded on {{ store.formatDate(store.currentOrder.returned_at) }}. Issue the refund through your payment provider.</Message>
        <OrderCustomerCard :order="store.currentOrder" />
        <OrderItemsTable :order="store.currentOrder" :format-currency="store.formatCurrency" :can-return="store.canReturnOrder" @return-item="store.returnCompletedOrder" />

        <section v-if="store.canChangeStatus && store.availableTransitions.length" class="rounded-xl border border-surface-200 bg-surface-0 p-4 shadow-sm dark:border-surface-700 dark:bg-surface-900 sm:p-5">
          <h2 class="font-semibold text-surface-900 dark:text-slate-100">Change status</h2>
          <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
            <FloatLabel v-if="store.transitionOptions.length" variant="on" class="w-full"><Dropdown id="order-status-next" v-model="store.statusDraft" :options="store.transitionOptions" option-label="label" option-value="value" class="w-full" /><label for="order-status-next">New status</label></FloatLabel>
            <FloatLabel variant="on" class="w-full" :class="{ 'sm:col-span-2': !store.transitionOptions.length }"><Textarea id="order-status-remarks" v-model.trim="store.statusRemarks" class="w-full" rows="1" auto-resize /><label for="order-status-remarks">Remarks (optional)</label></FloatLabel>
            <Button v-if="store.transitionOptions.length" label="Update status" :disabled="!store.statusDraft || store.workflowSaving" :loading="store.workflowSaving" @click="store.changeOrderStatus(store.statusDraft, store.statusRemarks)" />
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
            <h2 class="font-semibold text-surface-900 dark:text-slate-100">Add a note</h2>
            <form v-if="store.canAddNotes" class="mt-4 space-y-3" @submit.prevent="store.addOrderNote()">
              <FloatLabel variant="on" class="w-full"><Textarea id="order-new-note" v-model.trim="store.newNote" class="w-full" rows="3" auto-resize /><label for="order-new-note">Note</label></FloatLabel>
              <div class="flex justify-end"><Button label="Add note" type="submit" :disabled="!store.newNote.trim() || store.workflowSaving" :loading="store.workflowSaving" /></div>
            </form>
            <p v-else class="mt-4 text-sm text-surface-500">You do not have permission to add notes.</p>
          </article>
          <OrderActivityFeed
            :events="store.activityEvents"
            :has-more="store.activityHasMore"
            :loading="store.activityLoading"
            :format-date="store.formatDate"
            @load-more="store.fetchOrderActivity(store.currentOrder.id, true)"
          />
        </section>
      </template>
    </main>
  </AppShell>
</template>
