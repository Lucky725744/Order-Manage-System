import { appConfig } from '@/config/appConfig'

let activeCurrencyConfig = {
  code: appConfig.currency,
  locale: appConfig.locale,
  symbol: appConfig.symbol,
}

export function setCurrencyConfig(config = {}) {
  activeCurrencyConfig = {
    code: String(config?.code || appConfig.currency).toUpperCase(),
    locale: config?.locale || appConfig.locale,
    symbol: config?.symbol || appConfig.symbol,
  }
}

export function getCurrencyConfig() {
  return { ...activeCurrencyConfig }
}

export function parseAmount(value) {
  if (typeof value === 'number') return Number.isFinite(value) ? value : 0
  const normalized = String(value ?? '').replace(/,/g, '').replace(/[^\d.-]/g, '')
  const amount = Number.parseFloat(normalized)
  return Number.isFinite(amount) ? amount : 0
}

export function formatCurrency(amount, options = {}) {
  const value = parseAmount(amount)
  const currency = String(options.currency || activeCurrencyConfig.code || appConfig.currency).toUpperCase()
  const locale = options.locale || activeCurrencyConfig.locale || appConfig.locale
  const symbol = options.symbol || activeCurrencyConfig.symbol || appConfig.symbol
  const { locale: _locale, symbol: _symbol, ...intlOptions } = options
  const formatOptions = {
    style: 'currency',
    maximumFractionDigits: 2,
    ...intlOptions,
    currency,
    currencyDisplay: 'symbol',
  }

  try {
    return new Intl.NumberFormat(locale, formatOptions).format(value)
  } catch {
    return `${symbol}${value.toFixed(2)}`
  }
}

export function calculateLineTotal(quantity, unitPrice, discount = 0, tax = 0) {
  const subtotal = parseAmount(quantity) * parseAmount(unitPrice)
  return Math.round(Math.max(0, subtotal - parseAmount(discount) + parseAmount(tax)) * 100) / 100
}

export function getCurrencySymbol() {
  return activeCurrencyConfig.symbol
}
