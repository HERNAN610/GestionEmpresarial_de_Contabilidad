<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import { listarEmpresas } from '../../empresas/services/empresaService'
import { actualizarUsuario, listarRoles, registrarUsuario } from '../services/usuarioService'

const props = defineProps({
  usuario: { type: Object, default: null },
  createOpen: { type: Boolean, default: false },
})
const emit = defineEmits(['created', 'updated', 'cancel', 'update:createOpen'])
const authStore = useAuthStore()

const esAdmin = computed(() => authStore.accessMode === 'full')
const miEmpresaId = computed(() => (
  authStore.user?.empresa_id ? String(authStore.user.empresa_id) : ''
))
const roles = ref([])
const empresas = ref([])
const loadingOpciones = ref(true)
const errorOpciones = ref('')
const submitting = ref(false)
const errorFormulario = ref('')
const errorEdicion = ref('')
const modalEdicionVisible = ref(false)

const valoresIniciales = () => ({
  nombres: '',
  apellidos: '',
  correo: '',
  rol_id: '',
  empresa_id: '',
  estado: 'activo',
  password: '',
  password_confirm: '',
})
const form = reactive(valoresIniciales())
const formEdicion = reactive(valoresIniciales())

function limpiarFormulario() {
  Object.assign(form, valoresIniciales(), { empresa_id: esAdmin.value ? '' : miEmpresaId.value })
}
function limpiarFormularioEdicion() {
  Object.assign(formEdicion, valoresIniciales())
}

watch(
  () => props.createOpen,
  (visible, wasVisible) => {
    if (visible && !wasVisible) {
      limpiarFormulario()
      errorFormulario.value = ''
    }
  },
)

watch(
  () => props.usuario,
  (usuario) => {
    errorEdicion.value = ''
    if (!usuario) {
      modalEdicionVisible.value = false
      limpiarFormularioEdicion()
      return
    }
    Object.assign(formEdicion, {
      nombres: usuario.nombres ?? '',
      apellidos: usuario.apellidos ?? '',
      correo: usuario.correo ?? '',
      rol_id: usuario.rol_id === null || usuario.rol_id === undefined ? '' : String(usuario.rol_id),
      empresa_id: usuario.empresa_id === null || usuario.empresa_id === undefined ? '' : String(usuario.empresa_id),
      estado: usuario.estado ?? 'activo',
      password: '',
      password_confirm: '',
    })
    modalEdicionVisible.value = true
  },
  { immediate: true },
)

watch(modalEdicionVisible, (visible, wasVisible) => {
  if (!visible && wasVisible && props.usuario) emit('cancel')
})

onMounted(async () => {
  try {
    const tareas = [listarRoles()]
    if (esAdmin.value) tareas.push(listarEmpresas())
    const [rolesData, empresasData] = await Promise.all(tareas)
    roles.value = rolesData
    if (empresasData) empresas.value = empresasData
  } catch (error) {
    errorOpciones.value = error?.status
      ? error.message
      : 'No se pudieron cargar los roles o las empresas.'
  } finally {
    loadingOpciones.value = false
  }
})
function cambiarModalCrear(visible) {
  if (submitting.value && !visible) return
  emit('update:createOpen', visible)
  if (!visible) {
    limpiarFormulario()
    errorFormulario.value = ''
  }
}

function cambiarModalEdicion(visible) {
  if (submitting.value && !visible) return
  modalEdicionVisible.value = visible
}

function validar(datos, requierePassword) {
  if (!datos.nombres.trim()) return 'El nombre del usuario es obligatorio.'
  if (Array.from(datos.nombres.trim()).length > 100) return 'El nombre no puede superar 100 caracteres.'
  if (Array.from(datos.apellidos.trim()).length > 100) return 'Los apellidos no pueden superar 100 caracteres.'
  if (!datos.correo.trim()) return 'El correo es obligatorio.'
  if (Array.from(datos.correo.trim()).length > 100) return 'El correo no puede superar 100 caracteres.'
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(datos.correo.trim())) return 'Ingrese un correo electrónico válido.'
  if (!datos.rol_id) return 'Seleccione un rol.'
  if (esAdmin.value && !datos.empresa_id) return 'Seleccione una empresa.'
  if (!['activo', 'inactivo'].includes(datos.estado)) return 'Seleccione el estado activo o inactivo.'
  if (requierePassword && !datos.password) return 'La contraseña es obligatoria.'
  if (datos.password) {
    if (Array.from(String(datos.password)).length < 8) return 'La contraseña debe tener al menos 8 caracteres.'
    if (datos.password !== datos.password_confirm) return 'La confirmación de la contraseña no coincide.'
  }
  return ''
}

function construirDatos(datos, requierePassword) {
  const payload = {
    nombres: datos.nombres.trim(),
    apellidos: datos.apellidos.trim() || null,
    correo: datos.correo.trim(),
    rol_id: Number(datos.rol_id),
    estado: datos.estado,
  }
  if (esAdmin.value) payload.empresa_id = Number(datos.empresa_id)
  if (requierePassword || datos.password) payload.password = datos.password
  return payload
}

async function submitCrear() {
  if (submitting.value) return
  errorFormulario.value = validar(form, true)
  if (errorFormulario.value) return
  if (!authStore.csrfToken) {
    errorFormulario.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }
  submitting.value = true
  try {
    const usuario = await registrarUsuario(construirDatos(form, true), authStore.csrfToken)
    limpiarFormulario()
    emit('created', usuario)
    emit('update:createOpen', false)
  } catch (error) {
    errorFormulario.value = error?.status
      ? error.message
      : 'No se pudo registrar el usuario. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}

async function submitEdicion() {
  if (submitting.value || !props.usuario) return
  errorEdicion.value = validar(formEdicion, false)
  if (errorEdicion.value) return
  if (!authStore.csrfToken) {
    errorEdicion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }
  submitting.value = true
  try {
    const usuario = await actualizarUsuario(props.usuario.id, construirDatos(formEdicion, false), authStore.csrfToken)
    modalEdicionVisible.value = false
    emit('updated', usuario)
  } catch (error) {
    errorEdicion.value = error?.status
      ? error.message
      : 'No se pudo actualizar el usuario. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}
</script>
<template>
  <AppModal :model-value="createOpen" title="Agregar usuario" @update:model-value="cambiarModalCrear">
    <form class="form" id="usuario-create-form" novalidate @submit.prevent="submitCrear">
      <label class="field">
        <span class="field__label">Nombres *</span>
        <input v-model="form.nombres" type="text" maxlength="100" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Apellidos</span>
        <input v-model="form.apellidos" type="text" maxlength="100" :disabled="submitting" />
      </label>
      <label class="field field--wide">
        <span class="field__label">Correo *</span>
        <input v-model="form.correo" type="email" maxlength="100" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Rol *</span>
        <select v-model="form.rol_id" required :disabled="submitting || loadingOpciones">
          <option value="" disabled>Seleccione un rol</option>
          <option v-for="rol in roles" :key="rol.rol_id" :value="String(rol.rol_id)">{{ rol.nombre }}</option>
        </select>
      </label>
      <label v-if="esAdmin" class="field">
        <span class="field__label">Empresa *</span>
        <select v-model="form.empresa_id" required :disabled="submitting || loadingOpciones">
          <option value="" disabled>Seleccione una empresa</option>
          <option v-for="empresa in empresas" :key="empresa.empresa_id" :value="String(empresa.empresa_id)">{{ empresa.razon_social }}</option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Estado *</span>
        <select v-model="form.estado" required :disabled="submitting">
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Contraseña *</span>
        <input v-model="form.password" type="password" autocomplete="new-password" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Confirmar contraseña *</span>
        <input v-model="form.password_confirm" type="password" autocomplete="new-password" required :disabled="submitting" />
      </label>
      <p v-if="loadingOpciones" class="form-message" role="status">Cargando opciones…</p>
      <p v-else-if="errorOpciones" class="form-message form-message--error" role="alert">{{ errorOpciones }}</p>
      <p v-if="errorFormulario" class="form-message form-message--error" role="alert">{{ errorFormulario }}</p>
      <div class="form-actions">
        <AppButton type="button" variant="secondary" :disabled="submitting" @click="cambiarModalCrear(false)">Cancelar</AppButton>
        <AppButton type="submit" :disabled="submitting || loadingOpciones || errorOpciones !== ''">{{ submitting ? 'Guardando…' : 'Agregar usuario' }}</AppButton>
      </div>
    </form>
  </AppModal>

  <AppModal :model-value="modalEdicionVisible" title="Editar usuario" @update:model-value="cambiarModalEdicion">
    <form class="form" id="usuario-edit-form" novalidate @submit.prevent="submitEdicion">
      <label class="field">
        <span class="field__label">Nombres *</span>
        <input v-model="formEdicion.nombres" type="text" maxlength="100" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Apellidos</span>
        <input v-model="formEdicion.apellidos" type="text" maxlength="100" :disabled="submitting" />
      </label>
      <label class="field field--wide">
        <span class="field__label">Correo *</span>
        <input v-model="formEdicion.correo" type="email" maxlength="100" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Rol *</span>
        <select v-model="formEdicion.rol_id" required :disabled="submitting || loadingOpciones">
          <option value="" disabled>Seleccione un rol</option>
          <option v-for="rol in roles" :key="rol.rol_id" :value="String(rol.rol_id)">{{ rol.nombre }}</option>
        </select>
      </label>
      <label v-if="esAdmin" class="field">
        <span class="field__label">Empresa *</span>
        <select v-model="formEdicion.empresa_id" required :disabled="submitting || loadingOpciones">
          <option value="" disabled>Seleccione una empresa</option>
          <option v-for="empresa in empresas" :key="empresa.empresa_id" :value="String(empresa.empresa_id)">{{ empresa.razon_social }}</option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Estado *</span>
        <select v-model="formEdicion.estado" required :disabled="submitting">
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Nueva contraseña</span>
        <input v-model="formEdicion.password" type="password" autocomplete="new-password" :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Confirmar nueva contraseña</span>
        <input v-model="formEdicion.password_confirm" type="password" autocomplete="new-password" :disabled="submitting" />
      </label>
      <p class="form-message form-message--hint">Déjela en blanco para conservar la contraseña actual.</p>
      <p v-if="loadingOpciones" class="form-message" role="status">Cargando opciones…</p>
      <p v-else-if="errorOpciones" class="form-message form-message--error" role="alert">{{ errorOpciones }}</p>
      <p v-if="errorEdicion" class="form-message form-message--error" role="alert">{{ errorEdicion }}</p>
      <div class="form-actions">
        <AppButton type="button" variant="secondary" :disabled="submitting" @click="cambiarModalEdicion(false)">Cancelar</AppButton>
        <AppButton type="submit" :disabled="submitting || loadingOpciones || errorOpciones !== ''">{{ submitting ? 'Guardando…' : 'Guardar cambios' }}</AppButton>
      </div>
    </form>
  </AppModal>
</template>
<style scoped>
.form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: end; gap: 14px; }
.field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); }
.field--wide { grid-column: 1 / -1; }
.field__label { font-size: .88rem; font-weight: 600; }
.field input, .field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; font: inherit; }
.field input:focus, .field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.field input:disabled, .field select:disabled { cursor: not-allowed; opacity: .65; }
.form-message { grid-column: 1 / -1; margin: 0; color: var(--color-muted); font-size: .9rem; }
.form-message--error { color: #b42318; }
.form-message--hint { font-size: .84rem; }
.form-actions { grid-column: 1 / -1; display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; }
@media (max-width: 560px) {
  .form { grid-template-columns: 1fr; }
  .field--wide { grid-column: auto; }
}
</style>
