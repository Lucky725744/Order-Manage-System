import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { notificationApi } from '@/features/notifications/api/notificationApi'
import { useAuthStore } from '@/stores/auth'
import { showToast } from '@/utils/toast'

const PER_PAGE = 15

export const useNotificationStore = defineStore('notifications', () => {
  const auth = useAuthStore()
  const notifications = ref([])
  const filter = ref('all')
  const pagination = ref({ currentPage: 1, perPage: PER_PAGE, total: 0 })
  const unreadCount = ref(0)
  const loading = ref(false)
  const updating = ref(false)
  const error = ref('')
  const totalPages = computed(() => Math.max(1, Math.ceil(pagination.value.total / pagination.value.perPage)))

  async function fetchUnreadCount() {
    if (!auth.token) return

    try {
      const response = await notificationApi.list(auth.token, { filter: 'unread', page: 1, perPage: 1 })
      unreadCount.value = response.data.unread_count || 0
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load notifications.'
    }
  }

  async function fetchNotifications(page = pagination.value.currentPage) {
    loading.value = true
    error.value = ''
    try {
      const response = await notificationApi.list(auth.token, {
        filter: filter.value,
        page,
        perPage: pagination.value.perPage,
      })
      const result = response.data.notifications
      notifications.value = result.data || []
      unreadCount.value = response.data.unread_count || 0
      pagination.value = {
        currentPage: result.current_page || page,
        perPage: result.per_page || PER_PAGE,
        total: result.total || 0,
      }
    } catch (requestError) {
      error.value = requestError.message || 'Unable to load notifications.'
      showToast({ severity: 'error', summary: 'Notifications could not be loaded', detail: error.value })
    } finally {
      loading.value = false
    }
  }

  async function setFilter(nextFilter) {
    filter.value = nextFilter
    pagination.value.currentPage = 1
    return fetchNotifications(1)
  }

  async function markAsRead(notificationId) {
    const item = notifications.value.find((notification) => notification.id === notificationId)
    if (!item || item.read_at) return
    updating.value = true
    try {
      const response = await notificationApi.markRead(auth.token, notificationId)
      notifications.value = notifications.value.map((notification) => notification.id === notificationId ? response.data : notification)
      unreadCount.value = Math.max(0, unreadCount.value - 1)
    } catch (requestError) {
      showToast({ severity: 'error', summary: 'Notification could not be updated', detail: requestError.message || 'Unable to mark this notification as read.' })
    } finally {
      updating.value = false
    }
  }

  async function markAllAsRead() {
    if (!unreadCount.value) return
    updating.value = true
    try {
      await notificationApi.markAllRead(auth.token)
      const readAt = new Date().toISOString()
      notifications.value = notifications.value.map((notification) => ({ ...notification, read_at: notification.read_at || readAt }))
      unreadCount.value = 0
    } catch (requestError) {
      showToast({ severity: 'error', summary: 'Notifications could not be updated', detail: requestError.message || 'Unable to mark all notifications as read.' })
    } finally {
      updating.value = false
    }
  }

  function changePage(page) {
    if (page < 1 || page > totalPages.value || page === pagination.value.currentPage) return
    return fetchNotifications(page)
  }

  function title(notification) {
    if (notification.data?.title) return notification.data.title
    const type = notification.data?.action || notification.type?.split('\\').at(-1) || 'Notification'
    return type.replaceAll('_', ' ').replaceAll('.', ' ')
  }

  function description(notification) {
    return notification.data?.message
      || notification.data?.description
      || notification.data?.body
      || notification.data?.order_number
      || 'There is an update in your workspace.'
  }

  function target(notification) {
    if (notification.data?.url) return notification.data.url
    if (notification.data?.order_id) return { name: 'order-detail', params: { id: notification.data.order_id } }
    return null
  }

  function formatDate(value) {
    if (!value) return '—'
    return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
  }

  return {
    notifications, filter, pagination, unreadCount, loading, updating, error, totalPages,
    fetchUnreadCount, fetchNotifications, setFilter, markAsRead, markAllAsRead, changePage, title, description, target, formatDate,
  }
})
