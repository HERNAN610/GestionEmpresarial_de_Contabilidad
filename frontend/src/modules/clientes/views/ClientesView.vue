<script setup>
import { onMounted, ref } from 'vue'
import { useAuthStore } from '../../../stores/authStore'
import ClienteForm from '../components/ClienteForm.vue'
import ClienteTable from '../components/ClienteTable.vue'
import AppModal from '../../../components/common/AppModal.vue'
import {
  actualizarEstadoCliente,
  eliminarCliente,
  listarClientes,
} from '../services/clienteService'

const authStore = useAuthStore()
const clientes = ref([])
const filtroEstado = ref('activo')
const loading = ref(true)
const error = ref('')
const clienteEnEdicion = ref(null)
const clienteEnCambioEstado = ref(null)
const estadoDestino = ref('')
const modalCambioEstadoVisible = ref(false)
const cambiandoEstado = ref(false)
const errorCambioEstado = ref('')
const clienteEnEliminacion = ref(null)
const modalEliminarVisible = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

async function cargarClientes() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''
  try {
    const resultado = await listarClientes(filtroEstado.value)
    if (solicitudActual === solicitudListado) {
      clientes.value = resultado
    }
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      error.value = requestError?.status
        ? requestError.message
        : 'No se pudieron cargar los clientes. Comprueba la conexión e inténtalo de nuevo.'
    }
  } finally {
    if (solicitudActual === solicitudListado) {
      loading.value = false
    }
  }
}

async function actualizarListadoTrasCrear() {
  clienteEnEdicion.value = null
  filtroEstado.value = 'activo'
  await cargarClientes()
}

async function actualizarListado() {
  clienteEnEdicion.value = null
  await cargarClientes()
}

function solicitarCambioEstado(cliente, nuevoEstado) {
  clienteEnCambioEstado.value = cliente
  estadoDestino.value = nuevoEstado
  errorCambioEstado.value = ''
  mensajeOperacion.value = ''
  modalCambioEstadoVisible.value = true
}

function cambiarModalEstado(visible) {
  if (cambiandoEstado.value && !visible) return

  modalCambioEstadoVisible.value = visible
  if (!visible) {
    clienteEnCambioEstado.value = null
    estadoDestino.value = ''
    errorCambioEstado.value = ''
  }
}

async function confirmarCambioEstado() {
  if (cambiandoEstado.value || !clienteEnCambioEstado.value) return

  errorCambioEstado.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorCambioEstado.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  cambiandoEstado.value = true
  try {
    await actualizarEstadoCliente(
      clienteEnCambioEstado.value.id,
      estadoDestino.value,
      authStore.csrfToken,
    )
    mensajeOperacion.value = estadoDestino.value === 'inactivo'
      ? 'Cliente desactivado correctamente.'
      : 'Cliente reactivado correctamente.'
    modalCambioEstadoVisible.value = false
    clienteEnCambioEstado.value = null
    estadoDestino.value = ''
    await cargarClientes()
  } catch (requestError) {
    errorCambioEstado.value = requestError?.status
      ? requestError.message
      : 'No se pudo cambiar el estado del cliente. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    cambiandoEstado.value = false
  }
}

function solicitarEliminacion(cliente) {
  clienteEnEliminacion.value = cliente
  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  modalEliminarVisible.value = true
}

function cambiarModalEliminacion(visible) {
  if (eliminando.value && !visible) return

  modalEliminarVisible.value = visible
  if (!visible) {
    clienteEnEliminacion.value = null
    errorEliminacion.value = ''
  }
}

async function confirmarEliminacion() {
  if (eliminando.value || !clienteEnEliminacion.value) return

  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorEliminacion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  eliminando.value = true
  try {
    await eliminarCliente(clienteEnEliminacion.value.id, authStore.csrfToken)
    mensajeOperacion.value = 'Cliente eliminado correctamente.'
    clienteEnEdicion.value = null
    modalEliminarVisible.value = false
    clienteEnEliminacion.value = null
    await cargarClientes()
  } catch (requestError) {
    errorEliminacion.value = requestError?.status
      ? requestError.message
      : 'No se pudo eliminar el cliente. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarClientes)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Clientes</h1>
      <p class="muted">Consulta y administra la información de tus clientes.</p>
    </div>
    <div class="surface-card module-panel">
      <ClienteForm
        v-if="authStore.canWriteModule('clientes')"
        :cliente="clienteEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListado"
        @cancel="clienteEnEdicion = null"
      />
      <div class="table-toolbar">
        <label class="filter-field">
          <span>Estado de clientes</span>
          <select v-model="filtroEstado" @change="cargarClientes">
            <option value="todos">Todos</option>
            <option value="activo">Activos</option>
            <option value="inactivo">Inactivos</option>
          </select>
        </label>
      </div>
      <ClienteTable
        :rows="clientes"
        :loading="loading"
        :error="error"
        :can-delete="authStore.canWriteModule('clientes')"
        :can-write="authStore.canWriteModule('clientes')"
        @edit="clienteEnEdicion = $event"
        @delete="solicitarEliminacion"
        @deactivate="solicitarCambioEstado($event, 'inactivo')"
        @reactivate="solicitarCambioEstado($event, 'activo')"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>
    <AppModal
      :model-value="modalCambioEstadoVisible"
      :title="estadoDestino === 'inactivo' ? 'Desactivar cliente' : 'Reactivar cliente'"
      @update:model-value="cambiarModalEstado"
    >
      <div class="status-confirmation">
        <div
          class="status-warning-icon"
          :class="estadoDestino === 'inactivo' ? 'status-warning-icon--deactivate' : 'status-warning-icon--reactivate'"
          aria-hidden="true"
        >
          <svg v-if="estadoDestino === 'inactivo'" viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
          <svg v-else viewBox="0 0 24 24" fill="none">
            <path d="M20 6 9 17l-5-5" />
            <circle cx="12" cy="12" r="9" />
          </svg>
        </div>
        <div class="status-confirmation-copy">
          <template v-if="estadoDestino === 'inactivo'">
            <p>¿Deseas desactivar a este cliente?</p>
            <p>El cliente dejará de estar disponible para nuevas operaciones comerciales, pero conservará su información y todas sus ventas asociadas.</p>
          </template>
          <template v-else>
            <p>¿Deseas reactivar a este cliente?</p>
            <p>El cliente volverá a estar disponible para nuevas operaciones comerciales.</p>
          </template>
          <p class="client-name">{{ clienteEnCambioEstado?.name }}</p>
        </div>
      </div>
      <p v-if="errorCambioEstado" class="delete-error" role="alert">
        {{ errorCambioEstado }}
      </p>
      <div class="delete-actions">
        <button
          class="cancel-button"
          type="button"
          :disabled="cambiandoEstado"
          @click="cambiarModalEstado(false)"
        >
          Cancelar
        </button>
        <button
          class="confirm-status-button"
          :class="estadoDestino === 'inactivo' ? 'confirm-status-button--warning' : 'confirm-status-button--success'"
          type="button"
          :disabled="cambiandoEstado"
          @click="confirmarCambioEstado"
        >
          {{ cambiandoEstado ? 'Procesando…' : estadoDestino === 'inactivo' ? 'Desactivar cliente' : 'Reactivar cliente' }}
        </button>
      </div>
    </AppModal>
    <AppModal
      :model-value="modalEliminarVisible"
      title="Eliminar cliente"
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
          <p>¿Estás seguro de que deseas eliminar este cliente? Esta acción no se puede deshacer.</p>
          <p class="client-name">{{ clienteEnEliminacion?.name }}</p>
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
          {{ eliminando ? 'Eliminando…' : 'Eliminar cliente' }}
        </button>
      </div>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.table-toolbar { display: flex; justify-content: flex-end; }
.filter-field { display: grid; min-width: 180px; gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.filter-field select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.operation-message { margin: 0; color: #067647; font-size: .9rem; }
.status-confirmation { display: grid; grid-template-columns: 44px 1fr; align-items: start; gap: 14px; }
.status-warning-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; }
.status-warning-icon svg { width: 24px; height: 24px; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.status-warning-icon--deactivate { color: #b54708; background: #fffaeb; }
.status-warning-icon--reactivate { color: #067647; background: #ecfdf3; }
.status-confirmation-copy p { margin: 0 0 9px; line-height: 1.5; }
.status-confirmation-copy .client-name { margin-top: 12px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.delete-confirmation { display: grid; grid-template-columns: 44px 1fr; align-items: start; gap: 14px; }
.warning-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; color: #b54708; background: #fffaeb; }
.warning-icon svg { width: 24px; height: 24px; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.delete-copy p { margin: 0; line-height: 1.5; }
.delete-copy .client-name { margin-top: 8px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.delete-error { margin: 16px 0 0; color: #b42318; font-size: .9rem; }
.delete-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 24px; }
.cancel-button, .confirm-delete-button { padding: 10px 15px; border: 0; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; }
.cancel-button { color: var(--color-text); background: #eef1f6; }
.confirm-delete-button { color: #fff; background: #b42318; }
.confirm-delete-button:hover:not(:disabled) { background: #912018; }
.confirm-status-button { padding: 10px 15px; border: 0; border-radius: 9px; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
.confirm-status-button--warning { background: #b54708; }
.confirm-status-button--warning:hover:not(:disabled) { background: #93370d; }
.confirm-status-button--success { background: #067647; }
.confirm-status-button--success:hover:not(:disabled) { background: #05603a; }
.cancel-button:disabled, .confirm-delete-button:disabled { cursor: not-allowed; opacity: .55; }
.confirm-status-button:disabled { cursor: not-allowed; opacity: .55; }
@media (max-width: 480px) {
  .delete-actions { flex-direction: column-reverse; }
  .cancel-button, .confirm-delete-button { width: 100%; }
}
</style>
