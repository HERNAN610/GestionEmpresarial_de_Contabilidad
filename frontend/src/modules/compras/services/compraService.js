import api from '../../../services/api'

export function listarCompras() {
  return api.get('/compras').then((response) => response.data.compras)
}

export function obtenerCompra(id) {
  return api
    .get(`/compras/${encodeURIComponent(id)}`)
    .then((response) => response.data.compra)
}

export function registrarCompra(datos) {
  return api
    .post('/compras', datos)
    .then((response) => response.data.compra)
}
