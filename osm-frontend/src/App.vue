<script setup>
import ConfirmDialogModal from '@/components/ConfirmDialogModal.vue'
import AppToast from '@/components/AppToast.vue'
</script>

<template>
  <RouterView />
  <ConfirmDialogModal />
  <AppToast />
</template>
