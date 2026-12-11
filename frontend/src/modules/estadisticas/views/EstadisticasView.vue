<script setup>
import { computed, onMounted, ref } from 'vue'
import { CreditCard, Package, Receipt, Wallet } from 'lucide-vue-next'
import AppButton from '../../../components/common/AppButton.vue'
import AppInput from '../../../components/common/AppInput.vue'
import StatCard from '../../../components/dashboard/StatCard.vue'
import EstadisticasChart from '../components/EstadisticasChart.vue'
import { obtenerEstadisticas } from '../services/estadisticaService'
import { formatCurrency } from '../../../utils/formatCurrency'

const PALETA = {
  primary: '#2457d6',
  primarySoft: '#5681ed',
  green: '#16835d',
  orange: '#d58422',
  purple: '#8052c4',
  muted: '#748099',
  grid: '#e6eaf1',
  series: ['#2457d6', '#d58422', '#16835d', '#8052c4', '#5681ed'],
}

const desde = ref('')
const hasta = ref('')
const loading = ref(false)
const error = ref('')
const generado = ref(false)
const datos = ref(null)

function money(value) {
  return formatCurrency(value, 'PEN', 'es-PE')
}

function numero(value) {
  return new Intl.NumberFormat('es-PE').format(Number(value) || 0)
}

function capitalizar(value) {
  const texto = String(value ?? '').trim()
  return texto === '' ? '' : texto.charAt(0).toUpperCase() + texto.slice(1)
}

function opcionesVerticales(conLeyenda) {
  return {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: conLeyenda, position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
    scales: {
      x: { grid: { color: PALETA.grid }, ticks: { color: PALETA.muted } },
      y: { grid: { color: PALETA.grid }, ticks: { color: PALETA.muted }, beginAtZero: true },
    },
  }
}

function opcionesHorizontales() {
  return {
    responsive: true,
    maintainAspectRatio: false,
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: PALETA.grid }, ticks: { color: PALETA.muted }, beginAtZero: true },
      y: { grid: { display: false }, ticks: { color: PALETA.muted } },
    },
  }
}

function opcionesDona() {
  return {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
  }
}

const kpis = computed(() => datos.value?.kpis ?? {})

const chartVentasCompras = computed(() => {
  const filas = datos.value?.ventas_compras_mensual ?? []
  return {
    empty: filas.length === 0,
    type: 'bar',
    labels: filas.map((fila) => fila.periodo),
    datasets: [
      { label: 'Ventas', data: filas.map((fila) => fila.ventas), backgroundColor: PALETA.primary, borderRadius: 4 },
      { label: 'Compras', data: filas.map((fila) => fila.compras), backgroundColor: PALETA.orange, borderRadius: 4 },
    ],
    options: opcionesVerticales(true),
  }
})

const chartIngresosEgresos = computed(() => {
  const filas = datos.value?.ingresos_egresos_mensual ?? []
  return {
    empty: filas.length === 0,
    type: 'bar',
    labels: filas.map((fila) => fila.periodo),
    datasets: [
      { label: 'Ingresos', data: filas.map((fila) => fila.ingresos), backgroundColor: PALETA.green, borderRadius: 4 },
      { label: 'Egresos', data: filas.map((fila) => fila.egresos), backgroundColor: PALETA.orange, borderRadius: 4 },
    ],
    options: opcionesVerticales(true),
  }
})

const chartCategorias = computed(() => {
  const filas = datos.value?.movimientos_categoria ?? []
  return {
    empty: filas.length === 0,
    type: 'bar',
    labels: filas.map((fila) => fila.categoria),
    datasets: [
      { label: 'Ingresos', data: filas.map((fila) => fila.ingresos), backgroundColor: PALETA.green, borderRadius: 4 },
      { label: 'Egresos', data: filas.map((fila) => fila.egresos), backgroundColor: PALETA.orange, borderRadius: 4 },
    ],
    options: opcionesVerticales(true),
  }
})

const chartTopClientes = computed(() => {
  const filas = datos.value?.top_clientes ?? []
  return {
    empty: filas.length === 0,
    type: 'bar',
    labels: filas.map((fila) => fila.cliente),
    datasets: [{ label: 'Ventas', data: filas.map((fila) => fila.total), backgroundColor: PALETA.primary, borderRadius: 4 }],
    options: opcionesHorizontales(),
  }
})

const chartCuentasCobrar = computed(() => {
  const filas = datos.value?.cuentas_cobrar_estado ?? []
  return {
    empty: filas.length === 0,
    type: 'doughnut',
    labels: filas.map((fila) => capitalizar(fila.estado)),
    datasets: [{
      label: 'Saldo pendiente',
      data: filas.map((fila) => fila.saldo),
      backgroundColor: PALETA.series,
    }],
    options: opcionesDona(),
  }
})

const chartCuentasPagar = computed(() => {
  const filas = datos.value?.cuentas_pagar_estado ?? []
  return {
    empty: filas.length === 0,
    type: 'doughnut',
    labels: filas.map((fila) => capitalizar(fila.estado)),
    datasets: [{
      label: 'Saldo pendiente',
      data: filas.map((fila) => fila.saldo),
      backgroundColor: PALETA.series,
    }],
    options: opcionesDona(),
  }
})

const chartTopProveedores = computed(() => {
  const filas = datos.value?.top_proveedores ?? []
  return {
    empty: filas.length === 0,
    type: 'bar',
    labels: filas.map((fila) => fila.proveedor),
    datasets: [{ label: 'Compras', data: filas.map((fila) => fila.total), backgroundColor: PALETA.purple, borderRadius: 4 }],
    options: opcionesHorizontales(),
  }
})

const charts = computed(() => [
  { titulo: 'Ventas vs Compras por mes', subtitulo: 'Totales mensuales', config: chartVentasCompras.value },
  { titulo: 'Ingresos vs Egresos por mes', subtitulo: 'Flujo de movimientos por mes', config: chartIngresosEgresos.value },
  { titulo: 'Movimientos por categoría', subtitulo: 'Ingresos y egresos', config: chartCategorias.value },
  { titulo: 'Top 5 clientes por ventas', subtitulo: 'Mayor facturación', config: chartTopClientes.value },
  { titulo: 'Cuentas por cobrar por estado', subtitulo: 'Saldo pendiente', config: chartCuentasCobrar.value },
  { titulo: 'Cuentas por pagar por estado', subtitulo: 'Saldo pendiente', config: chartCuentasPagar.value },
  { titulo: 'Top 5 proveedores por compras', subtitulo: 'Mayor facturación', config: chartTopProveedores.value },
])

const sinDatos = computed(() => {
  if (!datos.value) {
    return true
  }
  const tieneMensual = (serie, claves) => (serie ?? [])
    .some((fila) => claves.some((clave) => Number(fila[clave]) !== 0))

  return !tieneMensual(datos.value.ventas_compras_mensual, ['ventas', 'compras'])
    && !tieneMensual(datos.value.ingresos_egresos_mensual, ['ingresos', 'egresos'])
    && (datos.value.movimientos_categoria ?? []).length === 0
    && (datos.value.top_clientes ?? []).length === 0
    && (datos.value.top_proveedores ?? []).length === 0
    && (datos.value.cuentas_cobrar_estado ?? []).length === 0
    && (datos.value.cuentas_pagar_estado ?? []).length === 0
})

const periodoTexto = computed(() => {
  const periodo = datos.value?.periodo ?? {}
  if (!periodo.desde && !periodo.hasta) {
    return ''
  }
  if (periodo.desde && periodo.hasta) {
    return `${periodo.desde} a ${periodo.hasta}`
  }
  return periodo.desde ?? periodo.hasta ?? ''
})

async function cargar() {
  loading.value = true
  error.value = ''
  generado.value = true

  try {
    datos.value = await obtenerEstadisticas({ desde: desde.value, hasta: hasta.value })
  } catch (requestError) {
    datos.value = null
    error.value = requestError.message || 'No se pudieron obtener las estadísticas.'
  } finally {
    loading.value = false
  }
}

function limpiar() {
  desde.value = ''
  hasta.value = ''
  datos.value = null
  error.value = ''
  generado.value = false
}

onMounted(cargar)
</script>
<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Estadísticas</h1>
        <p class="muted">Indicadores y gráficos para analizar el rendimiento del negocio.</p>
      </div>
      <span v-if="periodoTexto" class="periodo-label">Período: {{ periodoTexto }}</span>
    </div>

    <div class="surface-card module-panel">
      <form class="filters" @submit.prevent="cargar">
        <div class="filter-item"><AppInput v-model="desde" label="Desde" type="date" /></div>
        <div class="filter-item"><AppInput v-model="hasta" label="Hasta" type="date" /></div>
        <div class="filter-actions">
          <AppButton type="submit" :disabled="loading">{{ loading ? 'Generando…' : 'Aplicar' }}</AppButton>
          <AppButton variant="secondary" type="button" :disabled="loading" @click="limpiar">Limpiar</AppButton>
        </div>
      </form>

      <p v-if="loading" class="muted" role="status">Generando estadísticas…</p>
      <p v-if="error" class="error-message" role="alert">{{ error }}</p>
      <p v-if="!loading && !error && !generado" class="muted">Pulsa «Aplicar» para cargar las estadísticas del período.</p>
      <p v-else-if="!loading && !error && generado && sinDatos" class="muted">No hay datos para el período seleccionado.</p>

      <template v-if="!loading && !error && generado && !sinDatos">
        <div class="stats-grid">
          <StatCard title="Ticket promedio de venta" :value="money(kpis.ticket_promedio)" tone="blue">
            <template #icon><Receipt :size="19" /></template>
          </StatCard>
          <StatCard title="Unidades vendidas" :value="numero(kpis.unidades_vendidas)" tone="green">
            <template #icon><Package :size="19" /></template>
          </StatCard>
          <StatCard title="Saldo por cobrar" :value="money(kpis.por_cobrar)" tone="orange">
            <template #icon><Wallet :size="19" /></template>
          </StatCard>
          <StatCard title="Saldo por pagar" :value="money(kpis.por_pagar)" tone="purple">
            <template #icon><CreditCard :size="19" /></template>
          </StatCard>
        </div>

        <div class="charts-grid">
          <article v-for="chart in charts" :key="chart.titulo" class="surface-card chart-card">
            <div class="chart-card__heading">
              <h2>{{ chart.titulo }}</h2>
              <p>{{ chart.subtitulo }}</p>
            </div>
            <p v-if="chart.config.empty" class="muted chart-card__empty">Sin datos en el período.</p>
            <EstadisticasChart
              v-else
              :type="chart.config.type"
              :labels="chart.config.labels"
              :datasets="chart.config.datasets"
              :options="chart.config.options"
            />
          </article>
        </div>
      </template>
    </div>
  </section>
</template>
<style scoped>
.page-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 15px; margin-bottom: 20px; }
.periodo-label { color: var(--color-muted); font-size: .82rem; }
.module-panel { display: grid; gap: 18px; padding: 22px; }
.filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
.filter-item { flex: 1 1 180px; min-width: 0; }
.filter-actions { display: flex; gap: 10px; }
.stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 15px; }
.charts-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.chart-card { padding: 20px; }
.chart-card__heading { margin-bottom: 16px; }
.chart-card__heading h2 { margin: 0; font-size: 1rem; }
.chart-card__heading p { margin: 5px 0 0; color: var(--color-muted); font-size: .8rem; }
.chart-card__empty { margin: 0; }
.error-message { margin: 0; color: #b42318; }
.muted { color: var(--color-muted); }
@media (max-width: 1000px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .charts-grid { grid-template-columns: 1fr; } }
@media (max-width: 640px) { .page-header { align-items: flex-start; flex-direction: column; } .stats-grid { grid-template-columns: 1fr; } }
</style>
