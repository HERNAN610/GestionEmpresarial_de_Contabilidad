import api from '../../../services/api'

export function listarProveedores() {
  return api.get('/proveedores').then((response) => response.data.proveedores)
}
