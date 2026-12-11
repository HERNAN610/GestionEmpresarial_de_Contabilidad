<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import { listarEmpresas } from '../../empresas/services/empresaService'
import { actualizarProveedor, registrarProveedor } from '../services/proveedorService'

const props = defineProps({
  proveedor: { type: Object, default: null },
  createOpen: { type: Boolean, default: false },
})
const emit = defineEmits(['created', 'updated', 'cancel', 'update:createOpen'])
const authStore = useAuthStore()
const empresas = ref([])
const loadingEmpresas = ref(true)
const errorEmpresas = ref('')
const submitting = ref(false)
const errorFormulario = ref('')
const errorEdicion = ref('')
const modalEdicionVisible = ref(false)
const form = reactive({
  empresa_id: '',
  ruc: '',
  razon_social: '',
  telefono: '',
  correo: '',
  direccion: '',
  fecha_registro: '',
})
const formEdicion = reactive({
  empresa_id: '',
  ruc: '',
  razon_social: '',
  telefono: '',
  correo: '',
  direccion: '',
  fecha_registro: '',
})

function limpiarFormulario() {
  Object.assign(form, {
    empresa_id: '',
    ruc: '',
    razon_social: '',
    telefono: '',
    correo: '',
    direccion: '',
    fecha_registro: '',
  })
}

function limpiarFormularioEdicion() {
  Object.assign(formEdicion, {
    empresa_id: '',
    ruc: '',
    razon_social: '',
    telefono: '',
    correo: '',
    direccion: '',
    fecha_registro: '',
  })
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
  () => props.proveedor,
  (proveedor) => {
    errorEdicion.value = ''
    if (!proveedor) {
      modalEdicionVisible.value = false
      limpiarFormularioEdicion()
      return
    }

    Object.assign(formEdicion, {
      empresa_id: proveedor.empresa_id === null ? '' : Number(proveedor.empresa_id),
      ruc: proveedor.ruc ?? '',
      razon_social: proveedor.razon_social ?? '',
      telefono: proveedor.telefono ?? '',
      correo: proveedor.correo ?? '',
      direccion: proveedor.direccion ?? '',
      fecha_registro: proveedor.fecha_registro ?? '',
    })
    modalEdicionVisible.value = true
  },
  { immediate: true },
)

function cambiarModalCrear(visible) {
  if (submitting.value && !visible) return
  emit('update:createOpen', visible)
  if (!visible) {
    limpiarFormulario()
    errorFormulario.value = ''
  }
}

onMounted(async () => {
  try {
    empresas.value = await listarEmpresas()
  } catch (error) {
    errorEmpresas.value = error?.status
      ? error.message
      : 'No se pudieron cargar las empresas. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    loadingEmpresas.value = false
  }
})

function validarFormulario(datos) {
  if (!Number.isSafeInteger(datos.empresa_id) || datos.empresa_id <= 0) {
    return 'Seleccione una empresa válida.'
  }

  const camposTexto = [
    ['razon_social', 'razón social', 150],
    ['ruc', 'RUC', 11],
    ['telefono', 'teléfono', 20],
    ['correo', 'correo', 100],
    ['direccion', 'dirección', 200],
  ]
  for (const [campo, etiqueta, maximo] of camposTexto) {
    if (typeof datos[campo] !== 'string') {
      return `El campo ${etiqueta} debe ser texto.`
    }
    if (Array.from(datos[campo].trim()).length > maximo) {
      return `El campo ${etiqueta} no puede superar ${maximo} caracteres.`
    }
  }
  if (!datos.razon_social.trim()) return 'La razón social es obligatoria.'
  if (datos.correo.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(datos.correo.trim())) {
    return 'Ingrese un correo electrónico válido.'
  }
  if (
    typeof datos.fecha_registro !== 'string'
    || (datos.fecha_registro !== '' && !/^\d{4}-\d{2}-\d{2}$/.test(datos.fecha_registro))
  ) {
    return 'La fecha de registro debe tener el formato AAAA-MM-DD.'
  }
  return ''
}

function obtenerDatos(datosFormulario) {
  return {
    empresa_id: datosFormulario.empresa_id,
    ruc: datosFormulario.ruc.trim(),
    razon_social: datosFormulario.razon_social.trim(),
    telefono: datosFormulario.telefono.trim(),
    correo: datosFormulario.correo.trim(),
    direccion: datosFormulario.direccion.trim(),
    fecha_registro: datosFormulario.fecha_registro || null,
  }
}

function obtenerMensajeError(error, fallback) {
  if (error?.status && typeof error.message === 'string') {
    return error.message
  }
  if (typeof error?.message === 'string' && error.message.trim()) {
    return `No se pudo completar la solicitud: ${error.message}`
  }
  return fallback
}

async function submitProveedor() {
  if (submitting.value) return

  errorFormulario.value = validarFormulario(form)
  if (errorFormulario.value) return
  if (!authStore.csrfToken) {
    errorFormulario.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const proveedor = await registrarProveedor(obtenerDatos(form), authStore.csrfToken)
    limpiarFormulario()
    emit('created', proveedor)
    emit('update:createOpen', false)
  } catch (error) {
    errorFormulario.value = obtenerMensajeError(
      error,
      'No se pudo registrar el proveedor. Comprueba la conexión e inténtalo de nuevo.',
    )
  } finally {
    submitting.value = false
  }
}

function cambiarModalEdicion(visible) {
  if (submitting.value && !visible) return

  modalEdicionVisible.value = visible
  if (!visible) {
    errorEdicion.value = ''
    emit('cancel')
  }
}

async function submitEdicion() {
  if (submitting.value || !props.proveedor) return

  errorEdicion.value = validarFormulario(formEdicion)
  if (errorEdicion.value) return
  if (!authStore.csrfToken) {
    errorEdicion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const proveedor = await actualizarProveedor(
      props.proveedor.id,
      obtenerDatos(formEdicion),
      authStore.csrfToken,
    )
    modalEdicionVisible.value = false
    emit('updated', proveedor)
  } catch (error) {
    errorEdicion.value = obtenerMensajeError(
      error,
      'No se pudo actualizar el proveedor. Comprueba la conexión e inténtalo de nuevo.',
    )
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AppModal
    :model-value="createOpen"
    title="Agregar proveedor"
    @update:model-value="cambiarModalCrear"
  >
    <form class="form" novalidate @submit.prevent="submitProveedor">
      <label class="field">
        <span class="field__label">Empresa *</span>
        <select
          v-model="form.empresa_id"
          required
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          <option value="" disabled>Seleccione una empresa</option>
          <option
            v-for="empresa in empresas"
            :key="empresa.empresa_id"
            :value="Number(empresa.empresa_id)"
          >
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">RUC</span>
        <input v-model="form.ruc" type="text" maxlength="11" placeholder="RUC (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Razón social *</span>
        <input
          v-model="form.razon_social"
          type="text"
          maxlength="150"
          required
          placeholder="Nombre o razón social"
        />
      </label>
      <label class="field">
        <span class="field__label">Teléfono</span>
        <input v-model="form.telefono" type="tel" maxlength="20" placeholder="Teléfono (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Correo electrónico</span>
        <input
          v-model="form.correo"
          type="email"
          maxlength="100"
          placeholder="proveedor@correo.com"
        />
      </label>
      <label class="field">
        <span class="field__label">Dirección</span>
        <input v-model="form.direccion" type="text" maxlength="200" placeholder="Dirección (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Fecha de registro</span>
        <input v-model="form.fecha_registro" type="date" />
      </label>

      <p v-if="loadingEmpresas" class="form-message" role="status">Cargando empresas…</p>
      <p v-else-if="errorEmpresas" class="form-message form-message--error" role="alert">
        {{ errorEmpresas }}
      </p>
      <p v-else-if="empresas.length === 0" class="form-message" role="status">
        No hay empresas disponibles.
      </p>
      <p v-if="errorFormulario" class="form-message form-message--error" role="alert">
        {{ errorFormulario }}
      </p>
      <div class="form-actions">
        <AppButton
          type="button"
          variant="secondary"
          :disabled="submitting"
          @click="cambiarModalCrear(false)"
        >
          Cancelar
        </AppButton>
        <AppButton
          type="submit"
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          {{ submitting ? 'Guardando…' : 'Agregar proveedor' }}
        </AppButton>
      </div>
    </form>
  </AppModal>

  <AppModal
    :model-value="modalEdicionVisible"
    title="Editar proveedor"
    @update:model-value="cambiarModalEdicion"
  >
    <form class="form edit-form" novalidate @submit.prevent="submitEdicion">
      <label class="field">
        <span class="field__label">Empresa *</span>
        <select
          v-model="formEdicion.empresa_id"
          required
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          <option value="" disabled>Seleccione una empresa</option>
          <option
            v-for="empresa in empresas"
            :key="empresa.empresa_id"
            :value="Number(empresa.empresa_id)"
          >
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">RUC</span>
        <input v-model="formEdicion.ruc" type="text" maxlength="11" placeholder="RUC (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Razón social *</span>
        <input
          v-model="formEdicion.razon_social"
          type="text"
          maxlength="150"
          required
          placeholder="Nombre o razón social"
        />
      </label>
      <label class="field">
        <span class="field__label">Teléfono</span>
        <input v-model="formEdicion.telefono" type="tel" maxlength="20" placeholder="Teléfono (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Correo electrónico</span>
        <input
          v-model="formEdicion.correo"
          type="email"
          maxlength="100"
          placeholder="proveedor@correo.com"
        />
      </label>
      <label class="field">
        <span class="field__label">Dirección</span>
        <input v-model="formEdicion.direccion" type="text" maxlength="200" placeholder="Dirección (opcional)" />
      </label>
      <label class="field">
        <span class="field__label">Fecha de registro</span>
        <input v-model="formEdicion.fecha_registro" type="date" />
      </label>

      <p v-if="loadingEmpresas" class="form-message" role="status">Cargando empresas…</p>
      <p v-else-if="errorEmpresas" class="form-message form-message--error" role="alert">
        {{ errorEmpresas }}
      </p>
      <p v-else-if="empresas.length === 0" class="form-message" role="status">
        No hay empresas disponibles.
      </p>
      <p v-if="errorEdicion" class="form-message form-message--error" role="alert">
        {{ errorEdicion }}
      </p>
      <div class="form-actions">
        <AppButton
          type="button"
          variant="secondary"
          :disabled="submitting"
          @click="cambiarModalEdicion(false)"
        >
          Cancelar
        </AppButton>
        <AppButton
          type="submit"
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          {{ submitting ? 'Guardando…' : 'Guardar cambios' }}
        </AppButton>
      </div>
    </form>
  </AppModal>
</template>

<style scoped>
.form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.edit-form { align-items: end; }
.field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); }
.field__label { font-size: .88rem; font-weight: 600; }
.field input, .field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; font: inherit; }
.field input:focus, .field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.field select:disabled { cursor: not-allowed; opacity: .65; }
.form-message { grid-column: 1 / -1; margin: 0; color: var(--color-muted); font-size: .9rem; }
.form-message--error { color: #b42318; }
.form-message--success { color: #067647; }
.form-actions { grid-column: 1 / -1; display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; }
@media (max-width: 640px) {
  .form { grid-template-columns: 1fr; }
}
</style>
