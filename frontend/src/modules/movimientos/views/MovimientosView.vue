<script setup>
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '../../../stores/authStore'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppTable from '../../../components/common/AppTable.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import AppBadge from '../../../components/common/AppBadge.vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'
import MovimientoForm from '../components/MovimientoForm.vue'
import DetalleMovimiento from '../components/DetalleMovimiento.vue'
import {
  eliminarMovimiento,
  listarMovimientos,
  obtenerMovimiento,
} from '../services/movimientoService'

const authStore = useAuthStore()
const movements = ref([])
const selectedMovement = ref(null)
const search = ref('')
const typeFilter = ref('')
const categoryFilter = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const currentPage = ref(1)
const pageSize = 8
const isLoading = ref(false)
const isLoadingDetail = ref(false)
const isFormOpen = ref(false)
const isDetailOpen = ref(false)
const isEditing = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const columns = [
  { key: 'movimiento_id', label: 'ID' },
  { key: 'fecha', label: 'Fecha' },
  { key: 'tipo', label: 'Tipo' },
  { key: 'categoria', label: 'Categoría' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'monto', label: 'Monto' },
  { key: 'metodo_pago', label: 'Método' },
]

const categories = computed(() =>
  [...new Map(
    movements.value.map((movement) => [
      movement.categoria_id,
      movement.categoria,
    ]),
  ).entries()].map(([categoria_id, nombre]) => ({ categoria_id, nombre })),
)

const filteredMovements = computed(() => {
  const term = search.value.trim().toLowerCase()

  return movements.value.filter((movement) => {
    const matchesSearch = !term
      || String(movement.descripcion ?? '').toLowerCase().includes(term)

    const matchesType = !typeFilter.value
      || movement.tipo === typeFilter.value

    const matchesCategory = !categoryFilter.value
      || String(movement.categoria_id) === categoryFilter.value

    const matchesFrom = !dateFrom.value
      || movement.fecha >= dateFrom.value

    const matchesTo = !dateTo.value
      || movement.fecha <= dateTo.value

    return matchesSearch
      && matchesType
      && matchesCategory
      && matchesFrom
      && matchesTo
  })
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredMovements.value.length / pageSize)),
)

const rows = computed(() =>
  filteredMovements.value
    .slice((currentPage.value - 1) * pageSize, currentPage.value * pageSize)
    .map((movement) => ({
      ...movement,
      id: movement.movimiento_id,
      fecha: formatDateValue(movement.fecha),
      tipo: movement.tipo === 'ingreso' ? 'Ingreso' : 'Egreso',
      monto: formatCurrency(movement.monto, 'PEN', 'es-PE'),
      metodo_pago: movement.metodo_pago || '—',
    })),
)

const totals = computed(() =>
  filteredMovements.value.reduce(
    (result, movement) => {
      const amount = Number(movement.monto || 0)
      if (movement.tipo === 'ingreso') result.ingresos += amount
      if (movement.tipo === 'egreso') result.egresos += amount
      result.balance = result.ingresos - result.egresos
      return result
    },
    { ingresos: 0, egresos: 0, balance: 0 },
  ),
)

function formatDateValue(value) {
  if (!value) return '—'

  const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
    ? new Date(`${value}T00:00:00`)
    : value

  return formatDate(date, 'es-PE', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  })
}

function statusVariant(tipo) {
  return String(tipo).toLowerCase() === 'ingreso' ? 'success' : 'danger'
}

function changePage(page) {
  currentPage.value = Math.min(Math.max(page, 1), totalPages.value)
}

function resetPage() {
  changePage(1)
}

async function loadMovements() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    movements.value = await listarMovimientos()
    currentPage.value = 1
  } catch (error) {
    errorMessage.value =
      error?.message || 'No se pudieron cargar los movimientos.'
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  selectedMovement.value = null
  isEditing.value = false
  isFormOpen.value = true
}

function openEdit(movement) {
  if (movement.vinculado) return

  selectedMovement.value = movements.value.find(
    (item) => item.movimiento_id === movement.movimiento_id,
  ) ?? movement
  isEditing.value = true
  isFormOpen.value = true
}

async function showDetail(movement) {
  isDetailOpen.value = true
  isLoadingDetail.value = true
  errorMessage.value = ''

  try {
    selectedMovement.value = await obtenerMovimiento(movement.movimiento_id)
  } catch (error) {
    selectedMovement.value = null
    errorMessage.value =
      error?.message || 'No se pudo consultar el movimiento.'
  } finally {
    isLoadingDetail.value = false
  }
}

async function handleSaved() {
  isFormOpen.value = false
  successMessage.value = isEditing.value
    ? 'Movimiento actualizado correctamente.'
    : 'Movimiento registrado correctamente.'
  await loadMovements()
}

async function removeMovement(movement) {
  if (
    movement.vinculado
    || !window.confirm('¿Deseas eliminar este movimiento?')
  ) {
    return
  }

  try {
    await eliminarMovimiento(movement.movimiento_id)
    successMessage.value = 'Movimiento eliminado correctamente.'
    await loadMovements()
  } catch (error) {
    errorMessage.value =
      error?.message || 'No se pudo eliminar el movimiento.'
  }
}

onMounted(loadMovements)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Movimientos</h1>
        <p class="muted">Registro de ingresos y egresos del negocio.</p>
      </div>
      <AppButton
        v-if="authStore.canWriteModule('movimientos')"
        @click="openCreate"
      >
        Nuevo movimiento
      </AppButton>
    </div>

    <div v-if="successMessage" class="notice notice--success" role="status">
      {{ successMessage }}
      <button aria-label="Cerrar mensaje" @click="successMessage = ''">×</button>
    </div>
    <div v-if="errorMessage" class="notice notice--error" role="alert">
      {{ errorMessage }}
      <button aria-label="Cerrar mensaje" @click="errorMessage = ''">×</button>
    </div>

    <div class="summary-cards">
      <div><span>Ingresos</span><strong>{{ formatCurrency(totals.ingresos, 'PEN', 'es-PE') }}</strong></div>
      <div><span>Egresos</span><strong>{{ formatCurrency(totals.egresos, 'PEN', 'es-PE') }}</strong></div>
      <div><span>Balance</span><strong>{{ formatCurrency(totals.balance, 'PEN', 'es-PE') }}</strong></div>
    </div>

    <div class="surface-card module-panel">
      <div class="filters">
        <div class="field search-field">
          <label class="field__label" for="movimientos-busqueda">Buscar</label>
          <input
            id="movimientos-busqueda"
            v-model="search"
            type="search"
            placeholder="Descripción"
            @input="resetPage"
          />
        </div>

        <div class="field">
          <label class="field__label" for="movimientos-tipo">Tipo</label>
          <select id="movimientos-tipo" v-model="typeFilter" @change="resetPage">
            <option value="">Todos</option>
            <option value="ingreso">Ingreso</option>
            <option value="egreso">Egreso</option>
          </select>
        </div>

        <div class="field">
          <label class="field__label" for="movimientos-categoria">Categoría</label>
          <select
            id="movimientos-categoria"
            v-model="categoryFilter"
            @change="resetPage"
          >
            <option value="">Todas</option>
            <option
              v-for="category in categories"
              :key="category.categoria_id"
              :value="category.categoria_id"
            >
              {{ category.nombre }}
            </option>
          </select>
        </div>

        <div class="field">
          <label class="field__label" for="movimientos-desde">Desde</label>
          <input id="movimientos-desde" v-model="dateFrom" type="date" @change="resetPage" />
        </div>

        <div class="field">
          <label class="field__label" for="movimientos-hasta">Hasta</label>
          <input id="movimientos-hasta" v-model="dateTo" type="date" @change="resetPage" />
        </div>
      </div>

      <p v-if="isLoading" class="state">Cargando movimientos...</p>
      <AppTable
        v-else
        :columns="columns"
        :rows="rows"
        empty-message="No hay movimientos que coincidan con los filtros."
      >
        <template #header><th>Estado</th><th>Acciones</th></template>
        <template #row="{ row }">
          <td>
            <AppBadge :variant="statusVariant(row.tipo)">
              {{ row.tipo }}
            </AppBadge>
          </td>
          <td class="actions">
            <AppButton variant="ghost" @click="showDetail(row)">Detalle</AppButton>
            <AppButton
              v-if="authStore.canWriteModule('movimientos') && !row.vinculado"
              variant="secondary"
              @click="openEdit(row)"
            >
              Editar
            </AppButton>
            <AppButton
              v-if="authStore.canWriteModule('movimientos') && !row.vinculado"
              variant="ghost"
              @click="removeMovement(row)"
            >
              Eliminar
            </AppButton>
          </td>
        </template>
      </AppTable>

      <AppPagination
        v-if="!isLoading && filteredMovements.length > 0"
        :current-page="currentPage"
        :total-pages="totalPages"
        @change="changePage"
      />
    </div>

    <AppModal
      v-model="isFormOpen"
      :title="isEditing ? 'Editar movimiento' : 'Registrar movimiento'"
      size="wide"
    >
      <MovimientoForm
        :movimiento="isEditing ? selectedMovement : null"
        @saved="handleSaved"
        @cancel="isFormOpen = false"
      />
    </AppModal>

    <AppModal v-model="isDetailOpen" title="Detalle del movimiento" size="wide">
      <p v-if="isLoadingDetail" class="state">Cargando detalle...</p>
      <DetalleMovimiento
        v-else-if="selectedMovement"
        :movimiento="selectedMovement"
      />
      <p v-else class="state">No se pudo cargar el detalle.</p>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.page-header p { margin: 6px 0 0; }
.summary-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.summary-cards div { display: grid; gap: 5px; padding: 16px; border: 1px solid var(--color-border); border-radius: 10px; background: white; }
.summary-cards span { color: var(--color-muted); font-size: .82rem; }
.summary-cards strong { font-size: 1.1rem; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.filters { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(4, minmax(140px, 1fr)); gap: 12px; }
.field { display: grid; gap: 7px; min-width: 0; }
.field__label { font-size: .88rem; font-weight: 600; }
.field input,
.field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; outline: none; }
.field input:focus,
.field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.actions { display: flex; gap: 8px; }
.state { margin: 0; padding: 24px; color: var(--color-muted); text-align: center; }
.notice { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; border-radius: 9px; padding: 11px 14px; }
.notice button { border: 0; background: none; font-size: 1.2rem; }
.notice--success { color: #067647; background: #ecfdf3; }
.notice--error { color: #b42318; background: #fef3f2; }
@media (max-width: 900px) {
  .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .summary-cards { grid-template-columns: 1fr; }
}
@media (max-width: 700px) {
  .page-header { align-items: stretch; flex-direction: column; }
  .filters { grid-template-columns: 1fr; }
  .actions { align-items: stretch; flex-direction: column; }
}
</style>
