import { defineStore } from 'pinia'
import { getCsrfToken, getCurrentSession, login, logout } from '../services/authService'
import { removeStorageItem } from '../services/storageService'

export const useAuthStore = defineStore('auth', {
  state: () => {
    removeStorageItem('contagestion.auth')
    return {
      user: null,
      permissions: {},
      accessMode: 'none',
      csrfToken: null,
      isAuthenticated: false,
      isInitialized: false,
      isInitializing: false,
      isLoading: false,
      initializationError: '',
      error: '',
      initializationPromise: null,
    }
  },
  actions: {
    applySession(data) {
      if (
        !data
        || !data.user
        || typeof data.user !== 'object'
        || !data.permissions
        || typeof data.permissions !== 'object'
        || typeof data.access_mode !== 'string'
        || typeof data.csrf_token !== 'string'
      ) {
        throw new Error('El backend devolvió datos de sesión incompletos.')
      }

      this.user = data.user
      this.permissions = data.permissions
      this.accessMode = data.access_mode
      this.csrfToken = data.csrf_token
      this.isAuthenticated = true
    },

    clearSession() {
      this.user = null
      this.permissions = {}
      this.accessMode = 'none'
      this.csrfToken = null
      this.isAuthenticated = false
    },

    async initializeAuth(force = false) {
      if (force) {
        this.isInitialized = false
        this.initializationError = ''
      }
      if (this.isInitialized) return this.isAuthenticated
      if (this.initializationPromise) return this.initializationPromise

      this.isInitializing = true
      this.initializationError = ''
      this.initializationPromise = getCurrentSession()
        .then((response) => {
          this.applySession(response.data)
          return true
        })
        .catch((error) => {
          this.clearSession()
          if (error?.status !== 401) {
            this.initializationError = 'No se pudo verificar la sesión. Comprueba la conexión e inténtalo de nuevo.'
          }
          return false
        })
        .finally(() => {
          this.isInitialized = true
          this.isInitializing = false
          this.initializationPromise = null
        })

      return this.initializationPromise
    },

    async login(correo, password) {
      if (this.isLoading) return

      this.isLoading = true
      this.error = ''
      try {
        const csrfResponse = await getCsrfToken()
        const csrfToken = csrfResponse?.data?.csrf_token
        if (typeof csrfToken !== 'string' || csrfToken.length !== 64) {
          throw new Error('El backend no devolvió un token de solicitud válido.')
        }

        const response = await login(correo, password, csrfToken)
        this.applySession(response.data)
        this.isInitialized = true
        this.initializationError = ''
        return this.user
      } finally {
        this.isLoading = false
      }
    },

    async logout() {
      if (this.isLoading) return

      this.isLoading = true
      this.error = ''
      try {
        if (!this.csrfToken) {
          const csrfResponse = await getCsrfToken()
          this.csrfToken = csrfResponse?.data?.csrf_token ?? null
        }
        if (!this.csrfToken) {
          throw new Error('No se pudo obtener el token necesario para cerrar sesión.')
        }

        await logout(this.csrfToken)
      } catch (error) {
        if (error?.status !== 401) {
          this.error = 'No se pudo confirmar el cierre de sesión con el servidor.'
          throw error
        }
      } finally {
        this.clearSession()
        this.isInitialized = true
        this.isLoading = false
      }
    },

    hasModuleAccess(module) {
      return this.isAuthenticated && this.permissions[module] === true
    },

    canWriteModule(module) {
      return this.hasModuleAccess(module)
        && (this.accessMode === 'full' || this.accessMode === 'normal')
    },
  },
})
