<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import { useAuthStore } from '../../../stores/authStore'
import ClienteForm from '../components/ClienteForm.vue'
import ClienteTable from '../components/ClienteTable.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import {
  actualizarEstadoCliente,
  eliminarCliente,
  listarClientes,
} from '../services/clienteService'

const authStore = useAuthStore()
const clientes = ref([])
const busqueda = ref('')
const filtroEstado = ref('todos')
const filtroEmpresa = ref('')
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const loading = ref(true)
const error = ref('')
const modalCrearVisible = ref(false)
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

const clientesFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()

  return clientes.value.filter((cliente) => {
    const coincideTexto = !termino
      || [cliente.name, cliente.email, cliente.company]
        .some((value) => String(value ?? '').toLocaleLowerCase().includes(termino))
    const coincideEstado = filtroEstado.value === 'todos' || cliente.estado === filtroEstado.value
    const coincideEmpresa = !filtroEmpresa.value
      || String(cliente.empresa_id) === filtroEmpresa.value

    return coincideTexto && coincideEstado && coincideEmpresa
  })
})

const empresasFiltro = computed(() => {
  const disponibles = new Map()
  for (const cliente of clientes.value) {
    const id = String(cliente.empresa_id ?? '')
    const razonSocial = String(cliente.company ?? '')
    if (id && razonSocial) disponibles.set(id, { empresa_id: id, razon_social: razonSocial })
  }
  return [...disponibles.values()].sort((a, b) => a.razon_social.localeCompare(b.razon_social))
})

const paginasTotales = computed(() => (
  Math.max(1, Math.ceil(clientesFiltrados.value.length / registrosPorPagina.value))
))

const clientesPaginados = computed(() => {
  const start = (paginaActual.value - 1) * registrosPorPagina.value
  return clientesFiltrados.value.slice(start, start + registrosPorPagina.value)
})

const mensajeVacio = computed(() => (
  clientes.value.length > 0
    ? 'No hay clientes que coincidan con los filtros.'
    : 'Aún no hay clientes registrados.'
))

watch([busqueda, filtroEstado, filtroEmpresa], () => {
  paginaActual.value = 1
})

watch(paginasTotales, (total) => {
  if (paginaActual.value > total) paginaActual.value = total
})

async function cargarClientes() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''
  try {
    const resultado = await listarClientes('todos')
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

function limpiarFiltros() {
  busqueda.value = ''
  filtroEstado.value = 'todos'
  filtroEmpresa.value = ''
  paginaActual.value = 1
}

async function actualizarListadoTrasCrear() {
  modalCrearVisible.value = false
  clienteEnEdicion.value = null
  limpiarFiltros()
  mensajeOperacion.value = 'Cliente registrado correctamente.'
  await cargarClientes()
}

async function actualizarListado() {
  clienteEnEdicion.value = null
  mensajeOperacion.value = 'Cliente actualizado correctamente.'
  await cargarClientes()
}

function solicitarEdicion(cliente) {
  mensajeOperacion.value = ''
  clienteEnEdicion.value = cliente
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
      <div>
        <h1 class="page-heading">Clientes</h1>
        <p class="muted">Consulta y administra la información de tus clientes.</p>
      </div>
      <AppButton v-if="authStore.canWriteModule('clientes')" @click="modalCrearVisible = true">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 5v14M5 12h14" />
        </svg>
        Agregar cliente
      </AppButton>
    </div>
    <div class="surface-card module-panel">
      <ClienteForm
        v-if="authStore.canWriteModule('clientes')"
        v-model:create-open="modalCrearVisible"
        :cliente="clienteEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListado"
        @cancel="clienteEnEdicion = null"
      />
      <div class="filter-toolbar">
        <label class="filter-field filter-field--search">
          <span>Buscar por nombre, correo o empresa</span>
          <input v-model="busqueda" type="search" placeholder="Escribe para buscar…" />
        </label>
        <label class="filter-field">
          <span>Empresa</span>
          <select v-model="filtroEmpresa" :disabled="empresasFiltro.length === 0">
            <option value="">Todas las empresas</option>
            <option v-for="empresa in empresasFiltro" :key="empresa.empresa_id" :value="empresa.empresa_id">
              {{ empresa.razon_social }}
            </option>
          </select>
        </label>
        <label class="filter-field">
          <span>Estado</span>
          <select v-model="filtroEstado">
            <option value="todos">Todos</option>
            <option value="activo">Activos</option>
            <option value="inactivo">Inactivos</option>
          </select>
        </label>
        <AppButton variant="secondary" @click="limpiarFiltros">Limpiar filtros</AppButton>
      </div>
      <p class="results-count" aria-live="polite">
        {{ clientesFiltrados.length }} {{ clientesFiltrados.length === 1 ? 'cliente encontrado' : 'clientes encontrados' }}
      </p>
      <ClienteTable
        :rows="clientesPaginados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-delete="authStore.canWriteModule('clientes')"
        :can-write="authStore.canWriteModule('clientes')"
        @edit="solicitarEdicion"
        @delete="solicitarEliminacion"
        @deactivate="solicitarCambioEstado($event, 'inactivo')"
        @reactivate="solicitarCambioEstado($event, 'activo')"
        @retry="cargarClientes"
      />
      <AppPagination
        v-model:current-page="paginaActual"
        v-model:page-size="registrosPorPagina"
        :total-items="clientesFiltrados.length"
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
.page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 20px; }
.page-header :deep(svg) { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-width: 2; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.filter-toolbar { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(160px, 1fr)) auto; align-items: end; gap: 12px; }
.filter-field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); font-size: .84rem; font-weight: 600; }
.filter-field input, .filter-field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.filter-field input:focus, .filter-field select:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.filter-field select:disabled { cursor: not-allowed; opacity: .65; }
.results-count { margin: -10px 0 0; color: var(--color-muted); font-size: .88rem; }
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
@media (max-width: 900px) {
  .filter-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filter-field--search { grid-column: 1 / -1; }
}
@media (max-width: 520px) {
  .module-panel { padding: 16px; }
  .filter-toolbar { grid-template-columns: 1fr; }
  .filter-field--search { grid-column: auto; }
  .filter-toolbar :deep(button) { width: 100%; }
}
</style>
