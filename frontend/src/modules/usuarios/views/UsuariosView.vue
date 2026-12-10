<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import UsuarioDetalle from '../components/UsuarioDetalle.vue'
import UsuarioForm from '../components/UsuarioForm.vue'
import UsuarioTable from '../components/UsuarioTable.vue'
import {
  actualizarUsuario,
  cambiarEstadoUsuario,
  crearUsuario,
  listarRoles,
  listarUsuarios,
  obtenerUsuario,
} from '../services/usuarioService'

const authStore = useAuthStore()
const canWrite = computed(() => authStore.canWriteModule('usuarios'))
const currentUserId = computed(() => authStore.user?.usuario_id ?? null)

const usuarios = ref([])
const roles = ref([])
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const formError = ref('')
const modalOpen = ref(false)
const selectedUsuario = ref(null)
const detailOpen = ref(false)
const detailLoading = ref(false)
const detailError = ref('')
const detailUsuario = ref(null)

const busqueda = ref('')
const rolFiltro = ref('')
const estadoFiltro = ref('')
const pageSize = ref(10)
const currentPage = ref(1)

const assignableRoles = computed(() => roles.value.filter((role) => role.asignable === true))

const filteredUsuarios = computed(() => {
  const termino = busqueda.value.trim().toLowerCase()

  return usuarios.value.filter((usuario) => {
    const nombreCompleto = `${usuario.nombres ?? ''} ${usuario.apellidos ?? ''}`.trim().toLowerCase()
    const coincideTexto = termino === ''
      || nombreCompleto.includes(termino)
      || String(usuario.correo ?? '').toLowerCase().includes(termino)
    const coincideRol = rolFiltro.value === '' || Number(usuario.rol_id) === Number(rolFiltro.value)
    const coincideEstado = estadoFiltro.value === ''
      || String(usuario.estado ?? '').toLowerCase() === estadoFiltro.value

    return coincideTexto && coincideRol && coincideEstado
  })
})

const totalRegistros = computed(() => filteredUsuarios.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(totalRegistros.value / pageSize.value)))
const usuariosPagina = computed(() => {
  const inicio = (currentPage.value - 1) * pageSize.value
  return filteredUsuarios.value.slice(inicio, inicio + pageSize.value)
})
const rangoInicio = computed(() => (totalRegistros.value === 0 ? 0 : (currentPage.value - 1) * pageSize.value + 1))
const rangoFin = computed(() => Math.min(currentPage.value * pageSize.value, totalRegistros.value))
const mensajeVacio = computed(() => (
  busqueda.value.trim() !== '' || rolFiltro.value !== '' || estadoFiltro.value !== ''
    ? 'No se encontraron usuarios con los filtros aplicados.'
    : 'Aún no hay usuarios registrados.'
))

watch([busqueda, rolFiltro, estadoFiltro, pageSize], () => {
  currentPage.value = 1
})

watch(totalPages, (value) => {
  if (currentPage.value > value) {
    currentPage.value = value
  }
})
async function cargarUsuarios() {
  loading.value = true
  error.value = ''

  try {
    usuarios.value = await listarUsuarios()
  } catch (requestError) {
    usuarios.value = []
    error.value = requestError.message || 'No se pudieron cargar los usuarios.'
  } finally {
    loading.value = false
  }
}

async function cargarRoles() {
  try {
    roles.value = await listarRoles()
  } catch {
    roles.value = []
  }
}

function abrirRegistro() {
  selectedUsuario.value = null
  formError.value = ''
  modalOpen.value = true
}

function abrirEdicion(usuario) {
  selectedUsuario.value = usuario
  formError.value = ''
  modalOpen.value = true
}

async function guardarUsuario(datos) {
  submitting.value = true
  formError.value = ''

  try {
    if (selectedUsuario.value) {
      await actualizarUsuario(selectedUsuario.value.usuario_id, datos, authStore.csrfToken)
    } else {
      await crearUsuario(datos, authStore.csrfToken)
    }
    modalOpen.value = false
    await cargarUsuarios()
  } catch (requestError) {
    formError.value = requestError.message || 'No se pudo guardar el usuario.'
  } finally {
    submitting.value = false
  }
}

async function cambiarEstado(usuario) {
  const activo = String(usuario.estado ?? '').trim().toLowerCase() === 'activo'
  const accion = activo ? 'desactivar' : 'activar'
  const nombre = `${usuario.nombres ?? ''} ${usuario.apellidos ?? ''}`.trim() || usuario.correo

  if (!window.confirm(`¿Deseas ${accion} al usuario "${nombre}"?`)) {
    return
  }

  error.value = ''
  try {
    await cambiarEstadoUsuario(usuario.usuario_id, activo ? 'inactivo' : 'activo', authStore.csrfToken)
    await cargarUsuarios()
  } catch (requestError) {
    error.value = requestError.message || 'No se pudo cambiar el estado del usuario.'
  }
}

async function verUsuario(usuario) {
  detailUsuario.value = usuario
  detailError.value = ''
  detailLoading.value = true
  detailOpen.value = true

  try {
    detailUsuario.value = await obtenerUsuario(usuario.usuario_id)
  } catch (requestError) {
    detailError.value = requestError.message || 'No se pudo cargar el detalle del usuario.'
  } finally {
    detailLoading.value = false
  }
}

function cerrarDetalle() {
  detailOpen.value = false
  detailUsuario.value = null
  detailError.value = ''
}

function limpiarFiltros() {
  busqueda.value = ''
  rolFiltro.value = ''
  estadoFiltro.value = ''
}

function cambiarPagina(pagina) {
  currentPage.value = pagina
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
        <AppButton v-if="canWrite" @click="abrirRegistro">Registrar usuario</AppButton>
      </div>
    </div>
    <p class="local-notice">
      El acceso depende de los permisos del rol: los perfiles de solo lectura pueden consultar usuarios, pero no
      registrarlos, editarlos ni activarlos o desactivarlos.
    </p>
    <div class="surface-card module-panel">
      <div class="list-filters">
        <div class="filter-item">
          <AppInput v-model="busqueda" label="Buscar" type="search" placeholder="Nombre o correo" />
        </div>
        <div class="filter-item filter-item--estado">
          <label class="field">
            <span>Rol</span>
            <select v-model="rolFiltro">
              <option value="">Todos</option>
              <option v-for="role in roles" :key="role.rol_id" :value="role.rol_id">{{ role.nombre }}</option>
            </select>
          </label>
        </div>
        <div class="filter-item filter-item--estado">
          <label class="field">
            <span>Estado</span>
            <select v-model="estadoFiltro">
              <option value="">Todos</option>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </label>
        </div>
        <AppButton variant="secondary" @click="limpiarFiltros">Limpiar filtros</AppButton>
      </div>
      <p v-if="loading" class="muted" role="status">Cargando usuarios…</p>
      <p v-if="error" class="error-message" role="alert">{{ error }}</p>
      <UsuarioTable
        v-if="!loading && !error"
        :usuarios="usuariosPagina"
        :can-write="canWrite"
        :current-user-id="currentUserId"
        :empty-message="mensajeVacio"
        @view="verUsuario"
        @edit="abrirEdicion"
        @toggle="cambiarEstado"
      />
      <div v-if="!loading && !error && totalRegistros > 0" class="list-meta">
        <span class="muted">Mostrando {{ rangoInicio }}–{{ rangoFin }} de {{ totalRegistros }} usuarios</span>
        <label class="field field--compact">
          <span>Filas por página</span>
          <select v-model.number="pageSize">
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
          </select>
        </label>
      </div>
      <AppPagination
        v-if="!loading && !error && totalRegistros > 0"
        :current-page="currentPage"
        :total-pages="totalPages"
        @change="cambiarPagina"
      />
    </div>
    <UsuarioForm
      :open="modalOpen"
      :usuario="selectedUsuario"
      :roles="assignableRoles"
      :submitting="submitting"
      :error="formError"
      @cancel="modalOpen = false"
      @submit="guardarUsuario"
    />
    <UsuarioDetalle
      :open="detailOpen"
      :usuario="detailUsuario"
      :loading="detailLoading"
      :error="detailError"
      @close="cerrarDetalle"
    />
  </section>
</template>
<style scoped>
.page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.page-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.error-message { margin: 0; color: #b42318; }
.local-notice { margin: 0 0 14px; color: var(--color-muted); font-size: .9rem; }
.list-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
.filter-item { flex: 1 1 220px; min-width: 0; }
.filter-item--estado { flex: 0 1 190px; }
.field { display: grid; gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
.field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.list-meta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.field--compact { max-width: 160px; }
@media (max-width: 640px) { .page-header { align-items: flex-start; flex-direction: column; } }
</style>
