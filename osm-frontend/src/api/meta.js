import { apiRequest } from '@/api/http'

export const metaApi = {
  options(token) {
    return apiRequest('meta/options', { token })
  },
}
