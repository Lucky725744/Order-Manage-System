import { apiRequest } from '@/api/http'

export const auditLogApi = {
  list(token, { search, action, subjectType, actorId, page, perPage }) {
    const query = new URLSearchParams({ page: String(page), per_page: String(perPage) })
    if (search) query.set('search', search)
    if (action) query.set('action', action)
    if (subjectType) query.set('subject_type', subjectType)
    if (actorId) query.set('actor_id', String(actorId))
    return apiRequest(`audit-logs?${query}`, { token })
  },
}
