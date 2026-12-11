import api from '../../../services/api'

export function listarVentas() {
  return api.get('/ventas').then((response) => response.data.ventas)
}

export function obtenerVenta(id) {
  return api
    .get(`/ventas/${encodeURIComponent(id)}`)
    .then((response) => response.data.venta)
}

export function registrarVenta(datos) {
  return api
    .post('/ventas', datos)
    .then((response) => response.data.venta)
}
