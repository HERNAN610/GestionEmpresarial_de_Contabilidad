import api from '../../../services/api'

export function obtenerEstadisticas(filtros = {}) {
  const params = new URLSearchParams()
  Object.entries(filtros).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
      params.set(key, value)
    }
  })
  const query = params.toString()

  return api.get(`/estadisticas${query ? `?${query}` : ''}`).then((response) => response.data)
}

