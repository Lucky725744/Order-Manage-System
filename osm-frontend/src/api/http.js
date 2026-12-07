const defaultApiBaseUrl = import.meta.env.PROD ? `${window.location.origin}/api` : 'http://localhost:8000/api'
const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || defaultApiBaseUrl).replace(/\/$/, '')

export class ApiError extends Error {
  constructor(message, status, payload) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.payload = payload
  }
}

export async function apiRequest(path, { token, ...options } = {}) {
  const headers = new Headers(options.headers || {})
  headers.set('Accept', 'application/json')
  if (options.body && !(options.body instanceof FormData)) headers.set('Content-Type', 'application/json')
  if (token) headers.set('Authorization', `Bearer ${token}`)

  let response
  try {
    response = await fetch(`${API_BASE_URL}/${path.replace(/^\//, '')}`, { ...options, headers })
  } catch {
    throw new ApiError('Unable to connect to the server. Please try again.', 0, null)
  }

  const payload = await response.json().catch(() => null)
  if (!response.ok || payload?.success === false) {
    const validationMessage = Object.values(payload?.errors || {}).flat()[0]
    const message = validationMessage || payload?.message || 'The request could not be completed.'
    throw new ApiError(message, response.status, payload)
  }
  return payload
}

export { API_BASE_URL }
