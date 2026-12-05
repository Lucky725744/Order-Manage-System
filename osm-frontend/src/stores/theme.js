import { defineStore } from 'pinia'
import { ref, watch } from 'vue'

const THEME_KEY = 'osm.theme'

export const useThemeStore = defineStore('theme', () => {
  const storedTheme = localStorage.getItem(THEME_KEY)
  const prefersDark = window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false
  const isDark = ref(storedTheme ? storedTheme === 'dark' : prefersDark)

  watch(isDark, (dark) => {
    document.documentElement.classList.toggle('app-dark', dark)
    localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light')
  }, { immediate: true })

  function toggleTheme() {
    isDark.value = !isDark.value
  }

  return { isDark, toggleTheme }
})
