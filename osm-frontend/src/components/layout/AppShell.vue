<script setup>
import { onMounted } from 'vue'
import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'

const systemOptions = useSystemOptionsStore()

onMounted(() => {
  systemOptions.fetchOptions()
})
</script>

<template>
  <div class="app-shell">
    <AppSidebar />
    <div class="workspace">
      <AppTopbar />
      <main class="page-content"><slot /></main>
    </div>
  </div>
</template>
