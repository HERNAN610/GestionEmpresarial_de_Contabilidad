import api from '../../../services/api'

export function listarCuentasPorPagar() {
  return api
    .get('/cuentas-pagar')
    .then((response) => response.data.cuentas)
}

export function obtenerCuentaPorPagar(id) {
  return api
    .get(`/cuentas-pagar/${encodeURIComponent(id)}`)
    .then((response) => response.data.cuenta)
}

export function listarCategoriasEgreso() {
  return api
    .get('/cuentas-pagar/categorias')
    .then((response) => response.data.categorias)
}

export function registrarPago(id, datos) {
  return api
    .post(`/cuentas-pagar/${encodeURIComponent(id)}/pagos`, datos)
    .then((response) => response.data.cuenta)
}
