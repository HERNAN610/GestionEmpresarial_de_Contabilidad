<script setup>
import { computed, onMounted, ref } from 'vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import ProveedorForm from '../components/ProveedorForm.vue'
import ProveedorTable from '../components/ProveedorTable.vue'
import { eliminarProveedor, listarProveedores } from '../services/proveedorService'

const authStore = useAuthStore()
const proveedores = ref([])
const busqueda = ref('')
const loading = ref(true)
const error = ref('')
const proveedorEnEdicion = ref(null)
const proveedorEnEliminacion = ref(null)
const modalEliminarVisible = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

const proveedoresFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()
  if (!termino) return proveedores.value

  return proveedores.value.filter((proveedor) =>
    [proveedor.ruc, proveedor.razon_social]
      .some((valor) => String(valor ?? '').toLocaleLowerCase().includes(termino)),
  )
})

const mensajeVacio = computed(() => (
  busqueda.value.trim() && proveedores.value.length > 0
    ? 'No hay proveedores que coincidan con la búsqueda.'
    : 'Aún no hay proveedores registrados.'
))

async function cargarProveedores() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''

  try {
    const resultado = await listarProveedores()
    if (solicitudActual === solicitudListado) {
      proveedores.value = resultado.map((proveedor) => ({
        ...proveedor,
        id: proveedor.proveedor_id,
      }))
    }
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      error.value = requestError?.status
        ? requestError.message
        : 'No se pudieron cargar los proveedores. Comprueba la conexión e inténtalo de nuevo.'
    }
  } finally {
    if (solicitudActual === solicitudListado) {
      loading.value = false
    }
  }
}

async function actualizarListadoTrasCrear() {
  mensajeOperacion.value = ''
  await cargarProveedores()
}

async function actualizarListadoTrasEditar() {
  proveedorEnEdicion.value = null
  await cargarProveedores()
}

function solicitarEliminacion(proveedor) {
  proveedorEnEliminacion.value = proveedor
  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  modalEliminarVisible.value = true
}

function cambiarModalEliminacion(visible) {
  if (eliminando.value && !visible) return

  modalEliminarVisible.value = visible
  if (!visible) {
    proveedorEnEliminacion.value = null
    errorEliminacion.value = ''
  }
}

async function confirmarEliminacion() {
  if (eliminando.value || !proveedorEnEliminacion.value) return

  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorEliminacion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  eliminando.value = true
  try {
    await eliminarProveedor(proveedorEnEliminacion.value.id, authStore.csrfToken)
    mensajeOperacion.value = 'Proveedor eliminado correctamente.'
    modalEliminarVisible.value = false
    proveedorEnEliminacion.value = null
    await cargarProveedores()
  } catch (requestError) {
    errorEliminacion.value = requestError?.status
      ? requestError.message
      : 'No se pudo eliminar el proveedor. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarProveedores)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Proveedores</h1>
      <p class="muted">Mantén actualizados tus proveedores.</p>
    </div>
    <div class="surface-card module-panel">
      <ProveedorForm
        v-if="authStore.canWriteModule('proveedores')"
        :proveedor="proveedorEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListadoTrasEditar"
        @cancel="proveedorEnEdicion = null"
      />
      <div class="table-toolbar">
        <label class="search-field">
          <span>Buscar por RUC o razón social</span>
          <input
            v-model="busqueda"
            type="search"
            placeholder="Ingrese RUC o razón social"
            :disabled="loading || error !== ''"
          />
        </label>
      </div>
      <ProveedorTable
        :rows="proveedoresFiltrados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-write="authStore.canWriteModule('proveedores')"
        :can-delete="authStore.canWriteModule('proveedores')"
        @edit="proveedorEnEdicion = $event"
        @delete="solicitarEliminacion"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <AppModal
      :model-value="modalEliminarVisible"
      title="Eliminar proveedor"
      @update:model-value="cambiarModalEliminacion"
    >
      <div class="delete-confirmation">
        <div class="warning-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
        </div>
        <div class="delete-copy">
          <p>¿Estás seguro de que deseas eliminar este proveedor?</p>
          <p class="supplier-name">{{ proveedorEnEliminacion?.razon_social }}</p>
        </div>
      </div>
      <p v-if="errorEliminacion" class="delete-error" role="alert">
        {{ errorEliminacion }}
      </p>
      <div class="delete-actions">
        <button
          class="cancel-button"
          type="button"
          :disabled="eliminando"
          @click="cambiarModalEliminacion(false)"
        >
          Cancelar
        </button>
        <button
          class="confirm-delete-button"
          type="button"
          :disabled="eliminando"
          @click="confirmarEliminacion"
        >
          {{ eliminando ? 'Eliminando…' : 'Eliminar proveedor' }}
        </button>
      </div>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.table-toolbar { display: flex; justify-content: flex-end; }
.search-field { display: grid; width: min(100%, 360px); gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.search-field input { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.search-field input:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.search-field input:disabled { cursor: not-allowed; opacity: .65; }
.operation-message { margin: 0; color: #067647; font-size: .9rem; }
.delete-confirmation { display: grid; grid-template-columns: 44px 1fr; align-items: start; gap: 14px; }
.warning-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; color: #b54708; background: #fffaeb; }
.warning-icon svg { width: 24px; height: 24px; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.delete-copy p { margin: 0; line-height: 1.5; }
.delete-copy .supplier-name { margin-top: 8px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.delete-error { margin: 16px 0 0; color: #b42318; font-size: .9rem; }
.delete-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 24px; }
.cancel-button, .confirm-delete-button { padding: 10px 15px; border: 0; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; }
.cancel-button { color: var(--color-text); background: #eef1f6; }
.confirm-delete-button { color: #fff; background: #b42318; }
.confirm-delete-button:hover:not(:disabled) { background: #912018; }
.cancel-button:disabled, .confirm-delete-button:disabled { cursor: not-allowed; opacity: .55; }
@media (max-width: 480px) {
  .module-panel { padding: 16px; }
  .delete-actions { flex-direction: column-reverse; }
  .cancel-button, .confirm-delete-button { width: 100%; }
}
</style>
