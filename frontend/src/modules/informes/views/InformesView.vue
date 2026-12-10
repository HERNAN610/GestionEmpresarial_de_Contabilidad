<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import FiltroInforme from '../components/FiltroInforme.vue'
import InformeTable from '../components/InformeTable.vue'
import InformeDetalle from '../components/InformeDetalle.vue'
import { generarInforme, obtenerCatalogos, obtenerDetalle } from '../services/informeService'
import { exportToExcel, exportToPdf } from '../../../services/exportService'
import { formatCurrency } from '../../../utils/formatCurrency'

const INFORMES = [
  { value: 'ventas', label: 'Ventas por período' },
  { value: 'compras', label: 'Compras por período' },
  { value: 'movimientos', label: 'Movimientos (ingresos y egresos)' },
  { value: 'cuentas-cobrar', label: 'Cuentas por cobrar' },
  { value: 'cuentas-pagar', label: 'Cuentas por pagar' },
  { value: 'ventas-producto', label: 'Ventas por producto' },
  { value: 'compras-producto', label: 'Compras por producto' },
]

const COLUMNAS = {
  ventas: [
    { key: 'numero_comprobante', label: 'Comprobante' },
    { key: 'fecha_venta', label: 'Fecha' },
    { key: 'cliente', label: 'Cliente' },
    { key: 'subtotal', label: 'Subtotal', money: true },
    { key: 'impuesto', label: 'IGV', money: true },
    { key: 'total', label: 'Total', money: true },
    { key: 'estado', label: 'Estado', capitalize: true },
  ],
  compras: [
    { key: 'numero_comprobante', label: 'Comprobante' },
    { key: 'fecha_compra', label: 'Fecha' },
    { key: 'proveedor', label: 'Proveedor' },
    { key: 'subtotal', label: 'Subtotal', money: true },
    { key: 'impuesto', label: 'IGV', money: true },
    { key: 'total', label: 'Total', money: true },
    { key: 'estado', label: 'Estado', capitalize: true },
  ],
  movimientos: [
    { key: 'fecha', label: 'Fecha' },
    { key: 'tipo', label: 'Tipo', capitalize: true },
    { key: 'categoria', label: 'Categoría' },
    { key: 'descripcion', label: 'Descripción' },
    { key: 'monto', label: 'Monto', money: true },
    { key: 'metodo_pago', label: 'Método de pago' },
  ],
  'cuentas-cobrar': [
    { key: 'cliente', label: 'Cliente' },
    { key: 'numero_comprobante', label: 'Comprobante' },
    { key: 'fecha_emision', label: 'Emisión' },
    { key: 'fecha_vencimiento', label: 'Vencimiento' },
    { key: 'total', label: 'Total', money: true },
    { key: 'pagado', label: 'Pagado', money: true },
    { key: 'saldo', label: 'Saldo', money: true },
    { key: 'estado', label: 'Estado', capitalize: true },
  ],
  'cuentas-pagar': [
    { key: 'proveedor', label: 'Proveedor' },
    { key: 'numero_comprobante', label: 'Comprobante' },
    { key: 'fecha_emision', label: 'Emisión' },
    { key: 'fecha_vencimiento', label: 'Vencimiento' },
    { key: 'total', label: 'Total', money: true },
    { key: 'pagado', label: 'Pagado', money: true },
    { key: 'saldo', label: 'Saldo', money: true },
    { key: 'estado', label: 'Estado', capitalize: true },
  ],
  'ventas-producto': [
    { key: 'producto', label: 'Producto' },
    { key: 'cantidad', label: 'Cantidad' },
    { key: 'importe', label: 'Importe', money: true },
  ],
  'compras-producto': [
    { key: 'producto', label: 'Producto' },
    { key: 'cantidad', label: 'Cantidad' },
    { key: 'importe', label: 'Importe', money: true },
  ],
}

const tipo = ref('ventas')
const filtrosAplicados = ref({})
const catalogos = ref({ categorias: [], productos: [] })
const datos = ref([])
const totales = ref({})
const loading = ref(false)
const error = ref('')
const generado = ref(false)

const pageSize = ref(10)
const currentPage = ref(1)

const detailOpen = ref(false)
const detailLoading = ref(false)
const detailError = ref('')
const detailTitulo = ref('Detalle')
const detailCampos = ref([])
const detailLineas = ref([])

function money(value) {
  return formatCurrency(value, 'PEN', 'es-PE')
}

function capitalize(value) {
  const text = String(value ?? '').trim()
  return text === '' ? '—' : text.charAt(0).toUpperCase() + text.slice(1)
}

const columnas = computed(() => COLUMNAS[tipo.value] ?? [])
const mostrarDetalle = computed(() => tipo.value === 'ventas' || tipo.value === 'compras')

const filas = computed(() => (datos.value ?? []).map((row) => {
  const out = { __id: row.venta_id ?? row.compra_id ?? null }
  columnas.value.forEach((col) => {
    const raw = row[col.key]
    if (col.money) out[col.key] = money(raw)
    else if (col.capitalize) out[col.key] = capitalize(raw)
    else out[col.key] = (raw === null || raw === undefined || raw === '') ? '—' : raw
  })
  return out
}))

const totalRegistros = computed(() => filas.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(totalRegistros.value / pageSize.value)))
const filasPagina = computed(() => {
  const inicio = (currentPage.value - 1) * pageSize.value
  return filas.value.slice(inicio, inicio + pageSize.value)
})

const totalesResumen = computed(() => {
  const t = totales.value ?? {}
  const n = (value) => String(Number(value) || 0)

  if (tipo.value === 'ventas' || tipo.value === 'compras') {
    return [
      { label: tipo.value === 'ventas' ? 'N° de ventas' : 'N° de compras', value: n(t.registros) },
      { label: 'Subtotal', value: money(t.subtotal) },
      { label: 'IGV', value: money(t.impuesto) },
      { label: 'Total', value: money(t.total) },
    ]
  }
  if (tipo.value === 'movimientos') {
    return [
      { label: 'N° de movimientos', value: n(t.registros) },
      { label: 'Ingresos', value: money(t.ingresos) },
      { label: 'Egresos', value: money(t.egresos) },
      { label: 'Saldo', value: money(t.saldo) },
    ]
  }
  if (tipo.value === 'cuentas-cobrar' || tipo.value === 'cuentas-pagar') {
    return [
      { label: 'N° de cuentas', value: n(t.registros) },
      { label: 'Total', value: money(t.total) },
      { label: 'Pagado', value: money(t.pagado) },
      { label: 'Saldo pendiente', value: money(t.saldo) },
    ]
  }

  return [
    { label: 'Productos', value: n(t.productos) },
    { label: 'Cantidad', value: n(t.cantidad) },
    { label: 'Importe', value: money(t.importe) },
  ]
})

watch(totalPages, (value) => {
  if (currentPage.value > value) {
    currentPage.value = value
  }
})

watch(tipo, () => {
  limpiar()
})

async function cargarCatalogos() {
  try {
    catalogos.value = await obtenerCatalogos()
  } catch {
    catalogos.value = { categorias: [], productos: [] }
  }
}

async function generar(filtros) {
  loading.value = true
  error.value = ''
  generado.value = true
  filtrosAplicados.value = filtros

  try {
    const data = await generarInforme(tipo.value, filtros)
    datos.value = data.filas ?? []
    totales.value = data.totales ?? {}
    currentPage.value = 1
  } catch (requestError) {
    datos.value = []
    totales.value = {}
    error.value = requestError.message || 'No se pudo generar el informe.'
  } finally {
    loading.value = false
  }
}

function limpiar() {
  datos.value = []
  totales.value = {}
  error.value = ''
  filtrosAplicados.value = {}
  generado.value = false
  currentPage.value = 1
}

function cambiarPagina(pagina) {
  currentPage.value = pagina
}

async function verDetalle(row) {
  if (row.__id === null || row.__id === undefined) {
    return
  }

  const esVenta = tipo.value === 'ventas'
  detailTitulo.value = esVenta ? 'Detalle de venta' : 'Detalle de compra'
  detailCampos.value = []
  detailLineas.value = []
  detailError.value = ''
  detailLoading.value = true
  detailOpen.value = true

  try {
    const data = await obtenerDetalle(esVenta ? 'ventas' : 'compras', row.__id)
    const cabecera = esVenta ? data.venta : data.compra
    detailCampos.value = esVenta
      ? [
          { label: 'Comprobante', value: cabecera.numero_comprobante ?? '—' },
          { label: 'Fecha', value: cabecera.fecha_venta ?? '—' },
          { label: 'Cliente', value: cabecera.cliente ?? '—', wide: true },
          { label: 'Subtotal', value: money(cabecera.subtotal) },
          { label: 'IGV', value: money(cabecera.impuesto) },
          { label: 'Total', value: money(cabecera.total) },
          { label: 'Estado', value: capitalize(cabecera.estado) },
        ]
      : [
          { label: 'Comprobante', value: cabecera.numero_comprobante ?? '—' },
          { label: 'Fecha', value: cabecera.fecha_compra ?? '—' },
          { label: 'Proveedor', value: cabecera.proveedor ?? '—', wide: true },
          { label: 'Subtotal', value: money(cabecera.subtotal) },
          { label: 'IGV', value: money(cabecera.impuesto) },
          { label: 'Total', value: money(cabecera.total) },
          { label: 'Estado', value: capitalize(cabecera.estado) },
        ]
    detailLineas.value = (data.lineas ?? []).map((linea) => ({
      producto: linea.producto,
      cantidad: linea.cantidad,
      precio_unitario: money(linea.precio_unitario),
      subtotal: money(linea.subtotal),
    }))
  } catch (requestError) {
    detailError.value = requestError.message || 'No se pudo cargar el detalle.'
  } finally {
    detailLoading.value = false
  }
}

function cerrarDetalle() {
  detailOpen.value = false
  detailCampos.value = []
  detailLineas.value = []
  detailError.value = ''
}

function nombreInforme() {
  return INFORMES.find((item) => item.value === tipo.value)?.label ?? 'Informe'
}

function periodoTexto() {
  const { desde, hasta } = filtrosAplicados.value
  if (!desde && !hasta) return 'todos los períodos'
  if (desde && hasta) return `${desde} a ${hasta}`
  if (desde) return `desde ${desde}`
  return `hasta ${hasta}`
}

function labelDe(key) {
  return columnas.value.find((col) => col.key === key)?.label
}

function filasConTotales() {
  const rows = filas.value.map((fila) => {
    const obj = {}
    columnas.value.forEach((col) => {
      obj[col.label] = fila[col.key]
    })
    return obj
  })

  const t = totales.value ?? {}
  const first = columnas.value[0]?.label

  if (tipo.value === 'movimientos') {
    const montoLabel = labelDe('monto')
    rows.push({ [first]: 'Total ingresos', [montoLabel]: money(t.ingresos) })
    rows.push({ [first]: 'Total egresos', [montoLabel]: money(t.egresos) })
    rows.push({ [first]: 'Saldo', [montoLabel]: money(t.saldo) })
    return rows
  }

  const totalRow = { [first]: 'TOTALES' }
  if (tipo.value === 'ventas' || tipo.value === 'compras') {
    totalRow[labelDe('subtotal')] = money(t.subtotal)
    totalRow[labelDe('impuesto')] = money(t.impuesto)
    totalRow[labelDe('total')] = money(t.total)
  } else if (tipo.value === 'cuentas-cobrar' || tipo.value === 'cuentas-pagar') {
    totalRow[labelDe('total')] = money(t.total)
    totalRow[labelDe('pagado')] = money(t.pagado)
    totalRow[labelDe('saldo')] = money(t.saldo)
  } else {
    totalRow[labelDe('cantidad')] = String(Number(t.cantidad) || 0)
    totalRow[labelDe('importe')] = money(t.importe)
  }
  rows.push(totalRow)

  return rows
}

function exportarExcel() {
  if (filas.value.length === 0) {
    return
  }
  exportToExcel(filasConTotales(), `informe-${tipo.value}.xlsx`, nombreInforme())
}

function exportarPdf() {
  if (filas.value.length === 0) {
    return
  }
  const rows = filasConTotales().map((obj) => columnas.value.map((col) => obj[col.label] ?? ''))
  exportToPdf({
    title: `${nombreInforme()} (${periodoTexto()})`,
    columns: columnas.value.map((col) => col.label),
    rows,
    fileName: `informe-${tipo.value}.pdf`,
  })
}

onMounted(() => {
  cargarCatalogos()
})
</script>
<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Informes financieros</h1>
        <p class="muted">Selecciona un informe, define el período y genera los resultados.</p>
      </div>
    </div>
    <div class="surface-card module-panel">
      <div class="report-select">
        <label class="field">
          <span>Informe</span>
          <select v-model="tipo">
            <option v-for="informe in INFORMES" :key="informe.value" :value="informe.value">{{ informe.label }}</option>
          </select>
        </label>
      </div>
      <FiltroInforme
        :tipo="tipo"
        :catalogos="catalogos"
        :loading="loading"
        @generar="generar"
        @limpiar="limpiar"
      />
      <p v-if="loading" class="muted" role="status">Generando informe…</p>
      <p v-if="error" class="error-message" role="alert">{{ error }}</p>
      <template v-if="!loading && !error && generado">
        <div class="report-actions">
          <AppButton variant="secondary" @click="exportarExcel">Exportar a Excel</AppButton>
          <AppButton variant="secondary" @click="exportarPdf">Exportar a PDF</AppButton>
        </div>
        <InformeTable
          :columns="columnas"
          :rows="filasPagina"
          :mostrar-detalle="mostrarDetalle"
          empty-message="No hay datos para los filtros seleccionados."
          @ver="verDetalle"
        />
        <div v-if="totalRegistros > 0" class="report-totals">
          <div v-for="total in totalesResumen" :key="total.label" class="report-total">
            <span>{{ total.label }}</span>
            <strong>{{ total.value }}</strong>
          </div>
        </div>
        <div v-if="totalRegistros > 0" class="list-meta">
          <span class="muted">
            Mostrando {{ (currentPage - 1) * pageSize + 1 }}–{{ Math.min(currentPage * pageSize, totalRegistros) }}
            de {{ totalRegistros }} registros
          </span>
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
          v-if="totalRegistros > 0"
          :current-page="currentPage"
          :total-pages="totalPages"
          @change="cambiarPagina"
        />
      </template>
      <p v-else-if="!loading && !error" class="muted">Selecciona un informe, define el período y pulsa «Generar informe».</p>
    </div>
    <InformeDetalle
      :open="detailOpen"
      :titulo="detailTitulo"
      :campos="detailCampos"
      :lineas="detailLineas"
      :loading="detailLoading"
      :error="detailError"
      @close="cerrarDetalle"
    />
  </section>
</template>
<style scoped>
.page-header { margin-bottom: 20px; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.field { display: grid; gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
.field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.report-select { max-width: 420px; }
.report-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.report-totals { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; }
.report-total { display: grid; gap: 5px; border: 1px solid var(--color-border); border-radius: 10px; padding: 12px 14px; background: #fafbfe; }
.report-total span { color: var(--color-muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.report-total strong { font-size: 1.05rem; }
.list-meta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.field--compact { max-width: 160px; }
.error-message { margin: 0; color: #b42318; }
.muted { color: var(--color-muted); }
</style>
