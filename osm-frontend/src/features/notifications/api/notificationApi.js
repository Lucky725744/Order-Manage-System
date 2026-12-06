import { apiRequest } from '@/api/http'

export const notificationApi = {
  list(token, { filter, page, perPage }) {
    const query = new URLSearchParams({
      filter,
      page: String(page),
      per_page: String(perPage),
    })
    return apiRequest(`notifications?${query}`, { token })
  },

  markRead(token, notificationId) {
    return apiRequest(`notifications/${notificationId}/read`, { token, method: 'PATCH' })
  },

  markAllRead(token) {
    return apiRequest('notifications/read-all', { token, method: 'PATCH' })
  },
}
