import api from '../../../services/api'

export function listarEmpresas() {
  return api.get('/empresas').then((response) => response.data.empresas)
}

export function obtenerEmpresa(id) {
  return api.get(`/empresas/${encodeURIComponent(id)}`).then((response) => response.data.empresa)
}

export function crearEmpresa(datos, csrfToken) {
  return api
    .post('/empresas', datos, { headers: { 'X-CSRF-Token': csrfToken } })
    .then((response) => response.data.empresa)
}

export function actualizarEmpresa(id, datos, csrfToken) {
  return api
    .put(`/empresas/${encodeURIComponent(id)}`, datos, { headers: { 'X-CSRF-Token': csrfToken } })
    .then((response) => response.data.empresa)
}

export function eliminarEmpresa(id, csrfToken) {
  return api
    .delete(
      `/empresas/${encodeURIComponent(id)}`,
      { confirmacion: `empresa:${id}` },
      { headers: { 'X-CSRF-Token': csrfToken } },
    )
    .then((response) => response.data)
}

