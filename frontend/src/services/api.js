const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '')

export class ApiError extends Error {
  constructor(message, status, data = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.data = data
  }
}

async function request(path, { method = 'GET', body, headers = {} } = {}) {
  const normalizedPath = String(path).replace(/^\/+/, '')
  const response = await fetch(`${API_BASE_URL}/${normalizedPath}`, {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
      ...headers,
    },
    ...(body === undefined ? {} : { body: JSON.stringify(body) }),
  })

  const contentType = response.headers.get('content-type') || ''
  if (!contentType.toLowerCase().includes('application/json')) {
    throw new ApiError('El backend devolvió una respuesta que no es JSON.', response.status)
  }

  const payload = await response.json()
  if (!response.ok || payload?.success === false) {
    throw new ApiError(
      payload?.message || `La solicitud falló (${response.status}).`,
      response.status,
      payload?.data ?? null,
    )
  }

  return payload
}

export const api = {
  get(path, options) {
    return request(path, options)
  },
  post(path, body, options = {}) {
    return request(path, { ...options, method: 'POST', body })
  },
  put(path, body, options = {}) {
    return request(path, { ...options, method: 'PUT', body })
  },
  delete(path, body, options = {}) {
    return request(path, { ...options, method: 'DELETE', body })
  },
}

export default api
