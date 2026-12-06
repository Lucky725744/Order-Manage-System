import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { metaApi } from '@/api/meta'
import { useAuthStore } from '@/stores/auth'
import { appConfig } from '@/config/appConfig'
import { setCurrencyConfig } from '@/utils/currencyHelper'
import { buildDropdownOptions, resolveStatusMeta, setStatusCatalog } from '@/utils/statusHelper'

function localDateString() {
  const date = new Date()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}

export const useSystemOptionsStore = defineStore('systemOptions', () => {
  const auth = useAuthStore()
  const currency = ref({
    code: appConfig.currency,
    symbol: appConfig.symbol,
    locale: appConfig.locale,
  })
  const orderStatuses = ref([])
  const entityStatuses = ref([])
  const priorities = ref([])
  const taxRate = ref(0)
  const currentDate = ref(localDateString())
  const transitions = ref({})
  const loaded = ref(false)
  const loading = ref(false)
  const error = ref('')
  let pendingFetch = null

  const orderStatusOptions = computed(() => buildDropdownOptions(orderStatuses.value))
  const priorityOptions = computed(() => buildDropdownOptions(priorities.value))
  const entityStatusOptions = computed(() => buildDropdownOptions(entityStatuses.value, true, 'All statuses'))
  const lifecycleSteps = computed(() => orderStatuses.value.filter((item) => item.value !== 'cancelled'))

  function applyOptions(data = {}) {
    const nextCurrency = {
      code: String(data.currency?.code || appConfig.currency).toUpperCase(),
      symbol: data.currency?.symbol || appConfig.symbol,
      locale: data.currency?.locale || appConfig.locale,
    }
    const nextStatuses = data.statuses || {}

    currency.value = nextCurrency
    orderStatuses.value = Array.isArray(nextStatuses.orders) ? nextStatuses.orders : []
    entityStatuses.value = Array.isArray(nextStatuses.entities) ? nextStatuses.entities : []
    priorities.value = Array.isArray(nextStatuses.priorities) ? nextStatuses.priorities : []
    taxRate.value = Number(data.tax_rate || 0)
    currentDate.value = data.current_date || localDateString()
    transitions.value = nextStatuses.transitions && typeof nextStatuses.transitions === 'object' ? nextStatuses.transitions : {}
    loaded.value = true

    setCurrencyConfig(nextCurrency)
    setStatusCatalog(nextStatuses)
  }

  function reset() {
    currency.value = {
      code: appConfig.currency,
      symbol: appConfig.symbol,
      locale: appConfig.locale,
    }
    orderStatuses.value = []
    entityStatuses.value = []
    priorities.value = []
    taxRate.value = 0
    currentDate.value = localDateString()
    transitions.value = {}
    loaded.value = false
    loading.value = false
    error.value = ''
    pendingFetch = null
    setCurrencyConfig(currency.value)
    setStatusCatalog({})
  }

  async function fetchOptions(force = false) {
    if (!auth.token) return null
    if (loaded.value && !force) return {
      currency: currency.value,
      statuses: {
        orders: orderStatuses.value,
        entities: entityStatuses.value,
        priorities: priorities.value,
        transitions: transitions.value,
      },
    }
    if (pendingFetch && !force) return pendingFetch

    loading.value = true
    error.value = ''
    pendingFetch = metaApi.options(auth.token)
      .then((response) => {
        applyOptions(response.data || {})
        return response.data
      })
      .catch((requestError) => {
        error.value = requestError.message || 'Unable to load system options.'
        return null
      })
      .finally(() => {
        loading.value = false
        pendingFetch = null
      })

    return pendingFetch
  }

  function getAllowedNextStatuses(status) {
    const key = String(status ?? '').toLowerCase()
    return [...(transitions.value[key] || [])]
  }

  function getStatusMeta(domain, status) {
    const definitions = domain === 'order'
      ? orderStatuses.value
      : domain === 'entity'
        ? entityStatuses.value
        : domain === 'priority'
          ? priorities.value
          : []
    return resolveStatusMeta(definitions, domain, status)
  }

  watch(() => auth.token, (token) => {
    if (!token) reset()
  })

  return {
    currency,
    orderStatuses,
    entityStatuses,
    priorities,
    taxRate,
    currentDate,
    transitions,
    loaded,
    loading,
    error,
    orderStatusOptions,
    priorityOptions,
    entityStatusOptions,
    lifecycleSteps,
    fetchOptions,
    applyOptions,
    reset,
    getAllowedNextStatuses,
    getStatusMeta,
  }
})
