import { apiRequest } from '@/api/http'

export const orderApi = {
  list(token, params) {
    const query = new URLSearchParams({
      page: String(params.page),
      per_page: String(params.perPage),
      sort: params.sortBy,
      direction: params.sortDir,
    })
    if (params.search) query.set('search', params.search)
    if (params.status) query.set('status', params.status)
    if (params.priority) query.set('priority', params.priority)
    if (params.customerId) query.set('customer_id', String(params.customerId))
    if (params.assigneeId) query.set('assigned_to', String(params.assigneeId))
    if (params.dateFrom) query.set('date_from', params.dateFrom)
    if (params.dateTo) query.set('date_to', params.dateTo)
    return apiRequest(`orders?${query}`, { token })
  },

  customers(token, { search = '', page = 1, perPage = 20 } = {}) {
    const query = new URLSearchParams({ per_page: String(perPage), page: String(page), is_active: '1', sort_by: 'name', sort_dir: 'asc' })
    if (search) query.set('search', search)
    return apiRequest(`customers?${query}`, { token })
  },

  products(token, { search = '', page = 1, perPage = 20 } = {}) {
    const query = new URLSearchParams({ per_page: String(perPage), page: String(page), is_active: '1', sort_by: 'name', sort_dir: 'asc' })
    if (search) query.set('search', search)
    return apiRequest(`products?${query}`, { token })
  },

  assignees(token, { search = '', page = 1, perPage = 20 } = {}) {
    const query = new URLSearchParams({ per_page: String(perPage), page: String(page) })
    if (search) query.set('search', search)
    return apiRequest(`orders/assignees?${query}`, { token })
  },

  show(token, orderId) {
    return apiRequest(`orders/${orderId}`, { token })
  },

  activity(token, orderId, cursor = null) {
    const query = new URLSearchParams({ per_page: '25' })
    if (cursor) query.set('cursor', cursor)
    return apiRequest(`orders/${orderId}/activity?${query}`, { token })
  },

  create(token, data) {
    return apiRequest('orders', { token, method: 'POST', body: JSON.stringify(data) })
  },

  update(token, orderId, data) {
    return apiRequest(`orders/${orderId}`, { token, method: 'PATCH', body: JSON.stringify(data) })
  },

  delete(token, orderId) {
    return apiRequest(`orders/${orderId}`, { token, method: 'DELETE' })
  },

  changeStatus(token, orderId, data) {
    return apiRequest(`orders/${orderId}/status`, { token, method: 'POST', body: JSON.stringify(data) })
  },

  returnOrder(token, orderId, items) {
    return apiRequest(`orders/${orderId}/return`, { token, method: 'POST', body: JSON.stringify({ items }) })
  },

  assign(token, orderId, assignedTo) {
    return apiRequest(`orders/${orderId}/assign`, {
      token,
      method: 'POST',
      body: JSON.stringify({ assigned_to: assignedTo }),
    })
  },

  notes(token, orderId) {
    return apiRequest(`orders/${orderId}/notes?per_page=100`, { token })
  },

  auditLogs(token, orderId) {
    const query = new URLSearchParams({
      subject_type: 'App\\Models\\Order',
      subject_id: String(orderId),
      per_page: '100',
    })
    return apiRequest(`audit-logs?${query}`, { token })
  },

  addNote(token, orderId, body) {
    return apiRequest(`orders/${orderId}/notes`, { token, method: 'POST', body: JSON.stringify({ body }) })
  },
}
