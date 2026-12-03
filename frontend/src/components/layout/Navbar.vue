<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Bell, ChevronDown, LogOut, Menu, Search } from 'lucide-vue-next'
import { useAuthStore } from '../../stores/authStore'

const router = useRouter()
const authStore = useAuthStore()
const logoutFailed = ref(false)
const userName = computed(() => {
  const fullName = [authStore.user?.nombres, authStore.user?.apellidos].filter(Boolean).join(' ')
  return fullName || authStore.user?.correo || 'Usuario'
})

async function closeSession() {
  if (authStore.isLoading) return

  logoutFailed.value = false
  try {
    await authStore.logout()
  } catch {
    logoutFailed.value = true
  }
  await router.replace({
    name: 'login',
    ...(logoutFailed.value ? { query: { authError: 'logout' } } : {}),
  })
}
</script>

<template>
  <header class="navbar">
    <div class="navbar__title"><button class="mobile-menu" aria-label="Menú"><Menu :size="20" /></button><strong>Sistema de Gestión Empresarial</strong></div>
    <div class="navbar__actions">
      <button class="icon-button" aria-label="Buscar"><Search :size="18" /></button>
      <button class="icon-button notification" aria-label="Notificaciones"><Bell :size="18" /><i /></button>
      <div class="user"><span class="avatar">{{ userName.slice(0, 1).toUpperCase() }}</span><span class="user__name">{{ userName }}</span><ChevronDown :size="15" /></div>
      <button class="logout-button" type="button" aria-label="Cerrar sesión" :disabled="authStore.isLoading" @click="closeSession">
        <LogOut :size="17" /><span>Cerrar sesión</span>
      </button>
    </div>
  </header>
</template>

<style scoped>
.navbar { position: sticky; top: 0; z-index: 4; display: flex; min-height: 72px; align-items: center; justify-content: space-between; gap: 18px; border-bottom: 1px solid var(--color-border); padding: 0 30px; background: rgba(255,255,255,.94); }
.navbar__title { display: flex; align-items: center; gap: 10px; font-size: .98rem; }
.navbar__actions { display: flex; align-items: center; gap: 15px; }
.icon-button, .mobile-menu { position: relative; display: grid; width: 36px; height: 36px; place-items: center; border: 0; border-radius: 9px; color: #67738a; background: transparent; }
.icon-button:hover { background: #f2f4f8; }
.notification i { position: absolute; top: 7px; right: 7px; width: 7px; height: 7px; border-radius: 50%; background: #ef5c5c; }
.user { display: flex; align-items: center; gap: 8px; font-size: .84rem; }
.avatar { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; color: var(--color-primary); background: var(--color-primary-soft); font-weight: 700; }
.logout-button { display: inline-flex; align-items: center; gap: 7px; border: 0; border-radius: 9px; padding: 9px 10px; color: #67738a; background: transparent; font-size: .82rem; }
.logout-button:hover:not(:disabled) { color: var(--color-primary); background: #f2f4f8; }
.logout-button:disabled { cursor: not-allowed; opacity: .55; }
.mobile-menu { display: none; }
@media (max-width: 760px) { .navbar { min-height: 62px; padding: 0 16px; } .navbar__title { font-size: .84rem; } .mobile-menu { display: grid; } .user__name, .user > svg { display: none; } .navbar__actions { gap: 6px; } }
@media (max-width: 760px) { .logout-button { width: 36px; height: 36px; justify-content: center; padding: 0; } .logout-button span { display: none; } }
</style>
