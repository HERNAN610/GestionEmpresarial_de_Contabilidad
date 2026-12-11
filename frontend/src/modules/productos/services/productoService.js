import api from '../../../services/api'

export function listarProductos() {
  return api.get('/productos').then((response) => response.data.productos)
}
