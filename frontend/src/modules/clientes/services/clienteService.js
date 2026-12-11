import api from '../../../services/api'

export function listarClientes(estado = 'todos') {
  return api.get(`/clientes?estado=${encodeURIComponent(estado)}`).then((response) =>
    response.data.clientes.map((cliente) => ({
      id: cliente.cliente_id,
      name: cliente.nombres,
      email: cliente.correo,
      phone: cliente.telefono,
      company: cliente.razon_social,
      empresa_id: cliente.empresa_id,
      tipo_documento: cliente.tipo_documento,
      numero_documento: cliente.numero_documento,
      estado: cliente.estado,
      nombres: cliente.nombres,
      telefono: cliente.telefono,
      correo: cliente.correo,
      direccion: cliente.direccion,
    })),
  )
}

export function registrarCliente(datos, csrfToken) {
  return api
    .post('/clientes', datos, { headers: { 'X-CSRF-Token': csrfToken } })
    .then((response) => response.data.cliente)
}

export function actualizarCliente(id, datos, csrfToken) {
  return api
    .put(`/clientes/${encodeURIComponent(id)}`, datos, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.cliente)
}

export function actualizarEstadoCliente(id, estado, csrfToken) {
  return api
    .put(`/clientes/${encodeURIComponent(id)}/estado`, { estado }, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.cliente)
}

export function eliminarCliente(id, csrfToken) {
  return api
    .delete(`/clientes/${encodeURIComponent(id)}`, {}, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data)
}
