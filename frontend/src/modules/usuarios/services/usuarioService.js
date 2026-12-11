
import api from '../../../services/api'

function mapearUsuario(usuario) {
  if (!usuario || typeof usuario !== 'object') {
    throw new Error('El backend devolvió un usuario no válido.')
  }

  const nombreCompleto = [usuario.nombres, usuario.apellidos]
    .filter(Boolean)
    .join(' ')
    .trim()

  return {
    id: usuario.usuario_id,
    usuario_id: usuario.usuario_id,
    name: nombreCompleto || usuario.nombres,
    nombres: usuario.nombres,
    apellidos: usuario.apellidos,
    email: usuario.correo,
    correo: usuario.correo,
    role: usuario.rol,
    rol_id: usuario.rol_id,
    empresa_id: usuario.empresa_id,
    company: usuario.empresa_razon_social,
    empresa_razon_social: usuario.empresa_razon_social,
    estado: usuario.estado,
    fecha_registro: usuario.fecha_registro,
  }
}

function extraerUsuario(response) {
  return mapearUsuario(response?.data?.usuario)
}

export function listarUsuarios() {
  return api.get('/usuarios').then((response) => {
    const usuarios = response?.data?.usuarios

    if (!Array.isArray(usuarios)) {
      throw new Error('El backend devolvió una lista de usuarios no válida.')
    }

    return usuarios.map(mapearUsuario)
  })
}

export function obtenerUsuario(id) {
  return api
    .get(`/usuarios/${encodeURIComponent(id)}`)
    .then(extraerUsuario)
}

export function listarRoles() {
  return api.get('/usuarios/roles').then((response) => {
    const roles = response?.data?.roles

    if (!Array.isArray(roles)) {
      throw new Error('El backend devolvió un catálogo de roles no válido.')
    }

    return roles
  })
}

export function registrarUsuario(datos, csrfToken) {
  return api
    .post('/usuarios', datos, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then(extraerUsuario)
}

export function crearUsuario(datos, csrfToken) {
  return registrarUsuario(datos, csrfToken)
}

export function actualizarUsuario(id, datos, csrfToken) {
  return api
    .put(`/usuarios/${encodeURIComponent(id)}`, datos, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then(extraerUsuario)
}

export function actualizarEstadoUsuario(id, estado, csrfToken) {
  return api
    .put(
      `/usuarios/${encodeURIComponent(id)}/estado`,
      { estado },
      { headers: { 'X-CSRF-Token': csrfToken } },
    )
    .then(extraerUsuario)
}

export function cambiarEstadoUsuario(id, estado, csrfToken) {
  return actualizarEstadoUsuario(id, estado, csrfToken)
}
