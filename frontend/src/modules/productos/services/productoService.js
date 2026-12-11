
import api from '../../../services/api'

function datosSinProductoId(datos) {
  const datosProducto = { ...datos }
  delete datosProducto.producto_id
  return datosProducto
}

export function listarProductos() {
  return api.get('/productos').then((response) => {
    const productos = response?.data?.productos
    if (!Array.isArray(productos)) {
      throw new Error('El backend devolvió una lista de productos no válida.')
    }
    return productos
  })
}

export function registrarProducto(datos, csrfToken) {
  return api
    .post('/productos', datosSinProductoId(datos), {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.producto)
}

export function actualizarProducto(id, datos, csrfToken) {
  return api
    .put(`/productos/${encodeURIComponent(id)}`, datosSinProductoId(datos), {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data.producto)
}

export function eliminarProducto(id, csrfToken) {
  return api
    .delete(`/productos/${encodeURIComponent(id)}`, {}, {
      headers: { 'X-CSRF-Token': csrfToken },
    })
    .then((response) => response.data)
}
