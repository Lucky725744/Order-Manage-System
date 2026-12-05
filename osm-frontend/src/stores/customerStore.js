import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { customerApi } from '@/features/customers/api/customerApi'
import { useAuthStore } from '@/stores/auth'
import { useConfirmStore } from '@/stores/confirmStore'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'
import { formatCurrency as formatConfiguredCurrency } from '@/utils/currencyHelper'

const DEFAULT_PER_PAGE = 10
const emptyForm = () => ({
  customer_number: '',
  name: '',
  email: '',
  phone: '',
  address: '',
  is_active: true,
})

export const useCustomerStore = defineStore('customers', () => {
  const auth = useAuthStore()
  const confirmation = useConfirmStore()
  const systemOptions = useSystemOptionsStore()
  const canManageCustomers = computed(() => auth.hasPermission('can-manage-customers'))
  const customers = ref([])
  const customerDetail = ref(null)
  const filters = ref({ search: '', status: null, sortBy: 'created_at', sortDir: 'desc' })
  const pagination = ref({ currentPage: 1, perPage: DEFAULT_PER_PAGE, total: 0 })
  const selectedCustomer = ref(null)
  const rightPaneMode = ref(null)
  const formMode = ref('create')
  const formData = ref(emptyForm())
  const loading = ref(false)
  const detailLoading = ref(false)
  const saving = ref(false)
  const statusUpdatingIds = ref([])
  const error = ref('')
  const listError = ref('')
  const detailError = ref('')
  const notice = ref('')
  const statusOptions = computed(() => systemOptions.entityStatusOptions)

  async function fetchCustomers(page = pagination.value.currentPage) {
    loading.value = true
    listError.value = ''
    try {
      const response = await customerApi.list(auth.token, {
        page,
        perPage: pagination.value.perPage,
        search: filters.value.search.trim(),
        status: filters.value.status,
        sortBy: filters.value.sortBy,
        sortDir: filters.value.sortDir,
      })
      const result = response.data
      customers.value = result.data || []
      pagination.value = {
        currentPage: result.current_page || page,
        perPage: result.per_page || pagination.value.perPage,
        total: result.total || 0,
      }
    } catch (requestError) {
      listError.value = requestError.message || 'Unable to load customers.'
    } finally {
      loading.value = false
    }
  }

  async function fetchCustomerDetail(customerId) {
    detailLoading.value = true
    detailError.value = ''
    try {
      const response = await customerApi.show(auth.token, customerId)
      customerDetail.value = response.data
      selectedCustomer.value = response.data
      customers.value = customers.value.map((customer) => customer.id === response.data.id
        ? { ...customer, ...response.data }
        : customer)
      return response.data
    } catch (requestError) {
      detailError.value = requestError.message || 'Unable to load customer details.'
      customerDetail.value = null
      return null
    } finally {
      detailLoading.value = false
    }
  }

  async function initialize(editCustomerId = null) {
    await Promise.all([systemOptions.fetchOptions(), fetchCustomers(1)])
    if (!editCustomerId) return
    const customer = await fetchCustomerDetail(editCustomerId)
    if (customer && canManageCustomers.value) openEditForm(customer)
  }

  function setFormData(customer = null) {
    const address = customer?.billing_address
    formData.value = {
      customer_number: customer?.customer_number || '',
      name: customer?.name || '',
      email: customer?.email || '',
      phone: customer?.mobile || customer?.phone || '',
      address: typeof address === 'string' ? address : address?.line1 || address?.address || '',
      is_active: customer?.is_active ?? true,
    }
  }

  function openCreateForm() {
    selectedCustomer.value = null
    customerDetail.value = null
    formMode.value = 'create'
    setFormData()
    rightPaneMode.value = 'form'
    error.value = ''
    detailError.value = ''
    listError.value = ''
    notice.value = ''
  }

  function openEditForm(customer) {
    selectedCustomer.value = customer
    customerDetail.value = null
    formMode.value = 'edit'
    setFormData(customer)
    rightPaneMode.value = 'form'
    error.value = ''
    detailError.value = ''
    listError.value = ''
    notice.value = ''
  }

  async function openCustomerDetail(customer) {
    selectedCustomer.value = customer
    customerDetail.value = customer
    rightPaneMode.value = 'detail'
    error.value = ''
    detailError.value = ''
    notice.value = ''
    await fetchCustomerDetail(customer.id)
  }

  function closeRightPane() {
    rightPaneMode.value = null
    formMode.value = 'create'
    selectedCustomer.value = null
    customerDetail.value = null
    formData.value = emptyForm()
    error.value = ''
    detailError.value = ''
  }

  function setSorting(sortField, sortOrder) {
    const sortableFields = ['customer_number', 'name', 'created_at']
    if (!sortableFields.includes(sortField)) return
    filters.value.sortBy = sortField
    filters.value.sortDir = sortOrder === 1 ? 'asc' : 'desc'
    pagination.value.currentPage = 1
    return fetchCustomers(1)
  }

  function selectCustomerRow(customer) {
    if (canManageCustomers.value) return openEditForm(customer)
    return openCustomerDetail(customer)
  }

  function changePage(page) {
    return fetchCustomers(page)
  }

  function applyFilters() {
    pagination.value.currentPage = 1
    return fetchCustomers(1)
  }

  function resetFilters() {
    filters.value = { search: '', status: null, sortBy: 'created_at', sortDir: 'desc' }
    return applyFilters()
  }

  function validateForm() {
    if (!formData.value.customer_number.trim()) {
      error.value = 'Enter a customer number.'
      return false
    }
    if (!formData.value.name.trim()) {
      error.value = 'Enter the customer name.'
      return false
    }
    if (formData.value.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.value.email.trim())) {
      error.value = 'Enter a valid email address.'
      return false
    }
    return true
  }

  async function saveCustomer() {
    error.value = ''
    notice.value = ''
    if (!validateForm()) return null

    saving.value = true
    const customerId = formMode.value === 'edit' ? selectedCustomer.value?.id : null
    const address = formData.value.address.trim()
    const payload = {
      customer_number: formData.value.customer_number.trim(),
      name: formData.value.name.trim(),
      email: formData.value.email.trim() || null,
      phone: formData.value.phone.trim() || null,
      billing_address: address ? { line1: address } : null,
      is_active: formData.value.is_active,
    }

    try {
      const response = customerId
        ? await customerApi.update(auth.token, customerId, payload)
        : await customerApi.create(auth.token, payload)
      notice.value = response.message
      await fetchCustomers(customerId ? pagination.value.currentPage : 1)
      closeRightPane()
      return response.data
    } catch (requestError) {
      error.value = requestError.message || 'Unable to save this customer.'
      return null
    } finally {
      saving.value = false
    }
  }

  function syncCustomer(updatedCustomer) {
    customers.value = customers.value.map((customer) => customer.id === updatedCustomer.id
      ? { ...customer, ...updatedCustomer }
      : customer)
    if (selectedCustomer.value?.id === updatedCustomer.id) selectedCustomer.value = { ...selectedCustomer.value, ...updatedCustomer }
    if (customerDetail.value?.id === updatedCustomer.id) customerDetail.value = { ...customerDetail.value, ...updatedCustomer }
  }

  async function toggleCustomerStatus(customerId) {
    const customer = customers.value.find((item) => item.id === customerId)
    if (!customer || statusUpdatingIds.value.includes(customerId)) return

    const previousStatus = customer.is_active
    statusUpdatingIds.value.push(customerId)
    syncCustomer({ ...customer, is_active: !previousStatus })
    error.value = ''
    try {
      const response = await customerApi.update(auth.token, customerId, { is_active: !previousStatus })
      syncCustomer(response.data)
    } catch (requestError) {
      syncCustomer({ ...customer, is_active: previousStatus })
      error.value = requestError.message || 'Unable to update this customer status.'
    } finally {
      statusUpdatingIds.value = statusUpdatingIds.value.filter((id) => id !== customerId)
    }
  }

  async function deleteCustomer(customerId) {
    const customer = customers.value.find((item) => item.id === customerId)
    if (!customer) return false

    return confirmation.confirm({
      title: 'Delete customer?',
      message: `Deactivate ${customer.name} (${customer.customer_number})? This customer will no longer be available for new orders.`,
      confirmLabel: 'Delete customer',
      cancelLabel: 'Cancel',
      severity: 'danger',
      onConfirm: async () => {
        error.value = ''
        notice.value = ''
        try {
          const response = await customerApi.delete(auth.token, customerId)
          notice.value = response.message
          if (selectedCustomer.value?.id === customerId || customerDetail.value?.id === customerId) closeRightPane()
          const nextPage = customers.value.length === 1 && pagination.value.currentPage > 1
            ? pagination.value.currentPage - 1
            : pagination.value.currentPage
          await fetchCustomers(nextPage)
        } catch (requestError) {
          error.value = requestError.message || 'Unable to delete this customer.'
          throw requestError
        }
      },
    })
  }

  function formatDate(value, dateOnly = false) {
    if (!value) return '—'
    return new Intl.DateTimeFormat(undefined, dateOnly
      ? { year: 'numeric', month: 'short', day: 'numeric' }
      : { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
  }

  function formatCurrency(amount, customer = null) {
    return formatConfiguredCurrency(amount, {
      currency: customer?.currency || customerDetail.value?.currency || systemOptions.currency.code,
      symbol: customer?.currency_symbol || customerDetail.value?.currency_symbol || systemOptions.currency.symbol,
      locale: customer?.locale || customerDetail.value?.locale || systemOptions.currency.locale,
    })
  }

  function formatOrderValue(customer) {
    const totals = customer?.order_value_by_currency || []
    if (totals.length) return formatCurrency(totals.reduce((sum, item) => sum + Number(item.total || 0), 0), customer)
    return formatCurrency(customer?.total_order_value, customer)
  }

  function formatAddress(address) {
    if (!address) return '—'
    if (typeof address === 'string') return address
    return [address.line1, address.line2, address.city, address.state, address.postal_code, address.country]
      .filter(Boolean)
      .join(', ') || '—'
  }

  return {
    customers, customerDetail, filters, pagination, selectedCustomer, rightPaneMode, formMode, formData,
    loading, detailLoading, saving, statusUpdatingIds, error, listError, detailError, notice, statusOptions, canManageCustomers,
    fetchCustomers, fetchCustomerDetail, openCreateForm, openEditForm, openCustomerDetail,
    initialize, closeRightPane, setSorting, selectCustomerRow, changePage, applyFilters, resetFilters, saveCustomer, toggleCustomerStatus,
    deleteCustomer, formatDate, formatCurrency, formatOrderValue, formatAddress,
  }
})
