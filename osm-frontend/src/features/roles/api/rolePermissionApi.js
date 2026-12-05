import { apiRequest } from '@/api/http'

export const rolePermissionApi = {
  roles(token) {
    return apiRequest('roles?per_page=100', { token })
  },

  permissions(token) {
    return apiRequest('permissions?per_page=100', { token })
  },

  createRole(token, data) {
    return apiRequest('roles', { token, method: 'POST', body: JSON.stringify(data) })
  },

  updateRole(token, roleId, data) {
    return apiRequest(`roles/${roleId}`, { token, method: 'PATCH', body: JSON.stringify(data) })
  },

  deleteRole(token, roleId) {
    return apiRequest(`roles/${roleId}`, { token, method: 'DELETE' })
  },
}
