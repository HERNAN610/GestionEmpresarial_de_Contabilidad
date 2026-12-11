<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppDetailsModal from '../../../components/common/AppDetailsModal.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import ProveedorForm from '../components/ProveedorForm.vue'
import ProveedorTable from '../components/ProveedorTable.vue'
import { eliminarProveedor, listarProveedores } from '../services/proveedorService'

const authStore = useAuthStore()
const proveedores = ref([])
const busqueda = ref('')
const filtroEmpresa = ref('')
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const loading = ref(true)
const error = ref('')
const modalCrearVisible = ref(false)
const proveedorEnEdicion = ref(null)
const proveedorEnDetalles = ref(null)
const modalDetallesVisible = ref(false)
const proveedorEnEliminacion = ref(null)
const modalEliminarVisible = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

const proveedoresFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()
  return proveedores.value.filter((proveedor) => {
    const coincideTexto = !termino
      || [proveedor.ruc, proveedor.razon_social]
        .some((valor) => String(valor ?? '').toLocaleLowerCase().includes(termino))
    const coincideEmpresa = !filtroEmpresa.value
      || String(proveedor.empresa_id) === filtroEmpresa.value
    return coincideTexto && coincideEmpresa
  })
})

const empresasFiltro = computed(() => {
  const disponibles = new Map()
  for (const proveedor of proveedores.value) {
    const id = String(proveedor.empresa_id ?? '')
    const razonSocial = String(proveedor.empresa_razon_social ?? '')
    if (id && razonSocial) disponibles.set(id, { empresa_id: id, razon_social: razonSocial })
  }
  return [...disponibles.values()].sort((a, b) => a.razon_social.localeCompare(b.razon_social))
})

const paginasTotales = computed(() => (
  Math.max(1, Math.ceil(proveedoresFiltrados.value.length / registrosPorPagina.value))
))

const proveedoresPaginados = computed(() => {
  const start = (paginaActual.value - 1) * registrosPorPagina.value
  return proveedoresFiltrados.value.slice(start, start + registrosPorPagina.value)
})

const mensajeVacio = computed(() => (
  proveedores.value.length > 0
    ? 'No hay proveedores que coincidan con los filtros.'
    : 'Aún no hay proveedores registrados.'
))

const camposDetalleProveedor = computed(() => {
  const proveedor = proveedorEnDetalles.value
  if (!proveedor) return []
  return [
    { label: 'Identificador', value: proveedor.proveedor_id ?? proveedor.id },
    { label: 'RUC', value: proveedor.ruc },
    { label: 'Razón social', value: proveedor.razon_social },
    { label: 'Empresa', value: proveedor.empresa_razon_social },
    { label: 'Teléfono', value: proveedor.telefono },
    { label: 'Correo', value: proveedor.correo },
    { label: 'Dirección', value: proveedor.direccion, multiline: true },
    { label: 'Fecha de registro', value: proveedor.fecha_registro },
  ]
})

watch([busqueda, filtroEmpresa], () => {
  paginaActual.value = 1
})

watch(paginasTotales, (total) => {
  if (paginaActual.value > total) paginaActual.value = total
})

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

function limpiarFiltros() {
  busqueda.value = ''
  filtroEmpresa.value = ''
  paginaActual.value = 1
}

async function actualizarListadoTrasCrear() {
  modalCrearVisible.value = false
  limpiarFiltros()
  mensajeOperacion.value = 'Proveedor registrado correctamente.'
  await cargarProveedores()
}

async function actualizarListadoTrasEditar() {
  proveedorEnEdicion.value = null
  mensajeOperacion.value = 'Proveedor actualizado correctamente.'
  await cargarProveedores()
}

function solicitarEdicion(proveedor) {
  mensajeOperacion.value = ''
  proveedorEnEdicion.value = proveedor
}

function mostrarDetalles(proveedor) {
  proveedorEnDetalles.value = proveedor
  modalDetallesVisible.value = true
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
      <div>
        <h1 class="page-heading">Proveedores</h1>
        <p class="muted">Mantén actualizados tus proveedores.</p>
      </div>
      <AppButton v-if="authStore.canWriteModule('proveedores')" @click="modalCrearVisible = true">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 5v14M5 12h14" />
        </svg>
        Agregar proveedor
      </AppButton>
    </div>
    <div class="surface-card module-panel">
      <ProveedorForm
        v-if="authStore.canWriteModule('proveedores')"
        v-model:create-open="modalCrearVisible"
        :proveedor="proveedorEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListadoTrasEditar"
        @cancel="proveedorEnEdicion = null"
      />
      <div class="filter-toolbar">
        <label class="filter-field filter-field--search">
          <span>Buscar por RUC o razón social</span>
          <input
            v-model="busqueda"
            type="search"
            placeholder="Ingrese RUC o razón social"
          />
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
        <AppButton variant="secondary" @click="limpiarFiltros">Limpiar filtros</AppButton>
      </div>
      <p class="results-count" aria-live="polite">
        {{ proveedoresFiltrados.length }} {{ proveedoresFiltrados.length === 1 ? 'proveedor encontrado' : 'proveedores encontrados' }}
      </p>
      <ProveedorTable
        :rows="proveedoresPaginados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-write="authStore.canWriteModule('proveedores')"
        :can-delete="authStore.canWriteModule('proveedores')"
        @details="mostrarDetalles"
        @edit="solicitarEdicion"
        @delete="solicitarEliminacion"
        @retry="cargarProveedores"
      />
      <AppPagination
        v-model:current-page="paginaActual"
        v-model:page-size="registrosPorPagina"
        :total-items="proveedoresFiltrados.length"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <AppDetailsModal
      v-model="modalDetallesVisible"
      title="Detalles del proveedor"
      :fields="camposDetalleProveedor"
    />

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
.page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 20px; }
.page-header :deep(svg) { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-width: 2; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.filter-toolbar { display: grid; grid-template-columns: minmax(240px, 2fr) minmax(180px, 1fr) auto; align-items: end; gap: 12px; }
.filter-field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); font-size: .84rem; font-weight: 600; }
.filter-field input, .filter-field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.filter-field input:focus, .filter-field select:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.filter-field select:disabled { cursor: not-allowed; opacity: .65; }
.results-count { margin: -10px 0 0; color: var(--color-muted); font-size: .88rem; }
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
@media (max-width: 760px) {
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
