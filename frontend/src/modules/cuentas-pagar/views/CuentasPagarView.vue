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
import PagoPagarForm from '../components/PagoPagarForm.vue'
import {
  listarCuentasPorPagar,
  obtenerCuentaPorPagar,
} from '../services/cuentaPagarService'

const authStore = useAuthStore()
const accounts = ref([])
const selectedAccount = ref(null)
const search = ref('')
const statusFilter = ref('')
const dueFrom = ref('')
const dueTo = ref('')
const currentPage = ref(1)
const pageSize = 8
const isLoading = ref(false)
const isLoadingDetail = ref(false)
const isPaymentOpen = ref(false)
const isDetailOpen = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const columns = [
  { key: 'cuenta_pagar_id', label: 'ID' },
  { key: 'proveedor', label: 'Proveedor' },
  { key: 'numero_comprobante', label: 'Comprobante' },
  { key: 'fecha_emision', label: 'Emisión' },
  { key: 'fecha_vencimiento', label: 'Vencimiento' },
  { key: 'importe_original', label: 'Importe' },
  { key: 'total_pagado', label: 'Pagado' },
  { key: 'saldo_pendiente', label: 'Saldo' },
]

const filteredAccounts = computed(() => {
  const term = search.value.trim().toLowerCase()

  return accounts.value.filter((account) => {
    const matchesSearch = !term || [
      account.proveedor,
      account.numero_comprobante,
      account.estado_calculado,
    ].some((value) => String(value ?? '').toLowerCase().includes(term))

    const matchesStatus = !statusFilter.value
      || account.estado_calculado === statusFilter.value

    const matchesFrom = !dueFrom.value
      || (
        account.fecha_vencimiento
        && account.fecha_vencimiento >= dueFrom.value
      )

    const matchesTo = !dueTo.value
      || (
        account.fecha_vencimiento
        && account.fecha_vencimiento <= dueTo.value
      )

    return matchesSearch && matchesStatus && matchesFrom && matchesTo
  })
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredAccounts.value.length / pageSize)),
)

const rows = computed(() =>
  filteredAccounts.value
    .slice((currentPage.value - 1) * pageSize, currentPage.value * pageSize)
    .map((account) => ({
      ...account,
      id: account.cuenta_pagar_id,
      saldo_pendiente_num: Number(account.saldo_pendiente || 0),
      fecha_emision: formatDateValue(account.fecha_emision),
      fecha_vencimiento: formatDateValue(account.fecha_vencimiento),
      importe_original: formatCurrency(
        account.importe_original,
        'PEN',
        'es-PE',
      ),
      total_pagado: formatCurrency(account.total_pagado, 'PEN', 'es-PE'),
      saldo_pendiente: formatCurrency(
        account.saldo_pendiente,
        'PEN',
        'es-PE',
      ),
    })),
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

function statusVariant(status) {
  if (status === 'pagada') return 'success'
  if (status === 'vencida') return 'danger'
  if (status === 'parcial') return 'warning'
  return 'neutral'
}

function statusLabel(status) {
  if (status === 'pagada') return 'Pagada'
  if (status === 'vencida') return 'Vencida'
  if (status === 'parcial') return 'Parcial'
  return 'Pendiente'
}

function changePage(page) {
  currentPage.value = Math.min(Math.max(page, 1), totalPages.value)
}

function resetPage() {
  changePage(1)
}

async function loadAccounts() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    accounts.value = await listarCuentasPorPagar()
    currentPage.value = 1
  } catch (error) {
    errorMessage.value =
      error?.message || 'No se pudieron cargar las cuentas por pagar.'
  } finally {
    isLoading.value = false
  }
}

async function showDetail(account) {
  isDetailOpen.value = true
  isLoadingDetail.value = true
  errorMessage.value = ''

  try {
    selectedAccount.value = await obtenerCuentaPorPagar(
      account.cuenta_pagar_id,
    )
  } catch (error) {
    selectedAccount.value = null
    errorMessage.value =
      error?.message || 'No se pudo consultar la cuenta por pagar.'
  } finally {
    isLoadingDetail.value = false
  }
}

function openPayment(account) {
  selectedAccount.value = accounts.value.find(
    (item) => item.cuenta_pagar_id === account.cuenta_pagar_id,
  ) ?? account
  isPaymentOpen.value = true
}

async function handlePaymentSaved(account) {
  isPaymentOpen.value = false
  selectedAccount.value = account
  successMessage.value = 'Pago registrado correctamente.'
  await loadAccounts()
}

onMounted(loadAccounts)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Cuentas por pagar</h1>
        <p class="muted">Seguimiento de saldos pendientes con proveedores.</p>
      </div>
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
      <div class="filters">
        <div class="field search-field">
          <label class="field__label" for="cuentas-busqueda">Buscar</label>
          <input
            id="cuentas-busqueda"
            v-model="search"
            type="search"
            placeholder="Proveedor, comprobante o estado"
            @input="resetPage"
          />
        </div>

        <div class="field">
          <label class="field__label" for="cuentas-estado">Estado</label>
          <select id="cuentas-estado" v-model="statusFilter" @change="resetPage">
            <option value="">Todos</option>
            <option value="pendiente">Pendiente</option>
            <option value="parcial">Parcial</option>
            <option value="pagada">Pagada</option>
            <option value="vencida">Vencida</option>
          </select>
        </div>

        <div class="field">
          <label class="field__label" for="cuentas-vencimiento-desde">Vence desde</label>
          <input
            id="cuentas-vencimiento-desde"
            v-model="dueFrom"
            type="date"
            @change="resetPage"
          />
        </div>

        <div class="field">
          <label class="field__label" for="cuentas-vencimiento-hasta">Vence hasta</label>
          <input
            id="cuentas-vencimiento-hasta"
            v-model="dueTo"
            type="date"
            @change="resetPage"
          />
        </div>
      </div>

      <p v-if="isLoading" class="state">Cargando cuentas por pagar...</p>
      <AppTable
        v-else
        :columns="columns"
        :rows="rows"
        empty-message="No hay cuentas por pagar que coincidan con los filtros."
      >
        <template #header><th>Estado</th><th>Acciones</th></template>
        <template #row="{ row }">
          <td>
            <AppBadge :variant="statusVariant(row.estado_calculado)">
              {{ statusLabel(row.estado_calculado) }}
            </AppBadge>
          </td>
          <td class="actions">
            <AppButton variant="ghost" @click="showDetail(row)">Detalle</AppButton>
            <AppButton
              v-if="
                authStore.canWriteModule('cuentas_pagar')
                  && row.estado_calculado !== 'pagada'
                  && row.saldo_pendiente_num > 0
              "
              variant="secondary"
              @click="openPayment(row)"
            >
              Registrar pago
            </AppButton>
          </td>
        </template>
      </AppTable>

      <AppPagination
        v-if="!isLoading && filteredAccounts.length > 0"
        :current-page="currentPage"
        :total-pages="totalPages"
        @change="changePage"
      />
    </div>

    <AppModal
      v-model="isPaymentOpen"
      title="Registrar pago"
      size="wide"
    >
      <PagoPagarForm
        v-if="selectedAccount"
        :cuenta="selectedAccount"
        @saved="handlePaymentSaved"
        @cancel="isPaymentOpen = false"
      />
    </AppModal>

    <AppModal
      v-model="isDetailOpen"
      title="Detalle de cuenta por pagar"
      size="wide"
    >
      <p v-if="isLoadingDetail" class="state">Cargando detalle...</p>
      <div v-else-if="selectedAccount" class="account-detail">
        <dl class="summary">
          <div><dt>Proveedor</dt><dd>{{ selectedAccount.proveedor }}</dd></div>
          <div>
            <dt>Documento</dt>
            <dd>{{ selectedAccount.ruc || '—' }}</dd>
          </div>
          <div><dt>Comprobante</dt><dd>{{ selectedAccount.numero_comprobante || '—' }}</dd></div>
          <div><dt>Emisión</dt><dd>{{ formatDateValue(selectedAccount.fecha_emision) }}</dd></div>
          <div><dt>Vencimiento</dt><dd>{{ formatDateValue(selectedAccount.fecha_vencimiento) }}</dd></div>
          <div>
            <dt>Estado</dt>
            <dd>
              <AppBadge :variant="statusVariant(selectedAccount.estado_calculado)">
                {{ statusLabel(selectedAccount.estado_calculado) }}
              </AppBadge>
            </dd>
          </div>
        </dl>

        <div class="totals">
          <span>Importe original <strong>{{ formatCurrency(selectedAccount.importe_original, 'PEN', 'es-PE') }}</strong></span>
          <span>Total pagado <strong>{{ formatCurrency(selectedAccount.total_pagado, 'PEN', 'es-PE') }}</strong></span>
          <span class="totals__total">Saldo pendiente <strong>{{ formatCurrency(selectedAccount.saldo_pendiente, 'PEN', 'es-PE') }}</strong></span>
        </div>

        <section class="history">
          <h3>Historial de pagos</h3>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Importe</th>
                  <th>Método</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="payment in selectedAccount.pagos" :key="payment.pago_pagar_id">
                  <td>{{ formatDateValue(payment.fecha_pago) }}</td>
                  <td>{{ formatCurrency(payment.monto, 'PEN', 'es-PE') }}</td>
                  <td>{{ payment.metodo_pago || '—' }}</td>
                </tr>
                <tr v-if="selectedAccount.pagos.length === 0">
                  <td colspan="3" class="empty">No hay pagos registrados.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
      <p v-else class="state">No se pudo cargar el detalle.</p>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px; }
.page-header p { margin: 6px 0 0; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.filters { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(3, minmax(150px, 1fr)); gap: 12px; }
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
.account-detail { display: grid; gap: 18px; }
.summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0; }
.summary div { display: grid; gap: 4px; padding: 11px; border-radius: 9px; background: #f7f9fc; }
dt { color: var(--color-muted); font-size: .78rem; }
dd { margin: 0; font-weight: 600; }
.totals { display: grid; justify-items: end; gap: 7px; padding: 14px; border-radius: 10px; background: #f7f9fc; }
.totals span { display: flex; min-width: 250px; justify-content: space-between; gap: 20px; }
.totals__total { font-size: 1.05rem; }
.history { display: grid; gap: 12px; }
.history h3 { margin: 0; font-size: 1rem; }
.table-wrap { overflow-x: auto; border: 1px solid var(--color-border); border-radius: 10px; }
table { width: 100%; border-collapse: collapse; }
th,
td { padding: 11px 12px; border-bottom: 1px solid var(--color-border); text-align: left; white-space: nowrap; }
th { color: var(--color-muted); background: #fafbfe; font-size: .78rem; text-transform: uppercase; }
.empty { color: var(--color-muted); text-align: center; }
@media (max-width: 900px) {
  .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
  .filters,
  .summary { grid-template-columns: 1fr; }
  .actions { align-items: stretch; flex-direction: column; }
  .totals span { min-width: 0; width: 100%; }
}
</style>
