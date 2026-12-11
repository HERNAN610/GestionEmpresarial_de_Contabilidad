
import api from '../../../services/api'

function datosSinProveedorId(datos) {
  const datosProveedor = { ...datos }
  delete datosProveedor.proveedor_id
  return datosProveedor
}

export function listarProveedores() {
  return api.get('/proveedores').then((response) => response.data.proveedores)
}

export function registrarProveedor(datos, csrfToken) {
  return api
    .post('/proveedores', datosSinProveedorId(datos), {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.proveedor)
}

export function actualizarProveedor(id, datos, csrfToken) {
  return api
    .put(`/proveedores/${encodeURIComponent(id)}`, datosSinProveedorId(datos), {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.proveedor)
}

export function eliminarProveedor(id, csrfToken) {
  return api
    .delete(`/proveedores/${encodeURIComponent(id)}`, {}, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data)
}
