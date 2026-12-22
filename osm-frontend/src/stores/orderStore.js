import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { orderApi } from '@/features/orders/api/orderApi'
import { useAuthStore } from '@/stores/auth'
import { useConfirmStore } from '@/stores/confirmStore'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'
import { showToast } from '@/utils/toast'
import { calculateLineTotal, formatCurrency as formatConfiguredCurrency, parseAmount } from '@/utils/currencyHelper'

const DEFAULT_PER_PAGE = 10

function emptyForm() {
  return {
    customer_id: null,
    items: [{ product_id: null, quantity: 1 }],
    discount_amount: '0.00',
    tax_rate: '0.0000',
    assigned_to: null,
    priority: 'normal',
    order_date: new Date().toISOString().slice(0, 10),
    notes: '',
  }
}

function normalizeOrder(order) {
  if (!order) return order
  const assignedRelation = order.assignedTo || (typeof order.assigned_to === 'object' ? order.assigned_to : null)
  const assignedId = typeof order.assigned_to === 'object' ? order.assigned_to?.id : order.assigned_to
  const histories = order.statusHistories || order.status_histories
  const orderNotes = order.notesHistory || order.notes_history
  return {
    ...order,
    assigned_to: assignedId || null,
    assignedTo: assignedRelation,
    statusHistories: histories?.map((history) => ({
      ...history,
      changedBy: history.changedBy || history.changed_by || null,
    })) || histories,
    notesHistory: orderNotes?.map((note) => ({ ...note, user: note.user })) || orderNotes,
  }
}

export const useOrderStore = defineStore('orders', () => {
  const auth = useAuthStore()
  const confirmation = useConfirmStore()
  const systemOptions = useSystemOptionsStore()
  const orders = ref([])
  const currentOrder = ref(null)
  const customers = ref([])
  const products = ref([])
  const assignees = ref([])
  const optionPages = ref({ customers: 1, products: 1, assignees: 1 })
  const optionHasMore = ref({ customers: false, products: false, assignees: false })
  const optionSearch = ref({ customers: '', products: '', assignees: '' })
  const optionRequestIds = ref({ customers: 0, products: 0, assignees: 0 })
  const filters = ref({
    search: '',
    status: null,
    priority: null,
    customerId: null,
    assigneeId: null,
    dateFrom: '',
    dateTo: '',
    sortBy: 'created_at',
    sortDir: 'desc',
  })
  const pagination = ref({ currentPage: 1, perPage: DEFAULT_PER_PAGE, total: 0 })
  const loading = ref(false)
  const detailLoading = ref(false)
  const referencesLoading = ref(false)
  const referencesError = ref('')
  const saving = ref(false)
  const workflowSaving = ref(false)
  const error = ref('')
  const listError = ref('')
  const formError = ref('')
  const notice = ref('')
  const formMode = ref('create')
  const formData = ref(emptyForm())
  const itemsChanged = ref(false)
  const wizardStep = ref(0)
  const notes = ref([])
  const auditLogs = ref([])
  const activityEvents = ref([])
  const activityCursor = ref(null)
  const activityHasMore = ref(false)
  const activityLoading = ref(false)
  const newNote = ref('')
  const statusDraft = ref('')
  const statusRemarks = ref('')
  const assigneeDraft = ref(null)

  const canCreate = computed(() => auth.hasPermission('can-create-orders'))
  const canUpdate = computed(() => auth.hasPermission('can-update-orders'))
  const canDelete = computed(() => auth.hasPermission('can-delete-orders'))
  const canAssign = computed(() => auth.hasPermission('can-assign-orders'))
  const canChangeStatus = computed(() => auth.hasPermission('can-change-order-status'))
  const canAddNotes = computed(() => auth.hasPermission('can-add-order-notes'))
  const canViewAuditLogs = computed(() => auth.hasPermission('can-view-audit-logs'))
  const canReturnOrder = computed(() => auth.hasRole('admin'))
  const isStaff = computed(() => auth.hasRole('staff'))
  const currencyCode = computed(() => currentOrder.value?.currency || systemOptions.currency.code)
  const minimumOrderDate = computed(() => systemOptions.currentDate)
  const priorities = computed(() => systemOptions.priorities.map((option) => option.value))
  const statuses = computed(() => systemOptions.orderStatuses.map((option) => option.value))
  const priorityOptions = computed(() => systemOptions.priorityOptions)
  const statusOptions = computed(() => systemOptions.orderStatusOptions)
  const availableTransitions = computed(() => {
    if (!currentOrder.value || !canChangeStatus.value) return []
    const transitions = Array.isArray(currentOrder.value.allowed_next_statuses)
      ? currentOrder.value.allowed_next_statuses
      : systemOptions.getAllowedNextStatuses(currentOrder.value.status)
      return transitions

    //if (!isStaff.value || auth.hasRole('admin')) return transitions // allowing admin to transition to any status, including processing and ready
    //return transitions.filter((status) => ['processing', 'ready'].includes(status))
  })
  const transitionOptions = computed(() => availableTransitions.value
    .filter((value) => value !== 'cancelled')
    .map((value) => ({ ...systemOptions.getStatusMeta('order', value), value })))
  const lineItems = computed(() => formData.value.items.map((item) => {
    const product = products.value.find((candidate) => candidate.id === Number(item.product_id))
    const existingItem = currentOrder.value?.items?.find((candidate) => candidate.product_id === Number(item.product_id))
    const unitPrice = Number(product?.unit_price ?? existingItem?.unit_price ?? 0)
    const quantity = Number(item.quantity || 0)
    const lineTotal = calculateLineTotal(quantity, unitPrice)
    return {
      ...item,
      product,
      sku: product?.sku || existingItem?.sku || '—',
      name: product?.name || existingItem?.product_name || 'Choose a product',
      unitPrice,
      lineTotal,
      currency: product?.currency || systemOptions.currency.code,
    }
  }))
  const subtotal = computed(() => {
    if (formMode.value === 'edit' && currentOrder.value) return parseAmount(currentOrder.value.subtotal)
    return Math.round(lineItems.value.reduce((total, item) => total + item.lineTotal, 0) * 100) / 100
  })
  const discountTotal = computed(() => parseAmount(formData.value.discount_amount))
  const taxTotal = computed(() => Math.round(Math.max(0, subtotal.value - discountTotal.value) * parseAmount(formData.value.tax_rate) / 100 * 100) / 100)
  const grandTotal = computed(() => calculateLineTotal(1, subtotal.value, discountTotal.value, taxTotal.value))

  async function fetchOrders(page = pagination.value.currentPage) {
    loading.value = true
    listError.value = ''
    try {
      const response = await orderApi.list(auth.token, {
        page,
        perPage: pagination.value.perPage,
        search: filters.value.search.trim(),
        status: filters.value.status,
        priority: filters.value.priority,
        customerId: filters.value.customerId,
        assigneeId: filters.value.assigneeId,
        dateFrom: filters.value.dateFrom,
        dateTo: filters.value.dateTo,
        sortBy: filters.value.sortBy,
        sortDir: filters.value.sortDir,
      })
      const result = response.data
      orders.value = (result.data || []).map(normalizeOrder)
      pagination.value = {
        currentPage: result.current_page || page,
        perPage: result.per_page || pagination.value.perPage,
        total: result.total || 0,
      }
    } catch (requestError) {
      listError.value = requestError.message || 'Unable to load orders.'
      showToast({ severity: 'error', summary: 'Orders could not be loaded', detail: listError.value })
    } finally {
      loading.value = false
    }
  }

  async function fetchFilterOptions() {
    const results = await Promise.allSettled([
      orderApi.customers(auth.token, { perPage: 20 }),
      orderApi.assignees(auth.token, { perPage: 20 }),
    ])
    if (results[0].status === 'fulfilled') {
      customers.value = results[0].value.data?.data || []
      optionHasMore.value.customers = (results[0].value.data?.current_page || 1) < (results[0].value.data?.last_page || 1)
    }
    if (results[1].status === 'fulfilled') {
      assignees.value = results[1].value.data?.data || []
      optionHasMore.value.assignees = (results[1].value.data?.current_page || 1) < (results[1].value.data?.last_page || 1)
    }
    retainCurrentAssignee()
  }

  function retainCurrentAssignee() {
    const assignedUser = currentOrder.value?.assignedTo
    if (assignedUser && !assignees.value.some((user) => user.id === assignedUser.id)) {
      assignees.value = [assignedUser, ...assignees.value]
    }
  }

  async function loadListPage() {
    await Promise.all([systemOptions.fetchOptions(), fetchFilterOptions(), fetchOrders(1)])
  }

  async function fetchFormOptions() {
    referencesLoading.value = true
    referencesError.value = ''
    try {
      optionPages.value = { customers: 1, products: 1, assignees: 1 }
      optionHasMore.value = { customers: false, products: false, assignees: false }
      const [customerResponse, productResponse, assigneeResponse] = await Promise.all([
        orderApi.customers(auth.token, { perPage: 20 }),
        orderApi.products(auth.token, { perPage: 20 }),
        canAssign.value ? orderApi.assignees(auth.token, { perPage: 20 }) : Promise.resolve({ data: { data: [] } }),
      ])
      customers.value = customerResponse.data?.data || []
      products.value = productResponse.data?.data || []
      assignees.value = assigneeResponse.data?.data || []
      optionHasMore.value = {
        customers: (customerResponse.data?.current_page || 1) < (customerResponse.data?.last_page || 1),
        products: (productResponse.data?.current_page || 1) < (productResponse.data?.last_page || 1),
        assignees: (assigneeResponse.data?.current_page || 1) < (assigneeResponse.data?.last_page || 1),
      }
      retainCurrentAssignee()
    } catch (requestError) {
      referencesError.value = requestError.message || 'Unable to load order form options.'
      showToast({ severity: 'error', summary: 'Order options could not be loaded', detail: referencesError.value })
    } finally {
      referencesLoading.value = false
    }
  }

  async function searchOptions(kind, search) {
    if (!['customers', 'products', 'assignees'].includes(kind)) return
    optionSearch.value[kind] = search || ''
    optionPages.value[kind] = 1
    const requestId = ++optionRequestIds.value[kind]
    const api = { customers: orderApi.customers, products: orderApi.products, assignees: orderApi.assignees }[kind]
    const response = await api(auth.token, { search: optionSearch.value[kind], page: 1, perPage: 20 })
    if (requestId !== optionRequestIds.value[kind]) return
    const values = response.data?.data || []
    if (kind === 'customers') customers.value = values
    if (kind === 'products') products.value = values
    if (kind === 'assignees') assignees.value = values
    optionHasMore.value[kind] = (response.data?.current_page || 1) < (response.data?.last_page || 1)
  }

  async function loadMoreOptions(kind) {
    if (!['customers', 'products', 'assignees'].includes(kind)) return
    if (!optionHasMore.value[kind]) return
    const page = optionPages.value[kind] + 1
    const api = { customers: orderApi.customers, products: orderApi.products, assignees: orderApi.assignees }[kind]
    const response = await api(auth.token, { search: optionSearch.value[kind], page, perPage: 20 })
    if (page !== optionPages.value[kind] + 1) return
    const values = response.data?.data || []
    if (kind === 'customers') customers.value = [...customers.value, ...values]
    if (kind === 'products') products.value = [...products.value, ...values]
    if (kind === 'assignees') assignees.value = [...assignees.value, ...values]
    optionPages.value[kind] = page
    optionHasMore.value[kind] = page < (response.data?.last_page || page)
  }

  async function fetchOrderById(orderId) {
    detailLoading.value = true
    error.value = ''
    try {
      const response = await orderApi.show(auth.token, orderId)
      currentOrder.value = normalizeOrder(response.data)
      statusDraft.value = ''
      statusRemarks.value = ''
      assigneeDraft.value = currentOrder.value.assigned_to || null
      return currentOrder.value
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load this order.'
      showToast({ severity: 'error', summary: 'Order could not be loaded', detail: error.value })
      currentOrder.value = null
      return null
    } finally {
      detailLoading.value = false
    }
  }

  async function fetchOrderNotes(orderId = currentOrder.value?.id) {
    if (!orderId) return
    try {
      const response = await orderApi.notes(auth.token, orderId)
      notes.value = response.data?.data || []
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load order notes.'
      showToast({ severity: 'error', summary: 'Notes could not be loaded', detail: error.value })
    }
  }

  async function fetchOrderAuditLogs(orderId = currentOrder.value?.id) {
    auditLogs.value = []
    if (!orderId || !canViewAuditLogs.value) return
    try {
      const response = await orderApi.auditLogs(auth.token, orderId)
      auditLogs.value = response.data?.data || []
    } catch (requestError) {
      showToast({ severity: 'error', summary: 'Order activity could not be loaded', detail: requestError.message || 'Unable to load order activity.' })
    }
  }

  async function fetchOrderActivity(orderId = currentOrder.value?.id, append = false) {
    if (!orderId) return
    activityLoading.value = true
    try {
      const response = await orderApi.activity(auth.token, orderId, append ? activityCursor.value : null)
      const result = response.data || {}
      activityEvents.value = append ? [...activityEvents.value, ...(result.events || [])] : (result.events || [])
      activityCursor.value = result.next_cursor || null
      activityHasMore.value = Boolean(result.has_more)
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load order activity.'
      showToast({ severity: 'error', summary: 'Order activity could not be loaded', detail: error.value })
    } finally {
      activityLoading.value = false
    }
  }

  async function loadOrderDetail(orderId) {
    notes.value = []
    auditLogs.value = []
    activityEvents.value = []
    activityCursor.value = null
    activityHasMore.value = false
    notice.value = ''
    currentOrder.value = null
    await Promise.all([systemOptions.fetchOptions(), fetchOrderById(orderId), fetchFilterOptions()])
    if (currentOrder.value?.id === Number(orderId)) {
      await fetchOrderActivity(orderId)
    }
  }

  async function initializeForm(mode = 'create', orderId = null) {
    formMode.value = mode
    wizardStep.value = 0
    itemsChanged.value = false
    formError.value = ''
    error.value = ''
    referencesError.value = ''
    await systemOptions.fetchOptions(mode === 'create')
    if (mode === 'edit' && orderId) {
      currentOrder.value = null
      const order = await fetchOrderById(orderId)
      if (!order) return
    }
    await fetchFormOptions()
    if (mode === 'edit' && currentOrder.value) {
      formData.value = {
        customer_id: currentOrder.value.customer_id,
        items: (currentOrder.value.items || []).map((item) => ({
          product_id: item.product_id,
          quantity: item.quantity,
        })),
        discount_amount: currentOrder.value.discount_amount || '0.00',
        tax_rate: currentOrder.value.tax_rate || '0.0000',
        assigned_to: currentOrder.value.assigned_to || null,
        priority: currentOrder.value.priority || 'normal',
        order_date: currentOrder.value.order_date?.slice(0, 10) || '',
        notes: '',
      }
    } else {
      currentOrder.value = null
      formData.value = emptyForm()
      formData.value.order_date = systemOptions.currentDate
      formData.value.tax_rate = Number(systemOptions.taxRate || 0).toFixed(4)
    }
  }

  function resetFilters() {
    filters.value = {
      search: '', status: null, priority: null, customerId: null, assigneeId: null,
      dateFrom: '', dateTo: '', sortBy: 'created_at', sortDir: 'desc',
    }
    pagination.value.currentPage = 1
    return fetchOrders(1)
  }

  function applyFilters() {
    pagination.value.currentPage = 1
    return fetchOrders(1)
  }

  function changePage(page, perPage = pagination.value.perPage) {
    pagination.value.perPage = perPage
    return fetchOrders(page)
  }

  function setSorting(sortField, sortOrder) {
    const sortableFields = ['created_at', 'order_date', 'total_amount', 'status', 'priority', 'customer_id']
    if (!sortableFields.includes(sortField)) return
    filters.value.sortBy = sortField
    filters.value.sortDir = sortOrder === 1 ? 'asc' : 'desc'
    pagination.value.currentPage = 1
    return fetchOrders(1)
  }

  function addLineItem() {
    formData.value.items.push({ product_id: null, quantity: 1 })
    itemsChanged.value = true
  }

  function removeLineItem(index) {
    if (formData.value.items.length > 1) {
      formData.value.items.splice(index, 1)
      itemsChanged.value = true
    }
  }

  function setLineProduct(index, productId) {
    const item = formData.value.items[index]
    const product = products.value.find((candidate) => candidate.id === Number(productId))
    if (item) {
      item.product_id = product ? product.id : null
      itemsChanged.value = true
    }
  }

  function setLineQuantity(index, quantity) {
    const item = formData.value.items[index]
    if (!item) return
    item.quantity = quantity
    itemsChanged.value = true
  }

  function validateStep(step = wizardStep.value) {
    formError.value = ''
    if (step === 0) {
      if (!formData.value.customer_id) formError.value = 'Select a customer.'
    } else if (step === 1 && formMode.value === 'edit' && !itemsChanged.value) {
      return true
    } else if (step === 1) {
      if (!formData.value.items.length || formData.value.items.some((item) => !item.product_id || !Number.isInteger(Number(item.quantity)) || Number(item.quantity) < 1)) {
        formError.value = 'Choose a product and enter a whole-number quantity of at least one for every line.'
      } else if (new Set(formData.value.items.map((item) => Number(item.product_id))).size !== formData.value.items.length) {
        formError.value = 'Each product can only appear once. Update its quantity instead.'
      }
    } else if (step === 2) {
      if (discountTotal.value < 0 || discountTotal.value > subtotal.value) formError.value = 'Discount must be between zero and the subtotal.'
    } else if (step === 3 && !formData.value.order_date) {
      formError.value = 'Choose an order date.'
    } else if (step === 3 && formMode.value === 'create' && formData.value.order_date < systemOptions.currentDate) {
      formError.value = 'Order date cannot be in the past.'
    }
    if (formError.value) showToast({ severity: 'error', summary: 'Check the order details', detail: formError.value })
    return !formError.value
  }

  function nextStep() {
    if (!validateStep()) return
    wizardStep.value = Math.min(wizardStep.value + 1, 4)
  }

  function previousStep() {
    formError.value = ''
    wizardStep.value = Math.max(wizardStep.value - 1, 0)
  }

  function getOrderPayload() {
    const payload = {
      customer_id: Number(formData.value.customer_id),
      order_date: formData.value.order_date,
      priority: formData.value.priority,
      discount_amount: Number(formData.value.discount_amount || 0).toFixed(2),
      tax_rate: Number(formData.value.tax_rate || 0).toFixed(4),
    }
    if (canAssign.value) payload.assigned_to = formData.value.assigned_to || null
    if (formMode.value === 'create' && canAddNotes.value && formData.value.notes.trim()) payload.notes = formData.value.notes.trim()
    if (formMode.value === 'edit' && itemsChanged.value) {
      payload.items = formData.value.items.map((item) => ({
        product_id: Number(item.product_id),
        quantity: Number(item.quantity),
      }))
    }
    return payload
  }

  async function createOrder() {
    if (!validateStep(0) || !validateStep(1) || !validateStep(2) || !validateStep(3)) return null
    saving.value = true
    formError.value = ''
    try {
      const payload = {
        ...getOrderPayload(),
        items: formData.value.items.map((item) => ({
          product_id: Number(item.product_id),
          quantity: Number(item.quantity),
        })),
      }
      const response = await orderApi.create(auth.token, payload)
      currentOrder.value = response.data
      notice.value = response.message
      showToast({ severity: 'success', summary: 'Order created', detail: response.message })
      await fetchOrderById(response.data.id)
      return currentOrder.value || response.data
    } catch (requestError) {
      formError.value = requestError.message || 'Unable to create this order.'
      showToast({ severity: 'error', summary: 'Order could not be created', detail: formError.value })
      return null
    } finally {
      saving.value = false
    }
  }

  async function updateOrder() {
    if (!currentOrder.value || !validateStep(0) || !validateStep(1) || !validateStep(2) || !validateStep(3)) return null
    saving.value = true
    formError.value = ''
    try {
      const response = await orderApi.update(auth.token, currentOrder.value.id, getOrderPayload())
      await fetchOrderById(currentOrder.value.id)
      notice.value = response.message
      showToast({ severity: 'success', summary: 'Order updated', detail: response.message })
      return currentOrder.value
    } catch (requestError) {
      formError.value = requestError.message || 'Unable to update this order.'
      showToast({ severity: 'error', summary: 'Order could not be updated', detail: formError.value })
      return null
    } finally {
      saving.value = false
    }
  }

  function submitWizard() {
    return formMode.value === 'create' ? createOrder() : updateOrder()
  }

  async function changeOrderStatus(status, remarks = '') {
    if (!currentOrder.value || !availableTransitions.value.includes(status)) return null
    workflowSaving.value = true
    error.value = ''
    try {
      const response = await orderApi.changeStatus(auth.token, currentOrder.value.id, { status, remarks: remarks.trim() || null })
      await fetchOrderById(currentOrder.value.id)
      await fetchOrders(pagination.value.currentPage)
      statusDraft.value = ''
      statusRemarks.value = ''
      notice.value = response.message
      showToast({ severity: 'success', summary: 'Order status updated', detail: response.message })
      return currentOrder.value
    } catch (requestError) {
      error.value = requestError.message || 'Unable to change order status.'
      showToast({ severity: 'error', summary: 'Status could not be changed', detail: error.value })
      return null
    } finally {
      workflowSaving.value = false
    }
  }

  async function assignOrder(assignedTo = assigneeDraft.value) {
    if (!currentOrder.value || !canAssign.value) return null
    workflowSaving.value = true
    error.value = ''
    try {
      const response = await orderApi.assign(auth.token, currentOrder.value.id, assignedTo || null)
      await fetchOrderById(currentOrder.value.id)
      await fetchOrders(pagination.value.currentPage)
      notice.value = response.message
      showToast({ severity: 'success', summary: 'Order assignment updated', detail: response.message })
      return currentOrder.value
    } catch (requestError) {
      error.value = requestError.message || 'Unable to assign this order.'
      showToast({ severity: 'error', summary: 'Order could not be assigned', detail: error.value })
      return null
    } finally {
      workflowSaving.value = false
    }
  }

  async function returnCompletedOrder(selectedItem = null) {
    if (!currentOrder.value || currentOrder.value.status !== 'completed' || !canReturnOrder.value) return null
    const returnItems = selectedItem
      ? [{ item_id: selectedItem.id, quantity: Number(selectedItem.quantity) - Number(selectedItem.returned_quantity || 0) }]
      : (currentOrder.value.items || []).filter((item) => Number(item.quantity) > Number(item.returned_quantity || 0)).map((item) => ({ item_id: item.id, quantity: Number(item.quantity) - Number(item.returned_quantity || 0) }))
    if (!returnItems.length) return null
    const returnValue = selectedItem
      ? Number(selectedItem.line_total) * returnItems[0].quantity / Number(selectedItem.quantity)
      : (currentOrder.value.items || []).reduce((sum, item) => sum + Number(item.line_total) * (Number(item.quantity) - Number(item.returned_quantity || 0)) / Number(item.quantity), 0)
    return confirmation.confirm({
      title: 'Return this order?',
      message: `Return ${selectedItem ? selectedItem.product_name : 'all remaining items'} from ${currentOrder.value.order_number}? This will restore the selected quantity to stock and record a refund of ${formatCurrency(returnValue, currentOrder.value.currency)}. Issue the refund through your payment provider.`,
      confirmLabel: selectedItem ? 'Return product' : 'Return all items', cancelLabel: 'Cancel', severity: 'warning',
      onConfirm: async () => {
        workflowSaving.value = true
        try {
          const id = currentOrder.value.id
          const response = await orderApi.returnOrder(auth.token, id, returnItems)
          await loadOrderDetail(id)
          await fetchOrders(pagination.value.currentPage)
          showToast({ severity: 'success', summary: 'Order returned', detail: response.message })
        } catch (requestError) {
          throw new Error(requestError.message || 'Unable to return this order.')
        } finally {
          workflowSaving.value = false
        }
      },
    })
  }

  async function cancelOrder(remarks = statusRemarks.value) {
    if (!currentOrder.value || !availableTransitions.value.includes('cancelled')) return null
    return confirmation.confirm({
      title: 'Cancel this order?',
      message: `Cancel ${currentOrder.value.order_number}? This will update its status and may restore reserved inventory.`,
      confirmLabel: 'Cancel order',
      cancelLabel: 'Keep order',
      severity: 'warning',
      onConfirm: async () => {
        const result = await changeOrderStatus('cancelled', remarks)
        if (!result) throw new Error(error.value || 'Unable to cancel this order.')
      },
    })
  }

  async function addOrderNote(body = newNote.value) {
    if (!currentOrder.value || !canAddNotes.value || !body.trim()) return null
    workflowSaving.value = true
    error.value = ''
    try {
      const response = await orderApi.addNote(auth.token, currentOrder.value.id, body.trim())
      notes.value = [response.data, ...notes.value]
      newNote.value = ''
      notice.value = response.message
      showToast({ severity: 'success', summary: 'Note added', detail: response.message })
      return response.data
    } catch (requestError) {
      error.value = requestError.message || 'Unable to add this note.'
      showToast({ severity: 'error', summary: 'Note could not be added', detail: error.value })
      return null
    } finally {
      workflowSaving.value = false
    }
  }

  async function deleteOrder(orderId = currentOrder.value?.id) {
    const order = currentOrder.value?.id === orderId
      ? currentOrder.value
      : orders.value.find((item) => item.id === orderId)
    if (!order || !canDelete.value) return false

    return confirmation.confirm({
      title: 'Delete order?',
      message: `Delete order ${order.order_number}? Only draft and pending orders can be deleted.`,
      confirmLabel: 'Delete order',
      cancelLabel: 'Keep order',
      severity: 'danger',
      onConfirm: async () => {
        const response = await orderApi.delete(auth.token, orderId)
        if (currentOrder.value?.id === orderId) currentOrder.value = null
        await fetchOrders(pagination.value.currentPage)
        notice.value = response.message
        showToast({ severity: 'success', summary: 'Order deleted', detail: response.message })
      },
    })
  }

  function canEditOrder(order = currentOrder.value) {
    return Boolean(canUpdate.value && order && ['draft', 'pending'].includes(order.status))
  }

  function canDeleteOrder(order = currentOrder.value) {
    return Boolean(canDelete.value && order && ['draft', 'pending'].includes(order.status))
  }

  function getProduct(productId) {
    return products.value.find((product) => product.id === Number(productId)) || null
  }

  function formatCurrency(amount, currencyOverride = null) {
    return formatConfiguredCurrency(amount, {
      currency: currencyOverride || currentOrder.value?.currency || systemOptions.currency.code,
      symbol: currentOrder.value?.currency_symbol || systemOptions.currency.symbol,
      locale: currentOrder.value?.locale || systemOptions.currency.locale,
    })
  }

  function formatDate(value, dateOnly = false) {
    if (!value) return '—'
    const options = dateOnly
      ? { year: 'numeric', month: 'short', day: 'numeric' }
      : { dateStyle: 'medium', timeStyle: 'short' }
    return new Intl.DateTimeFormat(undefined, options).format(new Date(value))
  }

  function customerName(order) {
    return order?.customer?.name || order?.customer_snapshot?.name || 'Unknown customer'
  }

  function customerNameById(customerId) {
    return customers.value.find((customer) => customer.id === Number(customerId))?.name
      || currentOrder.value?.customer?.name
      || currentOrder.value?.customer_snapshot?.name
      || '—'
  }

  function assigneeNameById(userId) {
    if (!userId) return 'Unassigned'
    return assignees.value.find((user) => user.id === Number(userId))?.name
      || currentOrder.value?.assignedTo?.name
      || 'Unassigned'
  }

  function prioritySeverity(priority) {
    return systemOptions.getStatusMeta('priority', priority).severity
  }

  function statusSeverity(status) {
    return systemOptions.getStatusMeta('order', status).severity
  }

  function statusMeta(status) {
    return systemOptions.getStatusMeta('order', status)
  }

  function priorityMeta(priority) {
    return systemOptions.getStatusMeta('priority', priority)
  }

  return {
    orders, currentOrder, customers, products, assignees, optionHasMore, filters, pagination, loading, detailLoading,
    referencesLoading, referencesError, saving, workflowSaving, error, listError, formError, notice, formMode, formData,
    wizardStep, notes, auditLogs, activityEvents, activityHasMore, activityLoading, newNote, statusDraft, statusRemarks, assigneeDraft, canCreate, canUpdate,
    canDelete, canAssign, canChangeStatus, canAddNotes, canViewAuditLogs, canReturnOrder, isStaff, currencyCode, priorities, statuses, availableTransitions,
    priorityOptions, statusOptions, transitionOptions, lineItems, subtotal, discountTotal, taxTotal, grandTotal, itemsChanged, minimumOrderDate,
    fetchOrders, fetchFilterOptions, fetchFormOptions, searchOptions, loadMoreOptions, fetchOrderById, fetchOrderNotes, fetchOrderAuditLogs, fetchOrderActivity, loadOrderDetail, initializeForm,
    loadListPage, resetFilters, applyFilters, changePage, setSorting, addLineItem, removeLineItem, setLineProduct, setLineQuantity,
    validateStep, nextStep, previousStep, createOrder, updateOrder, submitWizard, changeOrderStatus,
    assignOrder, cancelOrder, returnCompletedOrder, addOrderNote, deleteOrder, canEditOrder, canDeleteOrder, getProduct,
    formatCurrency, formatDate, customerName, customerNameById, assigneeNameById, prioritySeverity, statusSeverity, statusMeta, priorityMeta,
  }
})
