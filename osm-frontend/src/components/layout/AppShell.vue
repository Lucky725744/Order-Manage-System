<script setup>
import { onMounted, ref } from 'vue'
import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'

const systemOptions = useSystemOptionsStore()
const mobileNavOpen = ref(false)

onMounted(() => {
  systemOptions.fetchOptions()
})
</script>

<template>
  <div class="app-shell">
    <button v-if="mobileNavOpen" class="sidebar-backdrop" type="button" aria-label="Close navigation" @click="mobileNavOpen = false" />
    <AppSidebar :mobile-open="mobileNavOpen" @navigate="mobileNavOpen = false" />
    <div class="workspace">
      <AppTopbar @toggle-navigation="mobileNavOpen = !mobileNavOpen" />
      <main class="page-content"><slot /></main>
    </div>
  </div>
</template>
