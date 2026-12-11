<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import UsuarioDetalle from '../components/UsuarioDetalle.vue'
import UsuarioForm from '../components/UsuarioForm.vue'
import UsuarioTable from '../components/UsuarioTable.vue'
import {
  actualizarEstadoUsuario,
  actualizarUsuario,
  listarRoles,
  listarUsuarios,
  obtenerUsuario,
  registrarUsuario,
} from '../services/usuarioService'

const authStore = useAuthStore()

const esAdmin = computed(() => authStore.accessMode === 'full')
const puedeEscribir = computed(() => authStore.canWriteModule('usuarios'))
const currentUserId = computed(() => authStore.user?.usuario_id ?? null)

const usuarios = ref([])
const roles = ref([])

const busqueda = ref('')
const filtroRol = ref('')
const filtroEstado = ref('todos')
const filtroEmpresa = ref('')

const paginaActual = ref(1)
const registrosPorPagina = ref(10)

const loading = ref(true)
const submitting = ref(false)
const error = ref('')
const formError = ref('')
const mensajeOperacion = ref('')

const modalFormularioVisible = ref(false)
const usuarioEnEdicion = ref(null)

const usuarioEnDetalles = ref(null)
const modalDetallesVisible = ref(false)
const detalleLoading = ref(false)
const detalleError = ref('')

const usuarioEnCambioEstado = ref(null)
const estadoDestino = ref('')
const modalEstadoVisible = ref(false)
const cambiandoEstado = ref(false)
const errorEstado = ref('')

let solicitudListado = 0

const usuariosNormalizados = computed(() => {
  return usuarios.value.map((usuario) => ({
    ...usuario,
    usuario_id: usuario.usuario_id ?? usuario.id,
    nombres: usuario.nombres ?? usuario.name ?? '',
    apellidos: usuario.apellidos ?? '',
    correo: usuario.correo ?? usuario.email ?? '',
    rol: usuario.rol ?? usuario.role ?? usuario.rol_nombre ?? '—',
    empresa: usuario.empresa ?? usuario.company ?? usuario.razon_social ?? '—',
  }))
})

const usuariosFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()

  return usuariosNormalizados.value.filter((usuario) => {
    const nombreCompleto = `${usuario.nombres} ${usuario.apellidos}`.trim()

    const coincideTexto = !termino
      || nombreCompleto.toLocaleLowerCase().includes(termino)
      || String(usuario.correo).toLocaleLowerCase().includes(termino)

    const coincideRol = !filtroRol.value
      || String(usuario.rol_id) === String(filtroRol.value)

    const coincideEstado = filtroEstado.value === 'todos'
      || String(usuario.estado).toLowerCase() === filtroEstado.value

    const coincideEmpresa = !filtroEmpresa.value
      || String(usuario.empresa_id) === String(filtroEmpresa.value)

    return coincideTexto && coincideRol && coincideEstado && coincideEmpresa
  })
})

const empresasFiltro = computed(() => {
  const disponibles = new Map()

  for (const usuario of usuariosNormalizados.value) {
    const id = String(usuario.empresa_id ?? '')
    const razonSocial = String(usuario.empresa ?? '')

    if (id && razonSocial && razonSocial !== '—') {
      disponibles.set(id, {
        empresa_id: id,
        razon_social: razonSocial,
      })
    }
  }

  return [...disponibles.values()].sort((a, b) => (
    a.razon_social.localeCompare(b.razon_social)
  ))
})

const totalRegistros = computed(() => usuariosFiltrados.value.length)

const paginasTotales = computed(() => (
  Math.max(1, Math.ceil(totalRegistros.value / registrosPorPagina.value))
))

const usuariosPaginados = computed(() => {
  const inicio = (paginaActual.value - 1) * registrosPorPagina.value

  return usuariosFiltrados.value.slice(
    inicio,
    inicio + registrosPorPagina.value,
  )
})

const rangoInicio = computed(() => (
  totalRegistros.value === 0
    ? 0
    : (paginaActual.value - 1) * registrosPorPagina.value + 1
))

const rangoFin = computed(() => (
  Math.min(
    paginaActual.value * registrosPorPagina.value,
    totalRegistros.value,
  )
))

const mensajeVacio = computed(() => {
  const hayFiltros = busqueda.value.trim() !== ''
    || filtroRol.value !== ''
    || filtroEstado.value !== 'todos'
    || filtroEmpresa.value !== ''

  return hayFiltros
    ? 'No hay usuarios que coincidan con los filtros.'
    : 'Aún no hay usuarios registrados.'
})

const camposDetalleUsuario = computed(() => {
  const usuario = usuarioEnDetalles.value

  if (!usuario) return []

  return [
    { label: 'Identificador', value: usuario.usuario_id ?? usuario.id },
    { label: 'Nombres', value: usuario.nombres },
    { label: 'Apellidos', value: usuario.apellidos },
    { label: 'Correo electrónico', value: usuario.correo ?? usuario.email },
    { label: 'Rol', value: usuario.rol ?? usuario.role },
    { label: 'Empresa', value: usuario.empresa ?? usuario.company },
    {
      label: 'Estado',
      value: usuario.estado === 'activo' ? 'Activo' : 'Inactivo',
    },
    { label: 'Fecha de registro', value: usuario.fecha_registro },
  ]
})

watch(
  [busqueda, filtroRol, filtroEstado, filtroEmpresa],
  () => {
    paginaActual.value = 1
  },
)

watch(paginasTotales, (total) => {
  if (paginaActual.value > total) {
    paginaActual.value = total
  }
})

async function cargarUsuarios() {
  const solicitudActual = ++solicitudListado

  loading.value = true
  error.value = ''

  try {
    const resultado = await listarUsuarios()

    if (solicitudActual === solicitudListado) {
      usuarios.value = resultado
    }
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      usuarios.value = []
      error.value = requestError?.message
        || 'No se pudieron cargar los usuarios. Comprueba la conexión.'
    }
  } finally {
    if (solicitudActual === solicitudListado) {
      loading.value = false
    }
  }
}

async function cargarRoles() {
  try {
    roles.value = await listarRoles()
  } catch (requestError) {
    error.value = requestError?.message || 'No se pudieron cargar los roles.'
  }
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroRol.value = ''
  filtroEstado.value = 'todos'
  filtroEmpresa.value = ''
  paginaActual.value = 1
}

function abrirRegistro() {
  if (!puedeEscribir.value) return

  usuarioEnEdicion.value = null
  formError.value = ''
  mensajeOperacion.value = ''
  modalFormularioVisible.value = true
}

function abrirEdicion(usuario) {
  if (!puedeEscribir.value) return

  usuarioEnEdicion.value = usuario
  formError.value = ''
  mensajeOperacion.value = ''
  modalFormularioVisible.value = true
}

function cerrarFormulario() {
  if (submitting.value) return

  modalFormularioVisible.value = false
  usuarioEnEdicion.value = null
  formError.value = ''
}

async function guardarUsuario(datos, errorValidacion = '') {
  if (!puedeEscribir.value || submitting.value) return

  if (!datos) {
    formError.value = errorValidacion || 'Revisa los datos del formulario.'
    return
  }

  formError.value = ''
  mensajeOperacion.value = ''

  if (!authStore.csrfToken) {
    formError.value = 'La sesión no tiene un token de seguridad válido. Vuelve a iniciar sesión.'
    return
  }

  submitting.value = true

  try {
    if (usuarioEnEdicion.value) {
      const id = usuarioEnEdicion.value.usuario_id ?? usuarioEnEdicion.value.id

      await actualizarUsuario(
        id,
        datos,
        authStore.csrfToken,
      )

      mensajeOperacion.value = 'Usuario actualizado correctamente.'
    } else {
      await registrarUsuario(
        datos,
        authStore.csrfToken,
      )

      mensajeOperacion.value = 'Usuario registrado correctamente.'
    }

    modalFormularioVisible.value = false
    usuarioEnEdicion.value = null

    await cargarUsuarios()
  } catch (requestError) {
    formError.value = requestError?.message
      || 'No se pudo guardar el usuario. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    submitting.value = false
  }
}

async function mostrarDetalles(usuario) {
  usuarioEnDetalles.value = usuario
  modalDetallesVisible.value = true
  detalleLoading.value = true
  detalleError.value = ''

  try {
    const id = usuario.usuario_id ?? usuario.id
    usuarioEnDetalles.value = await obtenerUsuario(id)
  } catch (requestError) {
    detalleError.value = requestError?.message
      || 'No se pudieron cargar los detalles del usuario.'
  } finally {
    detalleLoading.value = false
  }
}

function cerrarDetalles() {
  modalDetallesVisible.value = false
  usuarioEnDetalles.value = null
  detalleError.value = ''
}

function solicitarCambioEstado(usuario, nuevoEstado) {
  if (!puedeEscribir.value) return

  const id = usuario.usuario_id ?? usuario.id

  if (
    currentUserId.value != null
    && String(id) === String(currentUserId.value)
  ) {
    return
  }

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
  if (
    cambiandoEstado.value
    || !usuarioEnCambioEstado.value
    || !puedeEscribir.value
  ) {
    return
  }

  if (!authStore.csrfToken) {
    errorEstado.value = 'La sesión no tiene un token de seguridad válido. Vuelve a iniciar sesión.'
    return
  }

  cambiandoEstado.value = true
  errorEstado.value = ''

  try {
    const id = usuarioEnCambioEstado.value.usuario_id
      ?? usuarioEnCambioEstado.value.id

    await actualizarEstadoUsuario(
      id,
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
    errorEstado.value = requestError?.message
      || 'No se pudo cambiar el estado del usuario.'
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

      <div class="page-actions">
        <AppButton variant="secondary" :disabled="loading" @click="cargarUsuarios">
          {{ loading ? 'Actualizando…' : 'Actualizar listado' }}
        </AppButton>

        <AppButton v-if="puedeEscribir" @click="abrirRegistro">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          Agregar usuario
        </AppButton>
      </div>
    </div>

    <div class="surface-card module-panel">
      <div class="filter-toolbar">
        <label class="filter-field filter-field--search">
          <span>Buscar por nombre o correo</span>
          <input v-model="busqueda" type="search" placeholder="Escribe para buscar…" />
        </label>

        <label class="filter-field">
          <span>Rol</span>
          <select v-model="filtroRol">
            <option value="">Todos los roles</option>
            <option v-for="rol in roles" :key="rol.rol_id" :value="String(rol.rol_id)">
              {{ rol.nombre }}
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

        <label v-if="esAdmin" class="filter-field">
          <span>Empresa</span>
          <select v-model="filtroEmpresa" :disabled="empresasFiltro.length === 0">
            <option value="">Todas las empresas</option>
            <option v-for="empresa in empresasFiltro" :key="empresa.empresa_id" :value="empresa.empresa_id">
              {{ empresa.razon_social }}
            </option>
          </select>
        </label>

        <AppButton variant="secondary" @click="limpiarFiltros">
          Limpiar filtros
        </AppButton>
      </div>

      <p class="results-count" aria-live="polite">
        {{ totalRegistros }}
        {{ totalRegistros === 1 ? 'usuario encontrado' : 'usuarios encontrados' }}
      </p>

      <UsuarioTable :usuarios="usuariosPaginados" :loading="loading" :error="error" :empty-message="mensajeVacio"
        :can-write="puedeEscribir" :current-user-id="currentUserId" @view="mostrarDetalles" @edit="abrirEdicion"
        @deactivate="solicitarCambioEstado($event, 'inactivo')" @reactivate="solicitarCambioEstado($event, 'activo')"
        @retry="cargarUsuarios" />

      <div v-if="!loading && !error && totalRegistros > 0" class="list-meta">
        <span class="muted">
          Mostrando {{ rangoInicio }}–{{ rangoFin }} de {{ totalRegistros }} usuarios
        </span>

        <label class="filter-field filter-field--compact">
          <span>Filas por página</span>
          <select v-model.number="registrosPorPagina">
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
          </select>
        </label>
      </div>

      <AppPagination v-model:current-page="paginaActual" v-model:page-size="registrosPorPagina"
        :total-items="totalRegistros" />

      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <UsuarioForm v-if="puedeEscribir" :open="modalFormularioVisible" :usuario="usuarioEnEdicion" :roles="roles"
      :submitting="submitting" :error="formError" @cancel="cerrarFormulario" @submit="guardarUsuario" />

    <UsuarioDetalle :open="modalDetallesVisible" :usuario="usuarioEnDetalles" :loading="detalleLoading"
      :error="detalleError" @close="cerrarDetalles" />

    <AppModal :model-value="modalEstadoVisible"
      :title="estadoDestino === 'inactivo' ? 'Desactivar usuario' : 'Reactivar usuario'"
      @update:model-value="cambiarModalEstado">
      <div class="delete-confirmation">
        <div class="warning-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
        </div>

        <div class="delete-copy">
          <p>
            {{
              estadoDestino === 'inactivo'
                ? '¿Deseas desactivar a este usuario?'
                : '¿Deseas reactivar a este usuario?'
            }}
          </p>

          <p class="user-name">
            {{
              `${usuarioEnCambioEstado?.nombres ?? usuarioEnCambioEstado?.name ?? ''} ${usuarioEnCambioEstado?.apellidos
                ?? ''}`.trim()
              || usuarioEnCambioEstado?.correo
              || usuarioEnCambioEstado?.email
            }}
          </p>
        </div>
      </div>

      <p v-if="errorEstado" class="delete-error" role="alert">
        {{ errorEstado }}
      </p>

      <div class="delete-actions">
        <button class="cancel-button" type="button" :disabled="cambiandoEstado" @click="cambiarModalEstado(false)">
          Cancelar
        </button>

        <button class="confirm-status-button" :class="estadoDestino === 'inactivo'
          ? 'confirm-status-button--warning'
          : 'confirm-status-button--success'" type="button" :disabled="cambiandoEstado"
          @click="confirmarCambioEstado">
          {{
            cambiandoEstado
              ? 'Procesando…'
              : estadoDestino === 'inactivo'
                ? 'Desactivar usuario'
                : 'Reactivar usuario'
          }}
        </button>
      </div>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin-bottom: 20px;
}

.page-header :deep(svg) {
  width: 18px;
  height: 18px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-width: 2;
}

.page-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.module-panel {
  display: grid;
  gap: 24px;
  padding: 22px;
}

.filter-toolbar {
  display: grid;
  grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(140px, 1fr)) minmax(160px, 1fr) auto;
  align-items: end;
  gap: 12px;
}

.filter-field {
  display: grid;
  min-width: 0;
  gap: 7px;
  color: var(--color-text);
  font-size: .84rem;
  font-weight: 600;
}

.filter-field input,
.filter-field select {
  width: 100%;
  min-width: 0;
  border: 1px solid var(--color-border);
  border-radius: 9px;
  padding: 10px 12px;
  color: inherit;
  background: #fff;
  font: inherit;
}

.filter-field input:focus,
.filter-field select:focus {
  border-color: var(--color-primary);
  outline: none;
  box-shadow: 0 0 0 3px rgba(36, 87, 214, .1);
}

.filter-field select:disabled {
  cursor: not-allowed;
  opacity: .65;
}

.filter-field--compact {
  max-width: 160px;
}

.results-count {
  margin: -10px 0 0;
  color: var(--color-muted);
  font-size: .88rem;
}

.list-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.operation-message {
  margin: 0;
  color: #067647;
  font-size: .9rem;
}

.delete-confirmation {
  display: grid;
  grid-template-columns: 44px 1fr;
  align-items: start;
  gap: 14px;
}

.warning-icon {
  display: grid;
  width: 44px;
  height: 44px;
  place-items: center;
  border-radius: 50%;
  color: #b54708;
  background: #fffaeb;
}

.warning-icon svg {
  width: 24px;
  height: 24px;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.8;
}

.delete-copy p {
  margin: 0;
  line-height: 1.5;
}

.delete-copy .user-name {
  margin-top: 8px;
  color: var(--color-text);
  font-weight: 700;
  overflow-wrap: anywhere;
}

.delete-error {
  margin: 16px 0 0;
  color: #b42318;
  font-size: .9rem;
}

.delete-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 24px;
}

.cancel-button,
.confirm-status-button {
  padding: 10px 15px;
  border: 0;
  border-radius: 9px;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.cancel-button {
  color: var(--color-text);
  background: #eef1f6;
}

.confirm-status-button {
  color: #fff;
}

.confirm-status-button--warning {
  background: #b54708;
}

.confirm-status-button--warning:hover:not(:disabled) {
  background: #93370d;
}

.confirm-status-button--success {
  background: #067647;
}

.confirm-status-button--success:hover:not(:disabled) {
  background: #05603a;
}

.cancel-button:disabled,
.confirm-status-button:disabled {
  cursor: not-allowed;
  opacity: .55;
}

@media (max-width: 900px) {
  .filter-toolbar {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-field--search {
    grid-column: 1 / -1;
  }
}

@media (max-width: 520px) {
  .module-panel {
    padding: 16px;
  }

  .filter-toolbar {
    grid-template-columns: 1fr;
  }

  .filter-field--search {
    grid-column: auto;
  }

  .filter-toolbar :deep(button) {
    width: 100%;
  }
}
</style>
