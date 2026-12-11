<script setup>
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '../../../stores/authStore'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppTable from '../../../components/common/AppTable.vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'
import VentaForm from '../components/VentaForm.vue'
import DetalleVenta from '../components/DetalleVenta.vue'
import { listarVentas, obtenerVenta } from '../services/ventaService'

const authStore = useAuthStore()
const ventas = ref([])
const selectedSale = ref(null)
const isLoading = ref(false)
const isLoadingDetail = ref(false)
const isFormOpen = ref(false)
const isDetailOpen = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const columns = [
  { key: 'venta_id', label: 'ID' },
  { key: 'numero_comprobante', label: 'Comprobante' },
  { key: 'cliente', label: 'Cliente' },
  { key: 'fecha_venta', label: 'Fecha' },
  { key: 'total', label: 'Total' },
  { key: 'estado', label: 'Estado' },
  { key: 'tipo_pago', label: 'Pago' },
]

const rows = computed(() =>
  ventas.value.map((sale) => ({
    ...sale,
    id: sale.venta_id,
    fecha_venta: formatSaleDate(sale.fecha_venta),
    total: formatCurrency(sale.total, 'PEN', 'es-PE'),
    tipo_pago: sale.cuenta_cobrar_id ? 'Crédito' : 'Contado',
  })),
)

function formatSaleDate(value) {
  const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
    ? new Date(`${value}T00:00:00`)
    : value

  return formatDate(date, 'es-PE', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  })
}

async function loadSales() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    ventas.value = await listarVentas()
  } catch (error) {
    errorMessage.value = error?.message || 'No se pudieron cargar las ventas.'
  } finally {
    isLoading.value = false
  }
}

async function showDetail(sale) {
  isDetailOpen.value = true
  isLoadingDetail.value = true
  errorMessage.value = ''

  try {
    selectedSale.value = await obtenerVenta(sale.venta_id)
  } catch (error) {
    selectedSale.value = null
    errorMessage.value = error?.message || 'No se pudo consultar la venta.'
  } finally {
    isLoadingDetail.value = false
  }
}

async function handleSaved(sale) {
  isFormOpen.value = false
  successMessage.value = `Venta registrada correctamente. Comprobante: ${sale.numero_comprobante}.`
  await loadSales()
}

onMounted(loadSales)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Ventas</h1>
        <p class="muted">Consulta y registra ventas de la empresa.</p>
      </div>
      <AppButton
        v-if="authStore.canWriteModule('ventas')"
        @click="isFormOpen = true"
      >
        Nueva venta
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
      <p v-if="isLoading" class="state">Cargando ventas...</p>
      <AppTable
        v-else
        :columns="columns"
        :rows="rows"
        empty-message="Aún no hay ventas registradas."
      >
        <template #header><th>Acciones</th></template>
        <template #row="{ row }">
          <td>
            <AppButton variant="ghost" @click="showDetail(row)">Ver detalle</AppButton>
          </td>
        </template>
      </AppTable>
    </div>

    <AppModal v-model="isFormOpen" title="Registrar venta" size="wide">
      <VentaForm @saved="handleSaved" @cancel="isFormOpen = false" />
    </AppModal>

    <AppModal v-model="isDetailOpen" title="Detalle de venta">
      <p v-if="isLoadingDetail" class="state">Cargando detalle...</p>
      <DetalleVenta v-else-if="selectedSale" :venta="selectedSale" />
      <p v-else class="state">No se pudo cargar el detalle.</p>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.page-header p { margin: 6px 0 0; }
.module-panel { padding: 22px; }
.state { margin: 0; padding: 24px; color: var(--color-muted); text-align: center; }
.notice { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; border-radius: 9px; padding: 11px 14px; }
.notice button { border: 0; background: none; font-size: 1.2rem; }
.notice--success { color: #067647; background: #ecfdf3; }
.notice--error { color: #b42318; background: #fef3f2; }
</style>
