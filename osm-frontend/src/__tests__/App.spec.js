import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import { orderApi } from '@/features/orders/api/orderApi'
import { useOrderStore } from '@/stores/orderStore'
import { apiRequest } from '@/api/http'
import router from '@/router'

function localStorageMock() {
  const values = new Map()
  return {
    getItem: (key) => values.get(key) || null,
    setItem: (key, value) => values.set(key, String(value)),
    removeItem: (key) => values.delete(key),
  }
}

describe('OMS frontend request state', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.stubGlobal('localStorage', localStorageMock())
    vi.restoreAllMocks()
  })

  it('persists authenticated user permissions and clears session after a failed login', async () => {
    vi.stubGlobal('fetch', vi.fn()
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, data: {
        token: 'session-token',
        user: { id: 1, roles: [{ slug: 'manager', permissions: [{ slug: 'can-view-orders' }] }] },
      } }), { status: 200 }))
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: false, message: 'Invalid credentials.' }), { status: 401 })))

    const auth = useAuthStore()
    await auth.login({ email: 'manager@example.test', password: 'correct' })
    expect(auth.isAuthenticated).toBe(true)
    expect(auth.hasPermission('can-view-orders')).toBe(true)

    await expect(auth.login({ email: 'manager@example.test', password: 'wrong' })).rejects.toThrow('Invalid credentials.')
    expect(auth.isAuthenticated).toBe(false)
  })

  it('sends search and pagination parameters to order form selectors', async () => {
    const fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ success: true, data: { data: [], current_page: 2 } }), { status: 200 }))
    vi.stubGlobal('fetch', fetch)

    await orderApi.customers('token', { search: 'Acme', page: 2, perPage: 20 })
    expect(fetch.mock.calls[0][0]).toContain('search=Acme')
    expect(fetch.mock.calls[0][0]).toContain('page=2')
    expect(fetch.mock.calls[0][0]).toContain('per_page=20')
  })

  it('sends list filters and page state to the orders endpoint', async () => {
    const fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ success: true, data: { data: [] } }), { status: 200 }))
    vi.stubGlobal('fetch', fetch)

    await orderApi.list('token', { page: 3, perPage: 25, search: 'ORD-21', status: 'pending', sortBy: 'total_amount', sortDir: 'asc' })
    expect(fetch.mock.calls[0][0]).toContain('page=3')
    expect(fetch.mock.calls[0][0]).toContain('per_page=25')
    expect(fetch.mock.calls[0][0]).toContain('status=pending')
    expect(fetch.mock.calls[0][0]).toContain('sort=total_amount')
  })

  it('redirects unauthenticated visits to protected routes to login', async () => {
    await router.push('/orders')
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('redirects signed-in users away from routes they cannot access', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({
      success: true,
      data: { token: 'token', user: { id: 2, roles: [] } },
    }), { status: 200 })))
    const auth = useAuthStore()
    await auth.login({ email: 'staff@example.test', password: 'password' })
    await router.push('/customers')
    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('surfaces backend validation errors to form callers', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({
      success: false,
      message: 'The given data was invalid.',
      errors: { customer_id: ['Select a customer.'] },
    }), { status: 422 })))

    await expect(apiRequest('orders', { method: 'POST', body: '{}' })).rejects.toThrow('Select a customer.')
  })

  it('blocks the order wizard from advancing without a customer', () => {
    const store = useOrderStore()
    store.formData.customer_id = null
    expect(store.validateStep(0)).toBe(false)
    expect(store.formError).toBe('Select a customer.')

    store.formData.items[0] = { product_id: 1, quantity: '1.1' }
    expect(store.validateStep(1)).toBe(false)
    expect(store.formError).toContain('whole-number quantity')

    store.formMode = 'create'
    store.formData.order_date = '2000-01-01'
    expect(store.validateStep(3)).toBe(false)
    expect(store.formError).toBe('Order date cannot be in the past.')
  })
})
