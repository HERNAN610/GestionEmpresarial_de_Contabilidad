export function formatCurrency(value, currency = 'EUR', locale = 'es-ES') {
  return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(Number(value) || 0)
}

export default formatCurrency
