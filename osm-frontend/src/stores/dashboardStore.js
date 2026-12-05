import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { dashboardApi } from '@/api/dashboard'
import { useAuthStore } from '@/stores/auth'
import { showToast } from '@/utils/toast'

const EMPTY_METRICS = {
  totalOrders: 0,
  pendingOrders: 0,
  confirmedOrders: 0,
  processingOrders: 0,
  completedOrders: 0,
  cancelledOrders: 0,
  totalRevenue: 0,
  averageOrderValue: 0,
  totalCustomers: 0,
  totalProducts: 0,
}

const METRIC_KEYS = {
  totalOrders: 'total_orders',
  pendingOrders: 'pending_orders',
  confirmedOrders: 'confirmed_orders',
  processingOrders: 'processing_orders',
  completedOrders: 'completed_orders',
  cancelledOrders: 'cancelled_orders',
  totalRevenue: 'total_revenue',
  averageOrderValue: 'average_order_value',
  totalCustomers: 'total_customers',
  totalProducts: 'total_products',
}

export const useDashboardStore = defineStore('dashboard', () => {
  const auth = useAuthStore()
  const metrics = ref({ ...EMPTY_METRICS })
  const statusDistribution = ref([])
  const revenueTrend = ref({ day: [], week: [], month: [] })
  const recentOrders = ref([])
  const currency = ref('USD')
  const timeframe = ref('day')
  const loading = ref(false)
  const loaded = ref(false)
  const error = ref('')

  const metricValues = Object.fromEntries(Object.keys(EMPTY_METRICS).map((key) => [key, computed(() => metrics.value[key])]))

  async function fetchDashboard(nextTimeframe = timeframe.value) {
    timeframe.value = nextTimeframe
    loading.value = true
    error.value = ''
    try {
      const response = await dashboardApi.overview(auth.token, timeframe.value)
      const data = response.data || {}
      metrics.value = Object.fromEntries(Object.entries(METRIC_KEYS).map(([key, apiKey]) => [
        key,
        Number(data.metrics?.[apiKey] || 0),
      ]))
      statusDistribution.value = data.status_distribution || []
      revenueTrend.value = { ...revenueTrend.value, [timeframe.value]: data.revenue_trend?.points || [] }
      recentOrders.value = data.recent_orders || []
      currency.value = data.currency || 'USD'
      loaded.value = true
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load dashboard data.'
      showToast({ severity: 'error', summary: 'Dashboard could not be loaded', detail: error.value })
    } finally {
      loading.value = false
    }
  }

  return {
    metrics,
    ...metricValues,
    statusDistribution,
    revenueTrend,
    recentOrders,
    currency,
    timeframe,
    loading,
    loaded,
    error,
    fetchDashboard,
    setTimeframe: fetchDashboard,
  }
})
