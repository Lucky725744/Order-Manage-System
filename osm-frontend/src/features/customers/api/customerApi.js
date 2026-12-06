import { apiRequest } from '@/api/http'

export const customerApi = {
  list(token, { page, perPage, search, status, sortBy, sortDir }) {
    const query = new URLSearchParams({
      page: String(page),
      per_page: String(perPage),
      sort_by: sortBy,
      sort_dir: sortDir,
    })
    if (search) query.set('search', search)
    if (status !== null) query.set('is_active', status ? '1' : '0')
    return apiRequest(`customers?${query}`, { token })
  },

  show(token, id) {
    return apiRequest(`customers/${id}`, { token })
  },

  create(token, data) {
    return apiRequest('customers', { token, method: 'POST', body: JSON.stringify(data) })
  },

  update(token, id, data) {
    return apiRequest(`customers/${id}`, { token, method: 'PATCH', body: JSON.stringify(data) })
  },

  delete(token, id) {
    return apiRequest(`customers/${id}`, { token, method: 'DELETE' })
  },
}
