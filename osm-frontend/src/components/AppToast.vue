<script setup>
import { onMounted, onUnmounted } from 'vue'
import Toast from 'primevue/toast'
import { useToast } from 'primevue/usetoast'
import { toastEventName } from '@/utils/toast'

const toast = useToast()

function handleToast(event) {
  toast.add(event.detail)
}

onMounted(() => window.addEventListener(toastEventName, handleToast))
onUnmounted(() => window.removeEventListener(toastEventName, handleToast))
</script>

<template>
  <Toast position="top-center" />
</template>
