import { apiRequest } from '@/api/http'

export const dashboardApi = {
  overview(token, timeframe = 'day') {
    const query = new URLSearchParams({ timeframe })
    return apiRequest(`dashboard?${query}`, { token })
  },
}
