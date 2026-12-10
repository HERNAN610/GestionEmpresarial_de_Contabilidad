import api from './api'

export function obtenerDashboard() {
  return api.get('/dashboard').then((response) => response.data)
}
