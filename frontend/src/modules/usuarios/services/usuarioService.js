import api from '../../../services/api'

export function listarUsuarios() {
  return api.get('/usuarios').then((response) => response.data.usuarios)
}

export function obtenerUsuario(id) {
  return api.get(`/usuarios/${encodeURIComponent(id)}`).then((response) => response.data.usuario)
}

export function listarRoles() {
  return api.get('/usuarios/roles').then((response) => response.data.roles)
}

export function crearUsuario(datos, csrfToken) {
  return api
    .post('/usuarios', datos, { headers: { 'X-CSRF-Token': csrfToken } })
    .then((response) => response.data.usuario)
}

export function actualizarUsuario(id, datos, csrfToken) {
  return api
    .put(`/usuarios/${encodeURIComponent(id)}`, datos, { headers: { 'X-CSRF-Token': csrfToken } })
    .then((response) => response.data.usuario)
}

export function cambiarEstadoUsuario(id, estado, csrfToken) {
  return api
    .put(
      `/usuarios/${encodeURIComponent(id)}/estado`,
      { estado },
      { headers: { 'X-CSRF-Token': csrfToken } },
    )
    .then((response) => response.data.usuario)
}

