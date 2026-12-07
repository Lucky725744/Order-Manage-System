import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useConfirmStore } from '@/stores/confirmStore'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'
import { userApi } from '@/features/users/api/userApi'

const DEFAULT_PER_PAGE = 10
const emptyForm = () => ({ name: '', email: '', password: '', role_ids: [], is_active: true })

export const useUserStore = defineStore('users', () => {
  const auth = useAuthStore()
  const confirmation = useConfirmStore()
  const systemOptions = useSystemOptionsStore()
  const statusOptions = computed(() => systemOptions.entityStatusOptions)
  const canAssignRoles = computed(() => auth.hasPermission('can-manage-roles'))
  const users = ref([])
  const roles = ref([])
  const filters = ref({ search: '', role: null, status: null })
  const selectedUser = ref(null)
  const detailUser = ref(null)
  const rightPaneMode = ref(null)
  const formMode = ref('create')
  const formData = ref(emptyForm())
  const pagination = ref({ current_page: 1, last_page: 1, per_page: DEFAULT_PER_PAGE, total: 0 })
  const loading = ref(false)
  const detailLoading = ref(false)
  const saving = ref(false)
  const statusUpdatingIds = ref([])
  const error = ref('')
  const notice = ref('')

  async function fetchUsers(page = pagination.value.current_page) {
    loading.value = true
    error.value = ''
    try {
      const response = await userApi.list(auth.token, {
        page,
        perPage: pagination.value.per_page,
        search: filters.value.search.trim(),
        roleId: filters.value.role,
        isActive: filters.value.status,
      })
      users.value = response.data.items
      pagination.value = response.data.pagination
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load users.'
    } finally {
      loading.value = false
    }
  }

  function changePage(page, perPage = pagination.value.per_page) {
    pagination.value.per_page = perPage
    return fetchUsers(page)
  }

  async function fetchRoles() {
    if (!canAssignRoles.value) {
      roles.value = []
      return
    }

    try {
      const response = await userApi.roles(auth.token)
      roles.value = response.data.data || []
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load roles.'
    }
  }

  async function loadPage() {
    await Promise.all([systemOptions.fetchOptions(), fetchUsers(1), fetchRoles()])
  }

  async function applyFilters() {
    pagination.value.current_page = 1
    await fetchUsers(1)
  }

  async function resetFilters() {
    filters.value = { search: '', role: null, status: null }
    await applyFilters()
  }

  function resetForm(user = null) {
    formData.value = {
      name: user?.name || '',
      email: user?.email || '',
      password: '',
      role_ids: user?.roles?.map((role) => role.id) || [],
      is_active: user?.is_active ?? true,
    }
  }

  function openCreateForm() {
    selectedUser.value = null
    detailUser.value = null
    formMode.value = 'create'
    resetForm()
    rightPaneMode.value = 'form'
    error.value = ''
    notice.value = ''
  }

  function openEditForm(user) {
    selectedUser.value = user
    detailUser.value = null
    formMode.value = 'edit'
    resetForm(user)
    rightPaneMode.value = 'form'
    error.value = ''
    notice.value = ''
  }

  function openUserDetail(user) {
    selectedUser.value = user
    detailUser.value = user
    rightPaneMode.value = 'detail'
    error.value = ''
    notice.value = ''
  }

  function closeRightPane() {
    rightPaneMode.value = null
    formMode.value = 'create'
    selectedUser.value = null
    detailUser.value = null
    formData.value = emptyForm()
    error.value = ''
  }

  function formatDate(value, dateOnly = false) {
    if (!value) return '—'
    const options = dateOnly
      ? { year: 'numeric', month: 'short', day: 'numeric' }
      : { dateStyle: 'medium', timeStyle: 'short' }
    return new Intl.DateTimeFormat(undefined, options).format(new Date(value))
  }

  function formatRoleNames(user) {
    return user?.roles?.map((role) => role.name).join(', ') || 'No role'
  }

  function validateForm() {
    if (!formData.value.name.trim()) {
      error.value = 'Enter the user’s full name.'
      return false
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.value.email.trim())) {
      error.value = 'Enter a valid email address.'
      return false
    }

    if ((formMode.value === 'create' || formData.value.password) && formData.value.password.length < 8) {
      error.value = 'Password must contain at least 8 characters.'
      return false
    }

    return true
  }

  async function saveUser() {
    error.value = ''
    notice.value = ''
    if (!validateForm()) return

    const id = formMode.value === 'edit' ? selectedUser.value?.id : null
    const payload = {
      name: formData.value.name.trim(),
      email: formData.value.email.trim(),
      is_active: formData.value.is_active,
    }

    if (canAssignRoles.value) payload.role_ids = formData.value.role_ids
    if (formData.value.password) payload.password = formData.value.password

    saving.value = true
    try {
      const response = id
        ? await userApi.update(auth.token, id, payload)
        : await userApi.create(auth.token, payload)
      notice.value = response.message
      await fetchUsers(id ? pagination.value.current_page : 1)
      closeRightPane()
      return response.data
    } catch (requestError) {
      error.value = requestError.message || 'Unable to save this user.'
      return null
    } finally {
      saving.value = false
    }
  }

  async function deleteUser(userId) {
    const user = users.value.find((item) => item.id === userId)
    if (!user || user.roles?.some((role) => role.slug === 'admin')) return false

    return confirmation.confirm({
      title: 'Delete user?',
      message: `Delete ${user.name} (${user.email})? This account will be deactivated.`,
      confirmLabel: 'Delete',
      cancelLabel: 'Cancel',
      severity: 'danger',
      onConfirm: async () => {
        error.value = ''
        notice.value = ''
        try {
          const response = await userApi.delete(auth.token, userId)
          notice.value = response.message
          if (selectedUser.value?.id === userId || detailUser.value?.id === userId) closeRightPane()
          const nextPage = users.value.length === 1 && pagination.value.current_page > 1
            ? pagination.value.current_page - 1
            : pagination.value.current_page
          await fetchUsers(nextPage)
        } catch (requestError) {
          error.value = requestError.message || 'Unable to delete this user.'
          throw requestError
        }
      },
    })
  }

  function syncUser(updatedUser) {
    users.value = users.value.map((user) => user.id === updatedUser.id ? { ...user, ...updatedUser } : user)
    if (selectedUser.value?.id === updatedUser.id) selectedUser.value = { ...selectedUser.value, ...updatedUser }
    if (detailUser.value?.id === updatedUser.id) detailUser.value = { ...detailUser.value, ...updatedUser }
  }

  async function toggleUserStatus(userId) {
    const user = users.value.find((item) => item.id === userId)
    if (!user || statusUpdatingIds.value.includes(userId)) return

    const previousStatus = user.is_active
    const optimisticUser = { ...user, is_active: !previousStatus }
    statusUpdatingIds.value.push(userId)
    syncUser(optimisticUser)
    error.value = ''

    try {
      const response = await userApi.update(auth.token, userId, { is_active: optimisticUser.is_active })
      syncUser(response.data)
    } catch (requestError) {
      syncUser({ ...optimisticUser, is_active: previousStatus })
      error.value = requestError.message || 'Unable to update this user status.'
    } finally {
      statusUpdatingIds.value = statusUpdatingIds.value.filter((id) => id !== userId)
    }
  }

  async function loadUser(id) {
    detailLoading.value = true
    error.value = ''
    try {
      const response = await userApi.show(auth.token, id)
      selectedUser.value = response.data
      detailUser.value = response.data
      return response.data
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load this user.'
      return null
    } finally {
      detailLoading.value = false
    }
  }

  return {
    users, roles, statusOptions, filters, selectedUser, detailUser, rightPaneMode, formMode, formData, pagination,
    loading, detailLoading, saving, statusUpdatingIds, error, notice, canAssignRoles,
    fetchUsers, changePage, fetchRoles, loadPage, applyFilters, resetFilters, openCreateForm, openEditForm,
    openUserDetail, closeRightPane, formatDate, formatRoleNames, saveUser, deleteUser, toggleUserStatus, loadUser,
  }
})
