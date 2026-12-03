<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Boxes, LockKeyhole } from 'lucide-vue-next'
import { useAuthStore } from '../stores/authStore'
import AppInput from '../components/common/AppInput.vue'
import AppButton from '../components/common/AppButton.vue'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const email = ref('')
const password = ref('')
const error = ref('')

function postLoginDestination() {
  const redirect = route.query.redirect
  if (
    typeof redirect === 'string'
    && redirect.startsWith('/')
    && !redirect.startsWith('//')
    && !redirect.startsWith('/login')
  ) {
    return redirect
  }
  return { name: 'dashboard' }
}

async function submitLogin() {
  if (authStore.isLoading) return
  if (!email.value || !password.value) {
    error.value = 'Ingresa tu correo y contraseña para continuar.'
    return
  }

  error.value = ''
  try {
    await authStore.login(email.value.trim(), password.value)
    password.value = ''
    await router.replace(postLoginDestination())
  } catch (requestError) {
    password.value = ''
    if (requestError?.status === 401) {
      error.value = 'Correo o contraseña incorrectos, o cuenta inactiva.'
    } else if (requestError?.status === 422) {
      error.value = 'Revisa el formato del correo y la contraseña.'
    } else if (requestError?.status === 403) {
      error.value = 'No se pudo validar la solicitud. Inténtalo nuevamente.'
    } else {
      error.value = 'No se pudo iniciar sesión. Comprueba la conexión e inténtalo de nuevo.'
    }
  }
}
</script>

<template>
  <main class="login-page"><section class="login-card surface-card">
    <div class="brand-mark"><Boxes :size="24" /></div>
    <h1>Bienvenido</h1><p class="muted">Ingresa a ContaGestión para continuar</p>
    <p v-if="authStore.initializationError || route.query.authError === 'unavailable'" class="error" role="status">No se pudo verificar la sesión anterior. Puedes volver a intentarlo iniciando sesión.</p>
    <p v-if="route.query.authError === 'logout'" class="error" role="status">No se pudo confirmar el cierre de sesión con el servidor. Vuelve a iniciar sesión cuando el servicio esté disponible.</p>
    <form @submit.prevent="submitLogin"><AppInput v-model="email" label="Correo electrónico" type="email" placeholder="tu@empresa.com" /><AppInput v-model="password" label="Contraseña" type="password" placeholder="••••••••" /><p v-if="error" class="error" role="alert">{{ error }}</p><AppButton type="submit" :disabled="authStore.isLoading"><LockKeyhole :size="16" /> {{ authStore.isLoading ? 'Verificando…' : 'Iniciar sesión' }}</AppButton></form>
    <small>Tu acceso se valida de forma segura.</small>
  </section></main>
</template>

<style scoped>
.login-page{display:grid;min-height:100vh;place-items:center;padding:24px;background:linear-gradient(145deg,#edf2ff,#f7f9fc 55%,#fff)}
.login-card{display:grid;width:min(420px,100%);gap:14px;padding:34px}
.brand-mark{display:grid;width:48px;height:48px;place-items:center;border-radius:14px;color:#fff;background:var(--color-primary)}
h1{margin:4px 0 0;font-size:1.6rem}.muted{margin:0 0 8px;color:var(--color-muted)}
form{display:grid;gap:16px}.error{margin:0;color:#b33434;font-size:.84rem}small{margin-top:5px;color:var(--color-muted);line-height:1.5}
</style>
