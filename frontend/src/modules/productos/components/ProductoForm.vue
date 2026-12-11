<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import { listarEmpresas } from '../../empresas/services/empresaService'
import { actualizarProducto, registrarProducto } from '../services/productoService'

const props = defineProps({
  producto: { type: Object, default: null },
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

const valoresIniciales = () => ({
  empresa_id: '',
  nombre: '',
  descripcion: '',
  precio_compra: '',
  precio_venta: '',
  stock: '0',
  estado: 'activo',
})

const form = reactive(valoresIniciales())
const formEdicion = reactive(valoresIniciales())

function limpiarFormulario() {
  Object.assign(form, valoresIniciales())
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
  () => props.producto,
  (producto) => {
    errorEdicion.value = ''
    if (!producto) {
      modalEdicionVisible.value = false
      limpiarFormularioEdicion()
      return
    }

    Object.assign(formEdicion, {
      empresa_id: producto.empresa_id === null ? '' : String(producto.empresa_id),
      nombre: producto.nombre ?? '',
      descripcion: producto.descripcion ?? '',
      precio_compra: producto.precio_compra ?? '',
      precio_venta: producto.precio_venta ?? '',
      stock: producto.stock === null ? '' : String(producto.stock),
      estado: producto.estado ?? '',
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

watch(modalEdicionVisible, (visible, wasVisible) => {
  if (!visible && wasVisible && props.producto) {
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
  if (typeof datos.empresa_id !== 'string' || !/^\d+$/.test(datos.empresa_id.trim())) {
    return 'Seleccione una empresa válida.'
  }
  const empresaId = Number(datos.empresa_id.trim())
  if (!Number.isSafeInteger(empresaId) || empresaId <= 0) {
    return 'Seleccione una empresa válida.'
  }
  if (!empresas.value.some((empresa) => Number(empresa.empresa_id) === empresaId)) {
    return 'La empresa seleccionada ya no está disponible.'
  }
  if (typeof datos.nombre !== 'string' || datos.nombre.trim() === '') {
    return 'El nombre del producto es obligatorio.'
  }
  if (Array.from(datos.nombre.trim()).length > 150) {
    return 'El nombre del producto no puede superar 150 caracteres.'
  }
  if (typeof datos.descripcion !== 'string') {
    return 'La descripción debe ser texto.'
  }
  for (const [field, label] of [
    ['precio_compra', 'precio de compra'],
    ['precio_venta', 'precio de venta'],
  ]) {
    const value = datos[field]
    if (typeof value !== 'string') {
      return `El ${label} debe ser un número no negativo con hasta 2 decimales.`
    }
    if (value.trim() && !/^\d+(?:\.\d{1,2})?$/.test(value.trim())) {
      return `El ${label} debe ser un número no negativo con hasta 2 decimales.`
    }
    if (value.trim() && value.trim().split('.')[0].length > 10) {
      return `El ${label} supera el máximo permitido.`
    }
  }
  if (typeof datos.stock !== 'string' || !/^\d+$/.test(datos.stock.trim())) {
    return 'El stock debe ser un entero no negativo.'
  }
  const stock = Number(datos.stock.trim())
  if (!Number.isSafeInteger(stock) || stock > 2147483647) {
    return 'El stock está fuera del rango permitido.'
  }
  if (!['activo', 'inactivo'].includes(datos.estado)) {
    return 'Seleccione el estado activo o inactivo.'
  }
  return ''
}

function obtenerDatos(datos) {
  const precioCompra = datos.precio_compra.trim()
  const precioVenta = datos.precio_venta.trim()
  return {
    empresa_id: Number(datos.empresa_id.trim()),
    nombre: datos.nombre.trim(),
    descripcion: datos.descripcion.trim() || null,
    precio_compra: precioCompra || null,
    precio_venta: precioVenta || null,
    stock: Number(datos.stock.trim()),
    estado: datos.estado,
  }
}

async function submitProducto() {
  if (submitting.value) return

  errorFormulario.value = validarFormulario(form)
  if (errorFormulario.value) return
  if (!authStore.csrfToken) {
    errorFormulario.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const producto = await registrarProducto(obtenerDatos(form), authStore.csrfToken)
    limpiarFormulario()
    emit('created', producto)
    emit('update:createOpen', false)
  } catch (error) {
    errorFormulario.value = error?.status
      ? error.message
      : 'No se pudo registrar el producto. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}

function cambiarModalEdicion(visible) {
  if (submitting.value && !visible) return
  modalEdicionVisible.value = visible
}

async function submitEdicion() {
  if (submitting.value || !props.producto) return

  errorEdicion.value = validarFormulario(formEdicion)
  if (errorEdicion.value) return
  if (!authStore.csrfToken) {
    errorEdicion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  submitting.value = true
  try {
    const producto = await actualizarProducto(
      props.producto.producto_id ?? props.producto.id,
      obtenerDatos(formEdicion),
      authStore.csrfToken,
    )
    emit('updated', producto)
  } catch (error) {
    errorEdicion.value = error?.status
      ? error.message
      : 'No se pudo actualizar el producto. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AppModal
    :model-value="createOpen"
    title="Agregar producto"
    @update:model-value="cambiarModalCrear"
  >
    <form class="form product-form" novalidate @submit.prevent="submitProducto">
    <label class="field">
      <span class="field__label">Empresa *</span>
      <select
        v-model="form.empresa_id"
        required
        :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
      >
        <option value="" disabled>Seleccione una empresa</option>
        <option v-for="empresa in empresas" :key="empresa.empresa_id" :value="String(empresa.empresa_id)">
          {{ empresa.razon_social }}
        </option>
      </select>
    </label>
    <label class="field">
      <span class="field__label">Nombre del producto *</span>
      <input v-model="form.nombre" type="text" maxlength="150" required :disabled="submitting" />
    </label>
    <label class="field">
      <span class="field__label">Descripción</span>
      <textarea v-model="form.descripcion" rows="2" :disabled="submitting" />
    </label>
    <label class="field">
      <span class="field__label">Precio de compra</span>
      <input
        v-model="form.precio_compra"
        type="text"
        inputmode="decimal"
        pattern="[0-9]+([.][0-9]{1,2})?"
        placeholder="0.00"
        :disabled="submitting"
      />
    </label>
    <label class="field">
      <span class="field__label">Precio de venta</span>
      <input
        v-model="form.precio_venta"
        type="text"
        inputmode="decimal"
        pattern="[0-9]+([.][0-9]{1,2})?"
        placeholder="0.00"
        :disabled="submitting"
      />
    </label>
    <label class="field">
      <span class="field__label">Stock inicial *</span>
      <input v-model="form.stock" type="text" inputmode="numeric" pattern="[0-9]+" required :disabled="submitting" />
    </label>
    <label class="field">
      <span class="field__label">Estado *</span>
      <select v-model="form.estado" required :disabled="submitting">
        <option value="activo">Activo</option>
        <option value="inactivo">Inactivo</option>
      </select>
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
        {{ submitting ? 'Guardando…' : 'Agregar producto' }}
      </AppButton>
    </div>
    </form>
  </AppModal>

  <AppModal
    :model-value="modalEdicionVisible"
    title="Editar producto"
    @update:model-value="cambiarModalEdicion"
  >
    <form class="form edit-form" @submit.prevent="submitEdicion">
      <label class="field">
        <span class="field__label">Empresa *</span>
        <select
          v-model="formEdicion.empresa_id"
          required
          :disabled="submitting || loadingEmpresas || errorEmpresas !== '' || empresas.length === 0"
        >
          <option value="" disabled>Seleccione una empresa</option>
          <option v-for="empresa in empresas" :key="empresa.empresa_id" :value="String(empresa.empresa_id)">
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Nombre del producto *</span>
        <input v-model="formEdicion.nombre" type="text" maxlength="150" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Descripción</span>
        <textarea v-model="formEdicion.descripcion" rows="2" :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Precio de compra</span>
        <input
          v-model="formEdicion.precio_compra"
          type="text"
          inputmode="decimal"
          pattern="[0-9]+([.][0-9]{1,2})?"
          :disabled="submitting"
        />
      </label>
      <label class="field">
        <span class="field__label">Precio de venta</span>
        <input
          v-model="formEdicion.precio_venta"
          type="text"
          inputmode="decimal"
          pattern="[0-9]+([.][0-9]{1,2})?"
          :disabled="submitting"
        />
      </label>
      <label class="field">
        <span class="field__label">Stock *</span>
        <input v-model="formEdicion.stock" type="text" inputmode="numeric" pattern="[0-9]+" required :disabled="submitting" />
      </label>
      <label class="field">
        <span class="field__label">Estado *</span>
        <select v-model="formEdicion.estado" required :disabled="submitting">
          <option value="" disabled>Seleccione un estado</option>
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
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
.form { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); align-items: end; gap: 14px; }
.field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); }
.field__label { font-size: .88rem; font-weight: 600; }
.field input, .field select, .field textarea { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; font: inherit; outline: none; }
.field textarea { resize: vertical; }
.field input:focus, .field select:focus, .field textarea:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.field input:disabled, .field select:disabled, .field textarea:disabled { cursor: not-allowed; opacity: .65; }
.field:nth-of-type(3) { grid-column: span 2; }
.form-actions { display: flex; grid-column: 1 / -1; flex-wrap: wrap; justify-content: flex-end; gap: 10px; }
.form-message { grid-column: 1 / -1; margin: 0; color: var(--color-muted); font-size: .9rem; }
.form-message--error { color: #b42318; }
.form-message--success { color: #067647; }
.edit-form { padding-top: 2px; }
@media (max-width: 560px) {
  .field:nth-of-type(3) { grid-column: auto; }
  .form-actions { flex-direction: column-reverse; }
  .form-actions :deep(button) { width: 100%; }
}
</style>
