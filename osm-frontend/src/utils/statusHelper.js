import { reactive } from 'vue'

const statusCatalog = reactive({
  orders: [],
  entities: [],
  priorities: [],
  transitions: {},
})

export function setStatusCatalog(statuses = {}) {
  statusCatalog.orders = Array.isArray(statuses.orders) ? statuses.orders : []
  statusCatalog.entities = Array.isArray(statuses.entities) ? statuses.entities : []
  statusCatalog.priorities = Array.isArray(statuses.priorities) ? statuses.priorities : []
  statusCatalog.transitions = statuses.transitions && typeof statuses.transitions === 'object' ? statuses.transitions : {}
}

export function buildDropdownOptions(definitions = [], includeAll = false, allLabel = 'All') {
  const options = definitions.map(({ label, value, severity, icon }) => ({ label, value, severity, icon }))
  return includeAll
    ? [{ label: allLabel, value: null, severity: 'secondary', icon: 'pi pi-list' }, ...options]
    : options
}

function normalizeEntityStatus(status) {
  const entityValue = String(status).toLowerCase()
  if (status === true || status === 1 || ['1', 'true', 'active'].includes(entityValue)) return true
  if (status === false || status === 0 || ['0', 'false', 'inactive'].includes(entityValue)) return false
  return null
}

function defaultLabel(value) {
  const text = String(value ?? '').trim()
  if (!text) return 'Unknown'
  return text.charAt(0).toUpperCase() + text.slice(1)
}

export function resolveStatusMeta(definitions, domain, status) {
  if (status === null || status === undefined || status === '') {
    return { value: status, key: 'unknown', label: 'Unknown', severity: 'secondary', icon: 'pi pi-question-circle' }
  }

  const normalized = domain === 'entity'
    ? normalizeEntityStatus(status)
    : String(status).toLowerCase()

  if (normalized === null) {
    return { value: status, key: 'unknown', label: String(status), severity: 'secondary', icon: 'pi pi-question-circle' }
  }

  const definition = (definitions || []).find((item) => (
    domain === 'entity'
      ? item.value === normalized
      : String(item.value).toLowerCase() === normalized
  ))

  if (definition) {
    const key = definition.key || (domain === 'entity' ? (normalized ? 'active' : 'inactive') : definition.value)
    return { ...definition, key }
  }

  const fallbackKey = domain === 'entity' ? (normalized ? 'active' : 'inactive') : normalized
  const fallbackLabel = domain === 'entity' ? (normalized ? 'Active' : 'Inactive') : defaultLabel(status)
  return {
    value: status,
    key: fallbackKey,
    label: fallbackLabel,
    severity: domain === 'entity' ? (normalized ? 'success' : 'secondary') : 'secondary',
    icon: 'pi pi-question-circle',
  }
}

export function getStatusMeta(domain, status) {
  const domainMap = {
    order: statusCatalog.orders,
    entity: statusCatalog.entities,
    priority: statusCatalog.priorities,
  }
  return resolveStatusMeta(domainMap[domain] || [], domain, status)
}
