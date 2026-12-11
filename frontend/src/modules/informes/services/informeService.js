import api from '../../../services/api'

export function generarInforme(tipo, filtros = {}) {
  const params = new URLSearchParams()
  Object.entries(filtros).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
      params.set(key, value)
    }
  })
  const query = params.toString()

  return api
    .get(`/informes/${encodeURIComponent(tipo)}${query ? `?${query}` : ''}`)
    .then((response) => response.data)
}

export function obtenerCatalogos() {
  return api.get('/informes/catalogos').then((response) => response.data)
}

export function obtenerDetalle(tipo, id) {
  return api
    .get(`/informes/${encodeURIComponent(tipo)}/${encodeURIComponent(id)}`)
    .then((response) => response.data)
}

