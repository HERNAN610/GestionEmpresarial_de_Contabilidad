<script setup>
import { computed, onMounted, ref } from 'vue'
import { ArrowDownLeft, ArrowUpRight, Banknote, ShoppingCart } from 'lucide-vue-next'
import StatCard from '../components/dashboard/StatCard.vue'
import SalesChart from '../components/dashboard/SalesChart.vue'
import RecentMovements from '../components/dashboard/RecentMovements.vue'
import { obtenerDashboard } from '../services/dashboardService'
import { formatCurrency } from '../utils/formatCurrency'

const cargando = ref(true)
const error = ref('')
const datos = ref(null)

const ventasAnual = computed(() => (datos.value?.ventas_anual ?? []).map((fila) => fila.total))
const movimientosRecientes = computed(() => datos.value?.movimientos_recientes ?? [])

function money(value) {
  return formatCurrency(value, 'PEN', 'es-PE')
}

function numero(value) {
  return new Intl.NumberFormat('es-PE').format(Number(value) || 0)
}

async function cargar() {
  cargando.value = true
  error.value = ''

  try {
    datos.value = await obtenerDashboard()
  } catch (requestError) {
    datos.value = null
    error.value = requestError.message || 'No se pudo cargar la información del dashboard.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <section class="dashboard">
    <header class="welcome"><div><h1 class="page-heading">Resumen general</h1><p class="muted">Aquí tienes el estado de tu negocio.</p></div><span class="date-label">{{ new Intl.DateTimeFormat('es-ES', { dateStyle: 'long' }).format(new Date()) }}</span></header>
    <p v-if="cargando" class="muted" role="status">Cargando información…</p>
    <p v-if="error" class="error-message" role="alert">{{ error }}</p>
    <template v-if="!cargando && !error">
      <div class="dashboard-stats">
        <StatCard title="Ingresos del mes" :value="money(datos?.ingresos_mes)" change="Movimientos de ingreso del mes" tone="green"><template #icon><ArrowDownLeft :size="19" /></template></StatCard>
        <StatCard title="Egresos del mes" :value="money(datos?.egresos_mes)" change="Movimientos de egreso del mes" tone="orange"><template #icon><ArrowUpRight :size="19" /></template></StatCard>
        <StatCard title="Ventas registradas" :value="numero(datos?.ventas_mes)" change="Comprobantes del mes actual" tone="blue"><template #icon><ShoppingCart :size="19" /></template></StatCard>
        <StatCard title="Saldo disponible" :value="money(datos?.saldo)" change="Ingresos menos egresos del mes" tone="purple"><template #icon><Banknote :size="19" /></template></StatCard>
      </div>
      <div class="dashboard-lower"><SalesChart :valores="ventasAnual" /><RecentMovements :movimientos="movimientosRecientes" /></div>
    </template>
  </section>
</template>

<style scoped>
.dashboard{display:grid;gap:22px}
.welcome{display:flex;align-items:flex-end;justify-content:space-between;gap:15px}
.welcome p{margin:0}.date-label{color:var(--color-muted);font-size:.82rem}
.dashboard-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}
.dashboard-lower{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(290px,1fr);gap:16px}
.error-message{margin:0;color:#b42318}
@media(max-width:1000px){.dashboard-lower{grid-template-columns:1fr}}
</style>
