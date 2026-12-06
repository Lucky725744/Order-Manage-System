import { apiRequest } from '@/api/http'

export const userApi = {
  async list(token, { page, perPage, search, roleId, isActive }) {
    const query = new URLSearchParams({ page: String(page), per_page: String(perPage) })
    if (search) query.set('search', search)
    if (roleId !== null) query.set('role_id', String(roleId))
    if (isActive !== null) query.set('is_active', isActive ? '1' : '0')

    return apiRequest(`users?${query}`, { token })
  },

  async roles(token) {
    return apiRequest('roles?per_page=100', { token })
  },

  async create(token, data) {
    return apiRequest('users', { token, method: 'POST', body: JSON.stringify(data) })
  },

  async show(token, id) {
    return apiRequest(`users/${id}`, { token })
  },

  async update(token, id, data) {
    return apiRequest(`users/${id}`, { token, method: 'PATCH', body: JSON.stringify(data) })
  },

  async delete(token, id) {
    return apiRequest(`users/${id}`, { token, method: 'DELETE' })
  },
}
