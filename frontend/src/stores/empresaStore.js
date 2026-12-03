import { defineStore } from 'pinia'
import { getStorageItem, removeStorageItem, setStorageItem } from '../services/storageService'

const COMPANY_STORAGE_KEY = 'contagestion.selected-company'

export const useEmpresaStore = defineStore('empresa', {
  state: () => ({
    selectedCompany: getStorageItem(COMPANY_STORAGE_KEY, null),
  }),
  actions: {
    selectCompany(company) {
      this.selectedCompany = company
      setStorageItem(COMPANY_STORAGE_KEY, company)
    },
    clearCompany() {
      this.selectedCompany = null
      removeStorageItem(COMPANY_STORAGE_KEY)
    },
  },
})
