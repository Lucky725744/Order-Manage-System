import { apiRequest } from '@/api/http'

export const productApi = {
  list(token, { page, perPage, search, status, stockStatus, sortBy, sortDir }) {
    const query = new URLSearchParams({
      page: String(page),
      per_page: String(perPage),
      sort_by: sortBy,
      sort_dir: sortDir,
    })
    if (search) query.set('search', search)
    if (status !== null) query.set('is_active', status ? '1' : '0')
    if (stockStatus) query.set('stock_status', stockStatus)
    return apiRequest(`products?${query}`, { token })
  },

  show(token, id) {
    return apiRequest(`products/${id}`, { token })
  },

  create(token, data) {
    return apiRequest('products', { token, method: 'POST', body: JSON.stringify(data) })
  },

  update(token, id, data) {
    return apiRequest(`products/${id}`, { token, method: 'PATCH', body: JSON.stringify(data) })
  },

  adjustStock(token, id, quantityDelta, reason) {
    return apiRequest(`products/${id}/inventory-adjustments`, {
      token,
      method: 'POST',
      body: JSON.stringify({ quantity_delta: quantityDelta, reason }),
    })
  },

  delete(token, id) {
    return apiRequest(`products/${id}`, { token, method: 'DELETE' })
  },
}
