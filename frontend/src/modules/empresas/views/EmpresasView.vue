<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import EmpresaDetalle from '../components/EmpresaDetalle.vue'
import EmpresaForm from '../components/EmpresaForm.vue'
import EmpresaTable from '../components/EmpresaTable.vue'
import {
  actualizarEmpresa,
  crearEmpresa,
  eliminarEmpresa,
  listarEmpresas,
  obtenerEmpresa,
} from '../services/empresaService'

const authStore = useAuthStore()
const canWrite = computed(() => authStore.canWriteModule('empresas'))

const empresas = ref([])
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const formError = ref('')
const modalOpen = ref(false)
const selectedEmpresa = ref(null)
const detailOpen = ref(false)
const detailLoading = ref(false)
const detailError = ref('')
const detailEmpresa = ref(null)

const busqueda = ref('')
const estadoFiltro = ref('')
const pageSize = ref(10)
const currentPage = ref(1)

const filteredEmpresas = computed(() => {
  const termino = busqueda.value.trim().toLowerCase()

  return empresas.value.filter((empresa) => {
    const coincideTexto = termino === ''
      || String(empresa.razon_social ?? '').toLowerCase().includes(termino)
      || String(empresa.ruc ?? '').toLowerCase().includes(termino)
    const coincideEstado = estadoFiltro.value === ''
      || String(empresa.estado ?? '').toLowerCase() === estadoFiltro.value

    return coincideTexto && coincideEstado
  })
})

const totalRegistros = computed(() => filteredEmpresas.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(totalRegistros.value / pageSize.value)))
const empresasPagina = computed(() => {
  const inicio = (currentPage.value - 1) * pageSize.value
  return filteredEmpresas.value.slice(inicio, inicio + pageSize.value)
})
const rangoInicio = computed(() => (totalRegistros.value === 0 ? 0 : (currentPage.value - 1) * pageSize.value + 1))
const rangoFin = computed(() => Math.min(currentPage.value * pageSize.value, totalRegistros.value))
const mensajeVacio = computed(() => (
  busqueda.value.trim() !== '' || estadoFiltro.value !== ''
    ? 'No se encontraron empresas con los filtros aplicados.'
    : 'Aún no hay empresas registradas.'
))

watch([busqueda, estadoFiltro, pageSize], () => {
  currentPage.value = 1
})

watch(totalPages, (value) => {
  if (currentPage.value > value) {
    currentPage.value = value
  }
})

async function cargarEmpresas() {
  loading.value = true
  error.value = ''

  try {
    empresas.value = await listarEmpresas()
  } catch (requestError) {
    empresas.value = []
    error.value = requestError.message || 'No se pudieron cargar las empresas.'
  } finally {
    loading.value = false
  }
}

function abrirRegistro() {
  selectedEmpresa.value = null
  formError.value = ''
  modalOpen.value = true
}

function abrirEdicion(empresa) {
  selectedEmpresa.value = empresa
  formError.value = ''
  modalOpen.value = true
}

async function guardarEmpresa(datos) {
  submitting.value = true
  formError.value = ''

  try {
    if (selectedEmpresa.value) {
      await actualizarEmpresa(selectedEmpresa.value.empresa_id, datos, authStore.csrfToken)
    } else {
      await crearEmpresa(datos, authStore.csrfToken)
    }
    modalOpen.value = false
    await cargarEmpresas()
  } catch (requestError) {
    formError.value = requestError.message || 'No se pudo guardar la empresa.'
  } finally {
    submitting.value = false
  }
}

async function borrarEmpresa(empresa) {
  if (!window.confirm(`¿Eliminar la empresa "${empresa.razon_social}"? Esta acción no se puede deshacer.`)) {
    return
  }

  error.value = ''
  try {
    await eliminarEmpresa(empresa.empresa_id, authStore.csrfToken)
    await cargarEmpresas()
  } catch (requestError) {
    error.value = requestError.message || 'No se pudo eliminar la empresa.'
  }
}

async function verEmpresa(empresa) {
  detailEmpresa.value = empresa
  detailError.value = ''
  detailLoading.value = true
  detailOpen.value = true

  try {
    detailEmpresa.value = await obtenerEmpresa(empresa.empresa_id)
  } catch (requestError) {
    detailError.value = requestError.message || 'No se pudo cargar el detalle de la empresa.'
  } finally {
    detailLoading.value = false
  }
}

function cerrarDetalle() {
  detailOpen.value = false
  detailEmpresa.value = null
  detailError.value = ''
}

function limpiarFiltros() {
  busqueda.value = ''
  estadoFiltro.value = ''
}

function cambiarPagina(pagina) {
  currentPage.value = pagina
}

onMounted(cargarEmpresas)
</script>
<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Empresas</h1>
        <p class="muted">Consulta las empresas registradas en MySQL.</p>
      </div>
      <div class="page-actions">
        <AppButton variant="secondary" :disabled="loading" @click="cargarEmpresas">
          {{ loading ? 'Actualizando…' : 'Actualizar listado' }}
        </AppButton>
        <AppButton v-if="canWrite" @click="abrirRegistro">Registrar empresa</AppButton>
      </div>
    </div>
    <p class="local-notice">
      El acceso depende de los permisos del rol: los perfiles de solo lectura pueden consultar empresas, pero no
      registrarlas, editarlas ni eliminarlas.
    </p>
    <div class="surface-card module-panel">
      <div class="list-filters">
        <div class="filter-item">
          <AppInput v-model="busqueda" label="Buscar" type="search" placeholder="Razón social o RUC" />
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
      <p v-if="loading" class="muted" role="status">Cargando empresas…</p>
      <p v-if="error" class="error-message" role="alert">{{ error }}</p>
      <EmpresaTable
        v-if="!loading && !error"
        :empresas="empresasPagina"
        :can-write="canWrite"
        :empty-message="mensajeVacio"
        @edit="abrirEdicion"
        @delete="borrarEmpresa"
        @view="verEmpresa"
      />
      <div v-if="!loading && !error && totalRegistros > 0" class="list-meta">
        <span class="muted">Mostrando {{ rangoInicio }}–{{ rangoFin }} de {{ totalRegistros }} empresas</span>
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
    <EmpresaForm
      :open="modalOpen"
      :empresa="selectedEmpresa"
      :submitting="submitting"
      :error="formError"
      @cancel="modalOpen = false"
      @submit="guardarEmpresa"
    />
    <EmpresaDetalle
      :open="detailOpen"
      :empresa="detailEmpresa"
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
