<script setup>
import { useConfirmStore } from '@/stores/confirmStore'

const confirmation = useConfirmStore()
</script>

<template>
  <Dialog
    :visible="confirmation.isOpen"
    modal
    :header="confirmation.title"
    :closable="!confirmation.loading"
    :close-on-escape="!confirmation.loading"
    :dismissable-mask="!confirmation.loading"
    :style="{ width: 'min(28rem, calc(100vw - 2rem))' }"
    @update:visible="confirmation.handleVisibilityChange"
  >
    <div class="flex items-start gap-4">
      <span
        class="grid size-11 shrink-0 place-items-center rounded-full text-lg font-bold"
        :class="{
          'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300': confirmation.severity === 'danger',
          'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300': confirmation.severity === 'warning',
          'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300': confirmation.severity === 'info',
        }"
        aria-hidden="true"
      >{{ confirmation.icon || (confirmation.severity === 'danger' ? '!' : confirmation.severity === 'warning' ? '⚠' : 'i') }}</span>
      <p class="min-w-0 pt-1 text-sm leading-6 text-surface-600 dark:text-surface-300">{{ confirmation.message }}</p>
    </div>

    <Message v-if="confirmation.error" severity="error" :closable="false" class="mt-4">{{ confirmation.error }}</Message>

    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <Button :label="confirmation.cancelLabel" severity="secondary" outlined :disabled="confirmation.loading" @click="confirmation.cancel" />
        <Button
          :label="confirmation.loading ? 'Please wait…' : confirmation.confirmLabel"
          :severity="confirmation.severity === 'danger' ? 'danger' : confirmation.severity === 'warning' ? 'warn' : 'info'"
          :loading="confirmation.loading"
          @click="confirmation.accept"
        />
      </div>
    </template>
  </Dialog>
</template>
