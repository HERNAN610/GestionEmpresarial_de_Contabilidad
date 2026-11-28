export function setStorageItem(key, value) {
  if (!key) throw new TypeError('La clave de almacenamiento es obligatoria.')
  localStorage.setItem(key, JSON.stringify(value))
}

export function getStorageItem(key, fallback = null) {
  if (!key) throw new TypeError('La clave de almacenamiento es obligatoria.')
  const value = localStorage.getItem(key)
  return value === null ? fallback : JSON.parse(value)
}

export function removeStorageItem(key) {
  if (!key) throw new TypeError('La clave de almacenamiento es obligatoria.')
  localStorage.removeItem(key)
}
