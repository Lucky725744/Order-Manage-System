<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { useThemeStore } from '@/stores/theme'

const auth = useAuthStore()
const router = useRouter()
const theme = useThemeStore()

async function logout() {
  try {
    await auth.logout()
  } finally {
    await router.push('/login')
  }
}
</script>

<template>
  <header class="topbar">
    <div class="breadcrumb"><span>Workspace</span><span class="crumb-slash">/</span><strong>Overview</strong></div>
    <div class="topbar-actions">
      <button class="theme-toggle" type="button" :aria-label="theme.isDark ? 'Switch to light mode' : 'Switch to dark mode'" @click="theme.toggleTheme"><span aria-hidden="true">{{ theme.isDark ? '☼' : '◐' }}</span><span class="theme-toggle-label">{{ theme.isDark ? 'Light' : 'Dark' }}</span></button>
      <div class="user-summary"><span class="avatar">{{ auth.user?.name?.slice(0, 1)?.toUpperCase() || 'U' }}</span><span class="user-name">{{ auth.user?.name }}</span></div>
      <button class="logout-button" type="button" @click="logout" aria-label="Log out">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h5a2 2 0 012 2v12a2 2 0 01-2 2h-5"/></svg><span>Log out</span>
      </button>
    </div>
  </header>
</template>
