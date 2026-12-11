import api from '../../../services/api'

export function listarMovimientos() {
  return api
    .get('/movimientos')
    .then((response) => response.data.movimientos)
}

export function obtenerMovimiento(id) {
  return api
    .get(`/movimientos/${encodeURIComponent(id)}`)
    .then((response) => response.data.movimiento)
}

export function listarCategorias(tipo) {
  return api
    .get(`/movimientos/categorias/${encodeURIComponent(tipo)}`)
    .then((response) => response.data.categorias)
}

export function registrarMovimiento(datos) {
  return api
    .post('/movimientos', datos)
    .then((response) => response.data.movimiento)
}

export function actualizarMovimiento(id, datos) {
  return api
    .put(`/movimientos/${encodeURIComponent(id)}`, datos)
    .then((response) => response.data.movimiento)
}

export function eliminarMovimiento(id) {
  return api
    .delete(`/movimientos/${encodeURIComponent(id)}`)
    .then((response) => response.data)
}
