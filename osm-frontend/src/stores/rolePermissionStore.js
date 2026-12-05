import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { rolePermissionApi } from '@/features/roles/api/rolePermissionApi'
import { useAuthStore } from '@/stores/auth'
import { useConfirmStore } from '@/stores/confirmStore'
import { showToast } from '@/utils/toast'

const emptyRole = () => ({ name: '', description: '' })
const MODULE_ORDER = ['users', 'roles', 'permissions', 'customers', 'products', 'orders', 'dashboard', 'audit-logs', 'other']
const MODULE_LABELS = {
  users: 'Users',
  roles: 'Roles',
  permissions: 'Permissions',
  customers: 'Customers',
  products: 'Products',
  orders: 'Orders',
  dashboard: 'Dashboard & reports',
  'audit-logs': 'Audit logs',
  other: 'Other',
}

function permissionModule(permission) {
  const slug = String(permission.slug || permission.name || '').toLowerCase().replaceAll('_', '-')
  if (slug.includes('audit-log')) return 'audit-logs'
  if (slug.includes('report') || slug.includes('dashboard')) return 'dashboard'
  const match = slug.match(/(?:manage|view|create|update|delete|assign|change|add|adjust)-(.+)$/)
  if (!match) return 'other'
  const resource = match[1]
  if (resource.startsWith('order-')) return 'orders'
  if (resource === 'inventory') return 'products'
  return ['users', 'roles', 'permissions', 'customers', 'products', 'orders'].includes(resource) ? resource : 'other'
}

export const useRolePermissionStore = defineStore('rolePermissions', () => {
  const auth = useAuthStore()
  const confirmation = useConfirmStore()
  const roles = ref([])
  const permissions = ref([])
  const selectedRole = ref(null)
  const rightPaneMode = ref(null)
  const formMode = ref('create')
  const formData = ref(emptyRole())
  const permissionIds = ref([])
  const loading = ref(false)
  const saving = ref(false)
  const error = ref('')
  const loaded = ref(false)

  const groupedPermissions = computed(() => {
    const groups = Object.fromEntries(MODULE_ORDER.map((module) => [module, []]))
    for (const permission of permissions.value) groups[permissionModule(permission)].push(permission)
    return MODULE_ORDER.filter((module) => groups[module].length).map((module) => ({
      key: module,
      label: MODULE_LABELS[module],
      permissions: groups[module].sort((a, b) => a.name.localeCompare(b.name)),
    }))
  })

  async function fetchRolesAndPermissions() {
    loading.value = true
    error.value = ''
    try {
      const [roleResponse, permissionResponse] = await Promise.all([
        rolePermissionApi.roles(auth.token),
        rolePermissionApi.permissions(auth.token),
      ])
      roles.value = roleResponse.data?.data || []
      permissions.value = permissionResponse.data?.data || []
      if (selectedRole.value) {
        selectedRole.value = roles.value.find((role) => role.id === selectedRole.value.id) || null
      }
      loaded.value = true
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load roles and permissions.'
      showToast({ severity: 'error', summary: 'Access settings could not be loaded', detail: error.value })
    } finally {
      loading.value = false
    }
  }

  function openCreateRole() {
    selectedRole.value = null
    formMode.value = 'create'
    formData.value = emptyRole()
    rightPaneMode.value = 'form'
    permissionIds.value = []
    error.value = ''
  }

  function openEditRole(role) {
    selectedRole.value = role
    formMode.value = 'edit'
    formData.value = { name: role.name || '', description: role.description || '' }
    rightPaneMode.value = 'form'
    error.value = ''
  }

  function openManagePermissions(role) {
    selectedRole.value = role
    permissionIds.value = (role.permissions || []).map((permission) => permission.id)
    rightPaneMode.value = 'permissions'
    error.value = ''
  }

  function closeRightPane() {
    rightPaneMode.value = null
    selectedRole.value = null
    formMode.value = 'create'
    formData.value = emptyRole()
    permissionIds.value = []
    error.value = ''
  }

  function selectRole(role) {
    selectedRole.value = role
  }

  function togglePermission(permissionId) {
    permissionIds.value = permissionIds.value.includes(permissionId)
      ? permissionIds.value.filter((id) => id !== permissionId)
      : [...permissionIds.value, permissionId]
  }

  function togglePermissionGroup(group) {
    const ids = group.permissions.map((permission) => permission.id)
    const allSelected = ids.every((id) => permissionIds.value.includes(id))
    permissionIds.value = allSelected
      ? permissionIds.value.filter((id) => !ids.includes(id))
      : [...new Set([...permissionIds.value, ...ids])]
  }

  function isPermissionGroupSelected(group) {
    return group.permissions.every((permission) => permissionIds.value.includes(permission.id))
  }

  function isPermissionGroupPartiallySelected(group) {
    return group.permissions.some((permission) => permissionIds.value.includes(permission.id))
      && !isPermissionGroupSelected(group)
  }

  function selectAllPermissions() {
    permissionIds.value = permissions.value.map((permission) => permission.id)
  }

  function clearPermissions() {
    permissionIds.value = []
  }

  async function saveRole() {
    const name = formData.value.name.trim()
    if (!name) {
      error.value = 'Enter a role name.'
      return false
    }

    error.value = ''
    saving.value = true
    try {
      const payload = { name, description: formData.value.description.trim() || null }
      const response = formMode.value === 'create'
        ? await rolePermissionApi.createRole(auth.token, payload)
        : await rolePermissionApi.updateRole(auth.token, selectedRole.value.id, payload)
      await fetchRolesAndPermissions()
      closeRightPane()
      showToast({ severity: 'success', summary: 'Role saved', detail: response.message })
      return true
    } catch (requestError) {
      error.value = requestError.message || 'Unable to save this role.'
      showToast({ severity: 'error', summary: 'Role could not be saved', detail: error.value })
      return false
    } finally {
      saving.value = false
    }
  }

  async function syncRolePermissions() {
    if (!selectedRole.value) return false
    error.value = ''
    saving.value = true
    try {
      const response = await rolePermissionApi.updateRole(auth.token, selectedRole.value.id, {
        permission_ids: permissionIds.value,
      })
      selectedRole.value = response.data
      await fetchRolesAndPermissions()
      selectedRole.value = roles.value.find((role) => role.id === response.data.id) || response.data
      permissionIds.value = (selectedRole.value.permissions || []).map((permission) => permission.id)
      showToast({ severity: 'success', summary: 'Permissions updated', detail: response.message })
      return true
    } catch (requestError) {
      error.value = requestError.message || 'Unable to update role permissions.'
      showToast({ severity: 'error', summary: 'Permissions could not be updated', detail: error.value })
      return false
    } finally {
      saving.value = false
    }
  }

  async function deleteRole(roleId) {
    const role = roles.value.find((item) => item.id === roleId)
    if (!role) return false

    return confirmation.confirm({
      title: 'Delete role?',
      message: `Delete “${role.name}”? Users assigned to this role will lose its permissions.`,
      confirmLabel: 'Delete role',
      cancelLabel: 'Cancel',
      severity: 'danger',
      onConfirm: async () => {
        try {
          const response = await rolePermissionApi.deleteRole(auth.token, roleId)
          if (selectedRole.value?.id === roleId) closeRightPane()
          await fetchRolesAndPermissions()
          showToast({ severity: 'success', summary: 'Role deleted', detail: response.message })
        } catch (requestError) {
          error.value = requestError.message || 'Unable to delete this role.'
          showToast({ severity: 'error', summary: 'Role could not be deleted', detail: error.value })
          throw requestError
        }
      },
    })
  }

  return {
    roles,
    permissions,
    groupedPermissions,
    selectedRole,
    rightPaneMode,
    formMode,
    formData,
    permissionIds,
    loading,
    saving,
    error,
    loaded,
    fetchRolesAndPermissions,
    openCreateRole,
    openEditRole,
    openManagePermissions,
    closeRightPane,
    selectRole,
    saveRole,
    deleteRole,
    syncRolePermissions,
    togglePermission,
    togglePermissionGroup,
    isPermissionGroupSelected,
    isPermissionGroupPartiallySelected,
    selectAllPermissions,
    clearPermissions,
  }
})
