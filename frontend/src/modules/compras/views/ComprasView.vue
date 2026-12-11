<script setup>
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '../../../stores/authStore'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppTable from '../../../components/common/AppTable.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'
import CompraForm from '../components/CompraForm.vue'
import DetalleCompra from '../components/DetalleCompra.vue'
import { listarCompras, obtenerCompra } from '../services/compraService'

const authStore = useAuthStore()
const compras = ref([])
const selectedPurchase = ref(null)
const search = ref('')
const currentPage = ref(1)
const pageSize = 8
const isLoading = ref(false)
const isLoadingDetail = ref(false)
const isFormOpen = ref(false)
const isDetailOpen = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const columns = [
  { key: 'compra_id', label: 'ID' },
  { key: 'numero_comprobante', label: 'Comprobante' },
  { key: 'proveedor', label: 'Proveedor' },
  { key: 'fecha_compra', label: 'Fecha' },
  { key: 'subtotal', label: 'Subtotal' },
  { key: 'impuesto', label: 'Impuesto' },
  { key: 'total', label: 'Total' },
  { key: 'estado', label: 'Estado' },
]

const filteredPurchases = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return compras.value

  return compras.value.filter((purchase) =>
    [
      purchase.numero_comprobante,
      purchase.proveedor,
      purchase.estado,
    ].some((value) => String(value ?? '').toLowerCase().includes(term)),
  )
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredPurchases.value.length / pageSize)),
)

const rows = computed(() =>
  filteredPurchases.value
    .slice((currentPage.value - 1) * pageSize, currentPage.value * pageSize)
    .map((purchase) => ({
      ...purchase,
      id: purchase.compra_id,
      fecha_compra: formatPurchaseDate(purchase.fecha_compra),
      subtotal: formatCurrency(purchase.subtotal, 'PEN', 'es-PE'),
      impuesto: formatCurrency(purchase.impuesto, 'PEN', 'es-PE'),
      total: formatCurrency(purchase.total, 'PEN', 'es-PE'),
    })),
)

function formatPurchaseDate(value) {
  const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
    ? new Date(`${value}T00:00:00`)
    : value

  return formatDate(date, 'es-PE', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  })
}

function changePage(page) {
  currentPage.value = Math.min(Math.max(page, 1), totalPages.value)
}

async function loadPurchases() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    compras.value = await listarCompras()
    currentPage.value = 1
  } catch (error) {
    errorMessage.value = error?.message || 'No se pudieron cargar las compras.'
  } finally {
    isLoading.value = false
  }
}

async function showDetail(purchase) {
  isDetailOpen.value = true
  isLoadingDetail.value = true
  errorMessage.value = ''

  try {
    selectedPurchase.value = await obtenerCompra(purchase.compra_id)
  } catch (error) {
    selectedPurchase.value = null
    errorMessage.value = error?.message || 'No se pudo consultar la compra.'
  } finally {
    isLoadingDetail.value = false
  }
}

async function handleSaved(purchase) {
  isFormOpen.value = false
  successMessage.value =
    `Compra registrada correctamente. Comprobante: ${purchase.numero_comprobante}.`
  await loadPurchases()
}

onMounted(loadPurchases)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Compras</h1>
        <p class="muted">Consulta y registra compras de la empresa.</p>
      </div>
      <AppButton
        v-if="authStore.canWriteModule('compras')"
        @click="isFormOpen = true"
      >
        Nueva compra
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

    <div class="surface-card module-panel">
      <div class="toolbar">
        <label for="compras-busqueda">Buscar compra</label>
        <input
          id="compras-busqueda"
          v-model="search"
          type="search"
          placeholder="Comprobante, proveedor o estado"
          @input="changePage(1)"
        />
      </div>

      <p v-if="isLoading" class="state">Cargando compras...</p>
      <AppTable
        v-else
        :columns="columns"
        :rows="rows"
        empty-message="Aún no hay compras registradas."
      >
        <template #header><th>Acciones</th></template>
        <template #row="{ row }">
          <td>
            <AppButton variant="ghost" @click="showDetail(row)">Ver detalle</AppButton>
          </td>
        </template>
      </AppTable>

      <AppPagination
        v-if="!isLoading && filteredPurchases.length > 0"
        :current-page="currentPage"
        :total-pages="totalPages"
        @change="changePage"
      />
    </div>

    <AppModal v-model="isFormOpen" title="Registrar compra" size="wide">
      <CompraForm @saved="handleSaved" @cancel="isFormOpen = false" />
    </AppModal>

    <AppModal v-model="isDetailOpen" title="Detalle de compra" size="wide">
      <p v-if="isLoadingDetail" class="state">Cargando detalle...</p>
      <DetalleCompra v-else-if="selectedPurchase" :compra="selectedPurchase" />
      <p v-else class="state">No se pudo cargar el detalle.</p>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.page-header p { margin: 6px 0 0; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.toolbar { display: grid; gap: 7px; max-width: 420px; }
.toolbar label { font-size: .88rem; font-weight: 600; }
.toolbar input { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; outline: none; }
.toolbar input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.state { margin: 0; padding: 24px; color: var(--color-muted); text-align: center; }
.notice { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; border-radius: 9px; padding: 11px 14px; }
.notice button { border: 0; background: none; font-size: 1.2rem; }
.notice--success { color: #067647; background: #ecfdf3; }
.notice--error { color: #b42318; background: #fef3f2; }
@media (max-width: 700px) {
  .page-header { align-items: stretch; flex-direction: column; }
  .toolbar { max-width: none; }
}
</style>
