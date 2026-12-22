import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { auditLogApi } from '@/features/audit-logs/api/auditLogApi'
import { useAuthStore } from '@/stores/auth'
import { showToast } from '@/utils/toast'

const PER_PAGE = 10
const ACTIONS = [
  'order.created', 'order.updated', 'order.deleted', 'order.status_changed', 'order.assigned', 'order.returned',
  'order.note_added', 'customer.created', 'customer.updated', 'customer.deleted',
  'product.created', 'product.updated', 'product.deleted', 'inventory.adjusted', 'inventory.returned',
  'user.created', 'user.updated', 'user.deleted', 'role.created', 'role.updated', 'role.deleted',
  'permission.created', 'permission.updated', 'permission.deleted',
]
const SUBJECTS = [
  { label: 'All entities', value: '' },
  { label: 'Orders', value: 'App\\Models\\Order' },
  { label: 'Customers', value: 'App\\Models\\Customer' },
  { label: 'Products', value: 'App\\Models\\Product' },
  { label: 'Inventory movements', value: 'App\\Models\\InventoryMovement' },
  { label: 'Users', value: 'App\\Models\\User' },
  { label: 'Roles', value: 'App\\Models\\Role' },
  { label: 'Permissions', value: 'App\\Models\\Permission' },
]

export const useAuditLogStore = defineStore('auditLogs', () => {
  const auth = useAuthStore()
  const entries = ref([])
  const filters = ref({ search: '', action: '', subjectType: '', actorId: '' })
  const pagination = ref({ currentPage: 1, perPage: PER_PAGE, total: 0 })
  const selectedEntry = ref(null)
  const loading = ref(false)
  const error = ref('')
  const totalPages = computed(() => Math.max(1, Math.ceil(pagination.value.total / pagination.value.perPage)))
  const actionOptions = [{ label: 'All events', value: '' }, ...ACTIONS.map((value) => ({ label: value.replaceAll('.', ' ').replaceAll('_', ' '), value }))]

  async function fetchEntries(page = pagination.value.currentPage) {
    loading.value = true
    error.value = ''
    try {
      const response = await auditLogApi.list(auth.token, {
        search: filters.value.search.trim(),
        action: filters.value.action,
        subjectType: filters.value.subjectType,
        actorId: filters.value.actorId,
        page,
        perPage: pagination.value.perPage,
      })
      const result = response.data
      entries.value = result.data || []
      pagination.value = {
        currentPage: result.current_page || page,
        perPage: result.per_page || PER_PAGE,
        total: result.total || 0,
      }
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load audit logs.'
      showToast({ severity: 'error', summary: 'Audit logs could not be loaded', detail: error.value })
    } finally {
      loading.value = false
    }
  }

  function applyFilters() {
    pagination.value.currentPage = 1
    return fetchEntries(1)
  }

  function resetFilters() {
    filters.value = { search: '', action: '', subjectType: '', actorId: '' }
    return applyFilters()
  }

  function changePage(page, perPage = pagination.value.perPage) {
    const pageSizeChanged = perPage !== pagination.value.perPage
    pagination.value.perPage = perPage
    if (page < 1 || page > totalPages.value || (page === pagination.value.currentPage && !pageSizeChanged)) return
    return fetchEntries(page)
  }

  function openEntry(entry) {
    selectedEntry.value = entry
  }

  function closeEntry() {
    selectedEntry.value = null
  }

  function formatDate(value) {
    if (!value) return '—'
    return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
  }

  function entityName(subjectType) {
    return subjectType?.split('\\').at(-1) || 'System'
  }

  function changedFields(entry) {
    const oldValues = entry.old_values || {}
    const newValues = entry.new_values || {}
    const keys = [...new Set([...Object.keys(oldValues), ...Object.keys(newValues)])]
      .filter((key) => JSON.stringify(oldValues[key]) !== JSON.stringify(newValues[key]))
    return keys.map((key) => ({ key, oldValue: oldValues[key], newValue: newValues[key] }))
  }

  return {
    entries, filters, pagination, selectedEntry, loading, error, totalPages, actionOptions, subjectOptions: SUBJECTS,
    fetchEntries, applyFilters, resetFilters, changePage, openEntry, closeEntry, formatDate, entityName, changedFields,
  }
})
