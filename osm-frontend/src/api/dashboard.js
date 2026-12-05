import { apiRequest } from './http'

export const dashboardApi = {
  async overview(token) {
    const [orders, customers, products] = await Promise.all([
      apiRequest('orders?per_page=6', { token }),
      apiRequest('customers?per_page=1', { token }),
      apiRequest('products?per_page=1', { token }),
    ])

    return {
      orders: orders.data,
      customers: customers.data?.total ?? customers.data?.data?.length ?? 0,
      products: products.data?.total ?? products.data?.data?.length ?? 0,
    }
  },
}
