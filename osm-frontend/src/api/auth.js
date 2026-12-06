import { apiRequest } from './http'

export const authApi = {
  login: (credentials) => apiRequest('login', { method: 'POST', body: JSON.stringify(credentials) }),
  me: (token) => apiRequest('me', { token }),
  logout: (token) => apiRequest('logout', { token, method: 'POST' }),
}
