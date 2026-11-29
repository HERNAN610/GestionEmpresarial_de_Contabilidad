<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Boxes, LockKeyhole } from 'lucide-vue-next'
import { useAuthStore } from '../stores/authStore'
import AppInput from '../components/common/AppInput.vue'
import AppButton from '../components/common/AppButton.vue'

const router = useRouter()
const authStore = useAuthStore()
const email = ref('')
const password = ref('')
const error = ref('')

function submitLogin() {
  if (!email.value || !password.value) {
    error.value = 'Ingresa tu correo y contraseña para continuar.'
    return
  }
  authStore.signIn({ name: email.value.split('@')[0], email: email.value })
  router.push('/')
}
</script>

<template>
  <main class="login-page"><section class="login-card surface-card">
    <div class="brand-mark"><Boxes :size="24" /></div>
    <h1>Bienvenido</h1><p class="muted">Ingresa a ContaGestión para continuar</p>
    <form @submit.prevent="submitLogin"><AppInput v-model="email" label="Correo electrónico" type="email" placeholder="tu@empresa.com" /><AppInput v-model="password" label="Contraseña" type="password" placeholder="••••••••" /><p v-if="error" class="error" role="alert">{{ error }}</p><AppButton type="submit"><LockKeyhole :size="16" /> Iniciar sesión</AppButton></form>
    <small>Inicio de sesión de demostración; conecta tu proveedor de identidad antes de producción.</small>
  </section></main>
</template>

<style scoped>
.login-page{display:grid;min-height:100vh;place-items:center;padding:24px;background:linear-gradient(145deg,#edf2ff,#f7f9fc 55%,#fff)}
.login-card{display:grid;width:min(420px,100%);gap:14px;padding:34px}
.brand-mark{display:grid;width:48px;height:48px;place-items:center;border-radius:14px;color:#fff;background:var(--color-primary)}
h1{margin:4px 0 0;font-size:1.6rem}.muted{margin:0 0 8px;color:var(--color-muted)}
form{display:grid;gap:16px}.error{margin:0;color:#b33434;font-size:.84rem}small{margin-top:5px;color:var(--color-muted);line-height:1.5}
</style>
