import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authApi } from '@/api/auth'

const TOKEN_KEY = 'osm.auth.token'

function normalizeUser(user) {
  const roles = (user?.roles || []).map((role) => ({
    ...role,
    permissions: role.permissions || [],
  }))
  const permissions = [...new Map(
    roles.flatMap((role) => role.permissions).map((permission) => [permission.slug, permission]),
  ).values()]

  return { user: user || null, roles, permissions }
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const user = ref(null)
  const roles = ref([])
  const permissions = ref([])
  const isLoading = ref(false)
  const isAuthenticated = computed(() => Boolean(token.value && user.value))

  function setSession(nextToken, nextUser) {
    token.value = nextToken
    localStorage.setItem(TOKEN_KEY, nextToken)
    const normalized = normalizeUser(nextUser)
    user.value = normalized.user
    roles.value = normalized.roles
    permissions.value = normalized.permissions
  }

  function clearSession() {
    token.value = null
    user.value = null
    roles.value = []
    permissions.value = []
    localStorage.removeItem(TOKEN_KEY)
  }

  async function login(credentials) {
    isLoading.value = true
    try {
      const response = await authApi.login({ ...credentials, device_name: 'osm-frontend' })
      setSession(response.data.token, response.data.user)
      return user.value
    } catch (error) {
      clearSession()
      throw error
    } finally {
      isLoading.value = false
    }
  }

  async function restoreSession() {
    if (!token.value) return
    isLoading.value = true
    try {
      const response = await authApi.me(token.value)
      const activeToken = token.value
      setSession(activeToken, response.data)
    } catch (error) {
      clearSession()
      throw error
    } finally {
      isLoading.value = false
    }
  }

  async function logout() {
    const activeToken = token.value
    try {
      if (activeToken) await authApi.logout(activeToken)
    } finally {
      clearSession()
    }
  }

  const hasRole = (slug) => roles.value.some((role) => role.slug === slug)
  const hasPermission = (slug) => permissions.value.some((permission) => permission.slug === slug)
  const hasAnyPermission = (slugs) => slugs.some(hasPermission)

  return {
    token, user, roles, permissions, isLoading, isAuthenticated,
    login, logout, restoreSession, hasRole, hasPermission, hasAnyPermission,
  }
})
