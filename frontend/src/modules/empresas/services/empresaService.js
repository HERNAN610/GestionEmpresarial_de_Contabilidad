import api from '../../../services/api'

export function listarEmpresas() {
  return api.get('/empresas').then((response) => response.data.empresas)
}

export function obtenerEmpresa(id) {
  return api.get(`/empresas/${encodeURIComponent(id)}`).then((response) => response.data.empresa)
}

export function crearEmpresa(datos) {
  return api.post('/empresas', datos).then((response) => response.data.empresa)
}

export function actualizarEmpresa(id, datos) {
  return api.put(`/empresas/${encodeURIComponent(id)}`, datos).then((response) => response.data.empresa)
}

export function eliminarEmpresa(id) {
  return api
    .delete(`/empresas/${encodeURIComponent(id)}`, { confirmacion: `empresa:${id}` })
    .then((response) => response.data)
}
