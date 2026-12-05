<script setup>
import { useCustomerStore } from '@/stores/customerStore'

const store = useCustomerStore()
</script>

<template>
  <form class="min-w-0 rounded-xl border border-surface-200 bg-surface-0 shadow-sm dark:border-surface-700 dark:bg-surface-900" @submit.prevent="store.saveCustomer">
    <header class="flex items-center justify-between gap-3 border-b border-surface-200 px-4 py-4 dark:border-surface-700 sm:px-5">
      <div>
        <h2 class="font-semibold text-surface-900 dark:text-surface-100">{{ store.formMode === 'edit' ? 'Edit customer' : 'Create customer' }}</h2>
        <p class="mt-1 text-xs text-surface-500">Customer contact and account details.</p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <Button type="submit" :label="store.saving ? 'Saving…' : 'Save'" :disabled="store.saving" />
        <Button type="button" label="×" severity="secondary" text rounded aria-label="Close form" @click="store.closeRightPane" />
      </div>
    </header>

    <Message v-if="store.error" severity="error" :closable="false" class="mx-4 mt-4 sm:mx-5">{{ store.error }}</Message>

    <div class="grid grid-cols-1 gap-5 p-4 sm:grid-cols-2 sm:p-5">
      <FloatLabel variant="on" class="w-full">
        <InputText id="customer-number" v-model.trim="store.formData.customer_number" class="w-full" maxlength="255" required />
        <label for="customer-number">Customer number</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="customer-name" v-model.trim="store.formData.name" class="w-full" autocomplete="name" maxlength="255" required />
        <label for="customer-name">Customer name</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="customer-email" v-model.trim="store.formData.email" class="w-full" type="email" autocomplete="email" maxlength="255" />
        <label for="customer-email">Email address</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full">
        <InputText id="customer-phone" v-model.trim="store.formData.phone" class="w-full" type="tel" autocomplete="tel" maxlength="20" />
        <label for="customer-phone">Phone number</label>
      </FloatLabel>
      <FloatLabel variant="on" class="w-full sm:col-span-2">
        <Textarea id="customer-address" v-model.trim="store.formData.address" class="w-full" rows="3" auto-resize />
        <label for="customer-address">Address</label>
      </FloatLabel>
      <div class="flex items-center justify-between rounded-lg border border-surface-200 px-3 py-3 dark:border-surface-700 sm:col-span-2">
        <div><p class="text-sm font-medium text-surface-800 dark:text-surface-100">Active customer</p><p class="mt-1 text-xs text-surface-500">Inactive customers cannot be selected for new orders.</p></div>
        <ToggleSwitch v-model="store.formData.is_active" aria-label="Active customer" />
      </div>
    </div>
  </form>
</template>
