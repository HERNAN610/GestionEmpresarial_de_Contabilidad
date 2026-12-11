<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppDetailsModal from '../../../components/common/AppDetailsModal.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import UsuarioForm from '../components/UsuarioForm.vue'
import UsuarioTable from '../components/UsuarioTable.vue'
import { actualizarEstadoUsuario, listarRoles, listarUsuarios } from '../services/usuarioService'

const authStore = useAuthStore()
const esAdmin = computed(() => authStore.accessMode === 'full')
const puedeEscribir = computed(() => authStore.canWriteModule('usuarios'))

const usuarios = ref([])
const roles = ref([])
const busqueda = ref('')
const filtroRol = ref('')
const filtroEstado = ref('todos')
const filtroEmpresa = ref('')
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const loading = ref(true)
const error = ref('')
const modalCrearVisible = ref(false)
const usuarioEnEdicion = ref(null)
const usuarioEnDetalles = ref(null)
const modalDetallesVisible = ref(false)
const usuarioEnCambioEstado = ref(null)
const estadoDestino = ref('')
const modalEstadoVisible = ref(false)
const cambiandoEstado = ref(false)
const errorEstado = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

const usuariosFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()
  return usuarios.value.filter((usuario) => {
    const coincideTexto = !termino
      || [usuario.name, usuario.email]
        .some((valor) => String(valor ?? '').toLocaleLowerCase().includes(termino))
    const coincideRol = !filtroRol.value || String(usuario.rol_id) === filtroRol.value
    const coincideEstado = filtroEstado.value === 'todos' || usuario.estado === filtroEstado.value
    const coincideEmpresa = !filtroEmpresa.value || String(usuario.empresa_id) === filtroEmpresa.value
    return coincideTexto && coincideRol && coincideEstado && coincideEmpresa
  })
})

const empresasFiltro = computed(() => {
  const disponibles = new Map()
  for (const usuario of usuarios.value) {
    const id = String(usuario.empresa_id ?? '')
    const razonSocial = String(usuario.company ?? '')
    if (id && razonSocial) disponibles.set(id, { empresa_id: id, razon_social: razonSocial })
  }
  return [...disponibles.values()].sort((a, b) => a.razon_social.localeCompare(b.razon_social))
})

const paginasTotales = computed(() => (
  Math.max(1, Math.ceil(usuariosFiltrados.value.length / registrosPorPagina.value))
))

const usuariosPaginados = computed(() => {
  const start = (paginaActual.value - 1) * registrosPorPagina.value
  return usuariosFiltrados.value.slice(start, start + registrosPorPagina.value)
})

const mensajeVacio = computed(() => (
  usuarios.value.length > 0
    ? 'No hay usuarios que coincidan con los filtros.'
    : 'Aún no hay usuarios registrados.'
))

const camposDetalleUsuario = computed(() => {
  const usuario = usuarioEnDetalles.value
  if (!usuario) return []
  return [
    { label: 'Identificador', value: usuario.usuario_id ?? usuario.id },
    { label: 'Nombres', value: usuario.nombres },
    { label: 'Apellidos', value: usuario.apellidos },
    { label: 'Correo', value: usuario.correo },
    { label: 'Rol', value: usuario.role },
    { label: 'Empresa', value: usuario.company },
    { label: 'Estado', value: usuario.estado === 'activo' ? 'Activo' : 'Inactivo' },
    { label: 'Fecha de registro', value: usuario.fecha_registro },
  ]
})

watch([busqueda, filtroRol, filtroEstado, filtroEmpresa], () => {
  paginaActual.value = 1
})

watch(paginasTotales, (total) => {
  if (paginaActual.value > total) paginaActual.value = total
})
async function cargarUsuarios() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''
  try {
    const resultado = await listarUsuarios()
    if (solicitudActual === solicitudListado) usuarios.value = resultado
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      usuarios.value = []
      error.value = requestError?.status
        ? requestError.message
        : 'No se pudieron cargar los usuarios. Comprueba la conexión e inténtalo de nuevo.'
    }
  } finally {
    if (solicitudActual === solicitudListado) loading.value = false
  }
}

async function cargarRoles() {
  try {
    roles.value = await listarRoles()
  } catch (requestError) {
    roles.value = []
  }
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroRol.value = ''
  filtroEstado.value = 'todos'
  filtroEmpresa.value = ''
  paginaActual.value = 1
}

async function actualizarListadoTrasCrear() {
  modalCrearVisible.value = false
  usuarioEnEdicion.value = null
  limpiarFiltros()
  mensajeOperacion.value = 'Usuario registrado correctamente.'
  await cargarUsuarios()
}

async function actualizarListadoTrasEditar() {
  usuarioEnEdicion.value = null
  mensajeOperacion.value = 'Usuario actualizado correctamente.'
  await cargarUsuarios()
}

function solicitarEdicion(usuario) {
  mensajeOperacion.value = ''
  usuarioEnEdicion.value = usuario
}

function mostrarDetalles(usuario) {
  usuarioEnDetalles.value = usuario
  modalDetallesVisible.value = true
}

function solicitarCambioEstado(usuario, nuevoEstado) {
  usuarioEnCambioEstado.value = usuario
  estadoDestino.value = nuevoEstado
  errorEstado.value = ''
  mensajeOperacion.value = ''
  modalEstadoVisible.value = true
}

function cambiarModalEstado(visible) {
  if (cambiandoEstado.value && !visible) return
  modalEstadoVisible.value = visible
  if (!visible) {
    usuarioEnCambioEstado.value = null
    estadoDestino.value = ''
    errorEstado.value = ''
  }
}

async function confirmarCambioEstado() {
  if (cambiandoEstado.value || !usuarioEnCambioEstado.value) return
  errorEstado.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorEstado.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }
  cambiandoEstado.value = true
  try {
    await actualizarEstadoUsuario(
      usuarioEnCambioEstado.value.usuario_id ?? usuarioEnCambioEstado.value.id,
      estadoDestino.value,
      authStore.csrfToken,
    )
    mensajeOperacion.value = estadoDestino.value === 'inactivo'
      ? 'Usuario desactivado correctamente.'
      : 'Usuario reactivado correctamente.'
    modalEstadoVisible.value = false
    usuarioEnCambioEstado.value = null
    estadoDestino.value = ''
    await cargarUsuarios()
  } catch (requestError) {
    errorEstado.value = requestError?.status
      ? requestError.message
      : 'No se pudo cambiar el estado del usuario. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    cambiandoEstado.value = false
  }
}

onMounted(() => {
  cargarUsuarios()
  cargarRoles()
})
</script>
<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Usuarios</h1>
        <p class="muted">Gestiona las cuentas y roles de acceso.</p>
      </div>
      <AppButton v-if="puedeEscribir" @click="modalCrearVisible = true">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 5v14M5 12h14" />
        </svg>
        Agregar usuario
      </AppButton>
    </div>
    <div class="surface-card module-panel">
      <UsuarioForm
        v-if="puedeEscribir"
        v-model:create-open="modalCrearVisible"
        :usuario="usuarioEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListadoTrasEditar"
        @cancel="usuarioEnEdicion = null"
      />
      <div class="filter-toolbar">
        <label class="filter-field filter-field--search">
          <span>Buscar por nombre o correo</span>
          <input v-model="busqueda" type="search" placeholder="Escribe para buscar…" />
        </label>
        <label class="filter-field">
          <span>Rol</span>
          <select v-model="filtroRol">
            <option value="">Todos los roles</option>
            <option v-for="rol in roles" :key="rol.rol_id" :value="String(rol.rol_id)">{{ rol.nombre }}</option>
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
        <label v-if="esAdmin" class="filter-field">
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
        {{ usuariosFiltrados.length }} {{ usuariosFiltrados.length === 1 ? 'usuario encontrado' : 'usuarios encontrados' }}
      </p>
      <UsuarioTable
        :rows="usuariosPaginados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-write="puedeEscribir"
        @details="mostrarDetalles"
        @edit="solicitarEdicion"
        @deactivate="solicitarCambioEstado($event, 'inactivo')"
        @reactivate="solicitarCambioEstado($event, 'activo')"
        @retry="cargarUsuarios"
      />
      <AppPagination
        v-model:current-page="paginaActual"
        v-model:page-size="registrosPorPagina"
        :total-items="usuariosFiltrados.length"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <AppDetailsModal
      v-model="modalDetallesVisible"
      title="Detalles del usuario"
      :fields="camposDetalleUsuario"
    />

    <AppModal
      :model-value="modalEstadoVisible"
      :title="estadoDestino === 'inactivo' ? 'Desactivar usuario' : 'Reactivar usuario'"
      @update:model-value="cambiarModalEstado"
    >
      <div class="delete-confirmation">
        <div class="warning-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
        </div>
        <div class="delete-copy">
          <p>{{ estadoDestino === 'inactivo' ? '¿Deseas desactivar a este usuario?' : '¿Deseas reactivar a este usuario?' }}</p>
          <p class="user-name">{{ usuarioEnCambioEstado?.name }}</p>
        </div>
      </div>
      <p v-if="errorEstado" class="delete-error" role="alert">
        {{ errorEstado }}
      </p>
      <div class="delete-actions">
        <button class="cancel-button" type="button" :disabled="cambiandoEstado" @click="cambiarModalEstado(false)">
          Cancelar
        </button>
        <button
          class="confirm-status-button"
          :class="estadoDestino === 'inactivo' ? 'confirm-status-button--warning' : 'confirm-status-button--success'"
          type="button"
          :disabled="cambiandoEstado"
          @click="confirmarCambioEstado"
        >
          {{ cambiandoEstado ? 'Procesando…' : estadoDestino === 'inactivo' ? 'Desactivar usuario' : 'Reactivar usuario' }}
        </button>
      </div>
    </AppModal>
  </section>
</template>
<style scoped>
.page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 20px; }
.page-header :deep(svg) { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-width: 2; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.filter-toolbar { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(140px, 1fr)) minmax(160px, 1fr) auto; align-items: end; gap: 12px; }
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
.delete-copy .user-name { margin-top: 8px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.delete-error { margin: 16px 0 0; color: #b42318; font-size: .9rem; }
.delete-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 24px; }
.cancel-button, .confirm-status-button { padding: 10px 15px; border: 0; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; }
.cancel-button { color: var(--color-text); background: #eef1f6; }
.confirm-status-button { color: #fff; }
.confirm-status-button--warning { background: #b54708; }
.confirm-status-button--warning:hover:not(:disabled) { background: #93370d; }
.confirm-status-button--success { background: #067647; }
.confirm-status-button--success:hover:not(:disabled) { background: #05603a; }
.cancel-button:disabled, .confirm-status-button:disabled { cursor: not-allowed; opacity: .55; }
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
