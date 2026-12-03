import api from './api'

export function getCsrfToken() {
  return api.get('/auth/csrf')
}

export function login(correo, password, csrfToken) {
  return api.post(
    '/auth/login',
    { correo, password },
    { headers: { 'X-CSRF-Token': csrfToken } },
  )
}

export function getCurrentSession() {
  return api.get('/auth/me')
}

export function logout(csrfToken) {
  return api.post('/auth/logout', {}, {
    headers: { 'X-CSRF-Token': csrfToken },
  })
}
