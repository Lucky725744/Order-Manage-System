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
  <div class="app-shell min-h-dvh">
    <button v-if="mobileNavOpen" class="sidebar-backdrop" type="button" aria-label="Close navigation" @click="mobileNavOpen = false" />
    <AppSidebar :mobile-open="mobileNavOpen" @navigate="mobileNavOpen = false" />
    <div class="workspace min-w-0">
      <AppTopbar @toggle-navigation="mobileNavOpen = !mobileNavOpen" />
      <main class="page-content min-h-dvh"><slot /></main>
    </div>
  </div>
</template>
