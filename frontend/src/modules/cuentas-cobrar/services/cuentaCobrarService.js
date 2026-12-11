import api from '../../../services/api'

export function listarCuentasPorCobrar() {
  return api
    .get('/cuentas-cobrar')
    .then((response) => response.data.cuentas)
}

export function obtenerCuentaPorCobrar(id) {
  return api
    .get(`/cuentas-cobrar/${encodeURIComponent(id)}`)
    .then((response) => response.data.cuenta)
}

export function listarCategoriasIngreso() {
  return api
    .get('/cuentas-cobrar/categorias')
    .then((response) => response.data.categorias)
}

export function registrarPago(id, datos) {
  return api
    .post(`/cuentas-cobrar/${encodeURIComponent(id)}/pagos`, datos)
    .then((response) => response.data.cuenta)
}
