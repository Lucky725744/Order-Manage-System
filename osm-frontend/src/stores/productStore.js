import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { productApi } from '@/features/products/api/productApi'
import { useAuthStore } from '@/stores/auth'
import { useConfirmStore } from '@/stores/confirmStore'
import { useSystemOptionsStore } from '@/stores/systemOptionsStore'
import { formatCurrency as formatConfiguredCurrency, parseAmount } from '@/utils/currencyHelper'

const DEFAULT_PER_PAGE = 10
const LOW_STOCK_THRESHOLD = 10
const emptyForm = () => ({
  sku: '',
  name: '',
  description: '',
  unit_price: '',
  stock_quantity: '0',
  is_active: true,
})

export const useProductStore = defineStore('products', () => {
  const auth = useAuthStore()
  const confirmation = useConfirmStore()
  const systemOptions = useSystemOptionsStore()
  const canManageProducts = computed(() => auth.hasPermission('can-manage-products'))
  const canAdjustInventory = computed(() => auth.hasPermission('can-adjust-inventory'))
  const products = ref([])
  const selectedProduct = ref(null)
  const productDetail = ref(null)
  const filters = ref({ search: '', status: null, stockStatus: null, sortBy: 'name', sortDir: 'asc' })
  const pagination = ref({ currentPage: 1, perPage: DEFAULT_PER_PAGE, total: 0 })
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
  const lowStockThreshold = LOW_STOCK_THRESHOLD
  const currencyCode = computed(() => productDetail.value?.currency || systemOptions.currency.code)
  const statusOptions = computed(() => systemOptions.entityStatusOptions)
  const stockStatusOptions = [
    { label: 'All stock levels', value: null },
    { label: `Low stock (≤ ${LOW_STOCK_THRESHOLD})`, value: 'low_stock' },
    { label: `In stock (> ${LOW_STOCK_THRESHOLD})`, value: 'in_stock' },
  ]

  async function fetchProducts(page = pagination.value.currentPage) {
    loading.value = true
    listError.value = ''
    try {
      const response = await productApi.list(auth.token, {
        page,
        perPage: pagination.value.perPage,
        search: filters.value.search.trim(),
        status: filters.value.status,
        stockStatus: filters.value.stockStatus,
        sortBy: filters.value.sortBy,
        sortDir: filters.value.sortDir,
      })
      const result = response.data
      products.value = result.data || []
      pagination.value = {
        currentPage: result.current_page || page,
        perPage: result.per_page || pagination.value.perPage,
        total: result.total || 0,
      }
    } catch (requestError) {
      listError.value = requestError.message || 'Unable to load products.'
    } finally {
      loading.value = false
    }
  }

  async function fetchProductDetail(productId) {
    detailLoading.value = true
    detailError.value = ''
    try {
      const response = await productApi.show(auth.token, productId)
      productDetail.value = response.data
      selectedProduct.value = response.data
      syncProduct(response.data)
      return response.data
    } catch (requestError) {
      detailError.value = requestError.message || 'Unable to load product details.'
      productDetail.value = null
      return null
    } finally {
      detailLoading.value = false
    }
  }

  async function initialize(editProductId = null) {
    await Promise.all([systemOptions.fetchOptions(), fetchProducts(1)])
    if (!editProductId) return
    const product = await fetchProductDetail(editProductId)
    if (product && canManageProducts.value) openEditForm(product)
  }

  function setFormData(product = null) {
    formData.value = {
      sku: product?.sku || '',
      name: product?.name || '',
      description: product?.description || '',
      unit_price: product?.unit_price ?? '',
      stock_quantity: product?.stock_quantity ?? '0',
      is_active: product?.is_active ?? true,
    }
  }

  function openCreateForm() {
    selectedProduct.value = null
    productDetail.value = null
    formMode.value = 'create'
    setFormData()
    rightPaneMode.value = 'form'
    error.value = ''
    detailError.value = ''
    listError.value = ''
    notice.value = ''
  }

  function openEditForm(product) {
    selectedProduct.value = product
    productDetail.value = null
    formMode.value = 'edit'
    setFormData(product)
    rightPaneMode.value = 'form'
    error.value = ''
    detailError.value = ''
    listError.value = ''
    notice.value = ''
  }

  async function openProductDetail(product) {
    selectedProduct.value = product
    productDetail.value = product
    rightPaneMode.value = 'detail'
    error.value = ''
    detailError.value = ''
    notice.value = ''
    await fetchProductDetail(product.id)
  }

  function closeRightPane() {
    rightPaneMode.value = null
    formMode.value = 'create'
    selectedProduct.value = null
    productDetail.value = null
    formData.value = emptyForm()
    error.value = ''
    detailError.value = ''
  }

  function setSorting(sortField, sortOrder) {
    const sortableFields = ['sku', 'name', 'unit_price', 'stock_quantity']
    if (!sortableFields.includes(sortField)) return
    filters.value.sortBy = sortField
    filters.value.sortDir = sortOrder === 1 ? 'asc' : 'desc'
    pagination.value.currentPage = 1
    return fetchProducts(1)
  }

  function changePage(page, perPage = pagination.value.perPage) {
    pagination.value.perPage = perPage
    return fetchProducts(page)
  }

  function applyFilters() {
    pagination.value.currentPage = 1
    return fetchProducts(1)
  }

  function resetFilters() {
    filters.value = { search: '', status: null, stockStatus: null, sortBy: 'name', sortDir: 'asc' }
    return applyFilters()
  }

  function selectProductRow(product) {
    if (canManageProducts.value) return openEditForm(product)
    return openProductDetail(product)
  }

  function validateForm() {
    if (!formData.value.name.trim()) {
      error.value = 'Enter the product name.'
      return false
    }
    if (!Number.isFinite(parseAmount(formData.value.unit_price)) || parseAmount(formData.value.unit_price) < 0) {
      error.value = 'Enter a valid price.'
      return false
    }
    if (String(formData.value.stock_quantity).trim() === '' || !Number.isInteger(Number(formData.value.stock_quantity)) || Number(formData.value.stock_quantity) < 0) {
      error.value = 'Enter a whole-number stock quantity.'
      return false
    }
    return true
  }

  async function saveProduct() {
    error.value = ''
    notice.value = ''
    if (!validateForm()) return null

    const productId = formMode.value === 'edit' ? selectedProduct.value?.id : null
    const stockDelta = Number(formData.value.stock_quantity) - Number(selectedProduct.value?.stock_quantity || 0)
    if (productId && stockDelta !== 0 && !canAdjustInventory.value) {
      error.value = 'You do not have permission to adjust inventory.'
      return null
    }

    saving.value = true
    const payload = {
      name: formData.value.name.trim(),
      description: formData.value.description.trim() || null,
      unit_price: Number(formData.value.unit_price).toFixed(2),
      is_active: formData.value.is_active,
      stock_quantity: Number(formData.value.stock_quantity),
    }

    try {
      let response
      if (productId) {
        response = await productApi.update(auth.token, productId, payload)
        let updatedProduct = response.data
        syncProduct(updatedProduct)
        if (stockDelta !== 0) {
          let adjustment
          try {
            adjustment = await productApi.adjustStock(
              auth.token,
              productId,
              String(stockDelta),
              'Product form stock update',
            )
          } catch (adjustmentError) {
            error.value = `Product details were saved, but stock was not updated. ${adjustmentError.message}`
            return null
          }
          updatedProduct = { ...updatedProduct, ...adjustment.data.product }
        }
        syncProduct(updatedProduct)
        notice.value = response.message
      } else {
        response = await productApi.create(auth.token, {
          ...payload,
        })
        notice.value = response.message
      }

      await fetchProducts(productId ? pagination.value.currentPage : 1)
      closeRightPane()
      return response.data
    } catch (requestError) {
      error.value = requestError.message || 'Unable to save this product.'
      return null
    } finally {
      saving.value = false
    }
  }

  function syncProduct(updatedProduct) {
    products.value = products.value.map((product) => product.id === updatedProduct.id
      ? { ...product, ...updatedProduct }
      : product)
    if (selectedProduct.value?.id === updatedProduct.id) selectedProduct.value = { ...selectedProduct.value, ...updatedProduct }
    if (productDetail.value?.id === updatedProduct.id) productDetail.value = { ...productDetail.value, ...updatedProduct }
  }

  async function toggleProductStatus(productId) {
    const product = products.value.find((item) => item.id === productId)
    if (!product || statusUpdatingIds.value.includes(productId)) return

    const previousStatus = product.is_active
    statusUpdatingIds.value.push(productId)
    syncProduct({ ...product, is_active: !previousStatus })
    error.value = ''
    try {
      const response = await productApi.update(auth.token, productId, { is_active: !previousStatus })
      syncProduct(response.data)
    } catch (requestError) {
      syncProduct({ ...product, is_active: previousStatus })
      error.value = requestError.message || 'Unable to update product status.'
    } finally {
      statusUpdatingIds.value = statusUpdatingIds.value.filter((id) => id !== productId)
    }
  }

  async function deleteProduct(productId) {
    const product = products.value.find((item) => item.id === productId)
    if (!product) return false

    return confirmation.confirm({
      title: 'Delete product?',
      message: `Deactivate ${product.name} (${product.sku})? It will no longer be available for new orders.`,
      confirmLabel: 'Delete product',
      cancelLabel: 'Cancel',
      severity: 'danger',
      onConfirm: async () => {
        error.value = ''
        notice.value = ''
        try {
          const response = await productApi.delete(auth.token, productId)
          notice.value = response.message
          if (selectedProduct.value?.id === productId || productDetail.value?.id === productId) closeRightPane()
          const page = products.value.length === 1 && pagination.value.currentPage > 1
            ? pagination.value.currentPage - 1
            : pagination.value.currentPage
          await fetchProducts(page)
        } catch (requestError) {
          error.value = requestError.message || 'Unable to delete this product.'
          throw requestError
        }
      },
    })
  }

  function formatCurrency(amount, product = null) {
    return formatConfiguredCurrency(amount, {
      currency: product?.currency || productDetail.value?.currency || systemOptions.currency.code,
      symbol: product?.currency_symbol || productDetail.value?.currency_symbol || systemOptions.currency.symbol,
      locale: product?.locale || productDetail.value?.locale || systemOptions.currency.locale,
    })
  }

  function formatDate(value) {
    if (!value) return '—'
    return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
  }

  function stockStatus(quantity) {
    const stock = Number(quantity || 0)
    if (stock <= 0) return 'Out of stock'
    if (stock <= LOW_STOCK_THRESHOLD) return 'Low stock'
    return 'In stock'
  }

  function stockSeverity(quantity) {
    const stock = Number(quantity || 0)
    if (stock <= 0) return 'danger'
    if (stock <= LOW_STOCK_THRESHOLD) return 'warn'
    return 'success'
  }

  return {
    products, selectedProduct, productDetail, filters, pagination, rightPaneMode, formMode, formData,
    loading, detailLoading, saving, statusUpdatingIds, error, listError, detailError, notice,
    canManageProducts, canAdjustInventory, lowStockThreshold, currencyCode, statusOptions, stockStatusOptions,
    fetchProducts, fetchProductDetail, initialize, openCreateForm, openEditForm, openProductDetail,
    closeRightPane, setSorting, changePage, applyFilters, resetFilters, selectProductRow,
    saveProduct, toggleProductStatus, deleteProduct, formatCurrency, formatDate, stockStatus, stockSeverity,
  }
})
