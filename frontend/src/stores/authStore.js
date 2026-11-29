import { defineStore } from 'pinia'
import { getStorageItem, removeStorageItem, setStorageItem } from '../services/storageService'

const AUTH_STORAGE_KEY = 'contagestion.auth'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: getStorageItem(AUTH_STORAGE_KEY, null),
    isAuthenticated: Boolean(getStorageItem(AUTH_STORAGE_KEY, null)),
  }),
  actions: {
    signIn(user) {
      this.user = user
      this.isAuthenticated = true
      setStorageItem(AUTH_STORAGE_KEY, user)
    },
    signOut() {
      this.user = null
      this.isAuthenticated = false
      removeStorageItem(AUTH_STORAGE_KEY)
    },
  },
})
