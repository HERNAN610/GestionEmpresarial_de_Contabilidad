import api from '../../../services/api'

export function listarClientes() {
  return api.get('/clientes').then((response) => response.data.clientes)
}
