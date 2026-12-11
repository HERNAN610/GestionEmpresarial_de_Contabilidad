<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import { listarEmpresas } from '../../empresas/services/empresaService'
import { actualizarCliente, registrarCliente } from '../services/clienteService'

const props = defineProps({
  cliente: { type: Object, default: null },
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
const successMessage = ref('')
const modalEdicionVisible = ref(false)
const form = reactive({
  empresa_id: '',
  tipo_documento: '',
  numero_documento: '',
  nombres: '',
  telefono: '',
  correo: '',
  direccion: '',
})
const formEdicion = reactive({
  empresa_id: '',
  tipo_documento: '',
  numero_documento: '',
  nombres: '',
  telefono: '',
  correo: '',
  direccion: '',
})

function limpiarFormulario() {
  Object.assign(form, {
    empresa_id: '',
    tipo_documento: '',
    numero_documento: '',
    nombres: '',
    telefono: '',
    correo: '',
    direccion: '',
  })
}

function limpiarFormularioEdicion() {
  Object.assign(formEdicion, {
    empresa_id: '',
    tipo_documento: '',
    numero_documento: '',
    nombres: '',
    telefono: '',
    correo: '',
    direccion: '',
  })
}

watch(
  () => props.createOpen,
  (visible, wasVisible) => {
    if (visible && !wasVisible) {
      limpiarFormulario()
      errorFormulario.value = ''
      successMessage.value = ''
    }
  },
)

watch(
  () => props.cliente,
  (cliente) => {
    errorEdicion.value = ''
    if (!cliente) {
      modalEdicionVisible.value = false
      limpiarFormularioEdicion()
      return
    }

    successMessage.value = ''
    Object.assign(formEdicion, {
      empresa_id: cliente.empresa_id === null ? '' : String(cliente.empresa_id),
      tipo_documento: cliente.tipo_documento ?? '',
      numero_documento: cliente.numero_documento ?? '',
      nombres: cliente.nombres ?? '',
      telefono: cliente.telefono ?? '',
      correo: cliente.correo ?? '',
      direccion: cliente.direccion ?? '',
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
    successMessage.value = ''
  }
}

watch(modalEdicionVisible, (visible, wasVisible) => {
  if (!visible && wasVisible && props.cliente) {
    successMessage.value = ''
    emit('cancel')
  }
})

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
  if (!datos.empresa_id) return 'Seleccione una empresa.'
  if (!datos.nombres.trim()) return 'El nombre del cliente es obligatorio.'
  if (Array.from(datos.nombres.trim()).length > 150) {
    return 'El nombre del cliente no puede superar 150 caracteres.'
  }
  if (Array.from(datos.tipo_documento.trim()).length > 20) {
    return 'El tipo de documento no puede superar 20 caracteres.'
  }
  if (Array.from(datos.numero_documento.trim()).length > 20) {
    return 'El número de documento no puede superar 20 caracteres.'
  }
  if (Array.from(datos.telefono.trim()).length > 20) {
    return 'El teléfono no puede superar 20 caracteres.'
  }
  if (Array.from(datos.correo.trim()).length > 100) {
    return 'El correo no puede superar 100 caracteres.'
  }
  if (datos.correo.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(datos.correo.trim())) {
    return 'Ingrese un correo electrónico válido.'
  }
  if (Array.from(datos.direccion.trim()).length > 200) {
    return 'La dirección no puede superar 200 caracteres.'
  }
  return ''
}

function obtenerDatos(datos) {
  const resultado = Object.fromEntries(
    Object.entries(datos).map(([field, value]) => [field, typeof value === 'string' ? value.trim() : value]),
  )
  resultado.empresa_id = Number(resultado.empresa_id)
  return resultado
}

async function submitCliente() {
  if (submitting.value) return

  errorFormulario.value = validarFormulario(form)
  successMessage.value = ''
  if (errorFormulario.value) return
  if (!authStore.csrfToken) {
    errorFormulario.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const cliente = await registrarCliente(obtenerDatos(form), authStore.csrfToken)
    limpiarFormulario()
    emit('created', cliente)
    emit('update:createOpen', false)
  } catch (error) {
    errorFormulario.value = error?.status
      ? error.message
      : 'No se pudo registrar el cliente. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}

async function submitEdicion() {
  if (submitting.value || !props.cliente) return

  errorEdicion.value = validarFormulario(formEdicion)
  if (errorEdicion.value) return
  if (!authStore.csrfToken) {
    errorEdicion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const cliente = await actualizarCliente(
      props.cliente.id,
      obtenerDatos(formEdicion),
      authStore.csrfToken,
    )
    successMessage.value = 'Cliente actualizado correctamente.'
    emit('updated', cliente)
  } catch (error) {
    errorEdicion.value = error?.status
      ? error.message
      : 'No se pudo actualizar el cliente. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AppModal
    :model-value="createOpen"
    title="Agregar cliente"
    @update:model-value="cambiarModalCrear"
  >
    <form class="form" novalidate @submit.prevent="submitCliente">
      <label class="field company-field">
        <span class="field__label">Empresa</span>
        <select
          v-model="form.empresa_id"
          required
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          <option value="" disabled>Seleccione una empresa</option>
          <option
            v-for="empresa in empresas"
            :key="empresa.empresa_id"
            :value="empresa.empresa_id"
          >
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>
      <p v-if="loadingEmpresas" class="form-message" role="status">Cargando empresas…</p>
      <p v-else-if="errorEmpresas" class="form-message form-message--error" role="alert">
        {{ errorEmpresas }}
      </p>
      <p v-else-if="empresas.length === 0" class="form-message" role="status">
        No hay empresas disponibles.
      </p>
      <AppInput v-model="form.tipo_documento" label="Tipo de documento" placeholder="DNI, RUC, CE…" />
      <AppInput v-model="form.numero_documento" label="Número de documento" placeholder="Número" />
      <AppInput v-model="form.nombres" label="Nombres del cliente *" placeholder="Nombre o razón social" />
      <AppInput v-model="form.telefono" label="Teléfono" type="tel" placeholder="Teléfono" />
      <AppInput v-model="form.correo" label="Correo electrónico" type="email" placeholder="cliente@correo.com" />
      <AppInput v-model="form.direccion" label="Dirección" placeholder="Dirección" />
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
          {{ submitting ? 'Guardando…' : 'Agregar cliente' }}
        </AppButton>
      </div>
    </form>
  </AppModal>

  <AppModal v-model="modalEdicionVisible" title="Editar cliente">
    <form class="form edit-form" @submit.prevent="submitEdicion">
      <label class="field company-field">
        <span class="field__label">Empresa</span>
        <select
          v-model="formEdicion.empresa_id"
          required
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          <option value="" disabled>Seleccione una empresa</option>
          <option
            v-for="empresa in empresas"
            :key="empresa.empresa_id"
            :value="empresa.empresa_id"
          >
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>
      <p v-if="loadingEmpresas" class="form-message" role="status">Cargando empresas…</p>
      <p v-else-if="errorEmpresas" class="form-message form-message--error" role="alert">
        {{ errorEmpresas }}
      </p>
      <p v-else-if="empresas.length === 0" class="form-message" role="status">
        No hay empresas disponibles.
      </p>
      <AppInput v-model="formEdicion.tipo_documento" label="Tipo de documento" placeholder="DNI, RUC, CE…" />
      <AppInput v-model="formEdicion.numero_documento" label="Número de documento" placeholder="Número" />
      <AppInput v-model="formEdicion.nombres" label="Nombres del cliente *" placeholder="Nombre o razón social" />
      <AppInput v-model="formEdicion.telefono" label="Teléfono" type="tel" placeholder="Teléfono" />
      <AppInput v-model="formEdicion.correo" label="Correo electrónico" type="email" placeholder="cliente@correo.com" />
      <AppInput v-model="formEdicion.direccion" label="Dirección" placeholder="Dirección" />
      <p v-if="errorEdicion" class="form-message form-message--error" role="alert">
        {{ errorEdicion }}
      </p>
      <div class="form-actions">
        <AppButton
          type="button"
          variant="secondary"
          :disabled="submitting"
          @click="modalEdicionVisible = false"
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
.form { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; }
.form :deep(.field) { flex: 1; min-width: 190px; }
.form-actions { display: flex; flex-basis: 100%; flex-wrap: wrap; justify-content: flex-end; gap: 10px; }
.edit-form { align-items: end; }
.company-field { display: grid; gap: 7px; color: var(--color-text); }
.field__label { font-size: .88rem; font-weight: 600; }
.company-field select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
.company-field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.company-field select:disabled { cursor: not-allowed; opacity: .65; }
.form-message { flex-basis: 100%; margin: 0; color: var(--color-muted); font-size: .9rem; }
.form-message--error { color: #b42318; }
.form-message--success { color: #067647; }
</style>
