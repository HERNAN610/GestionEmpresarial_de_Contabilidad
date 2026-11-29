<script setup>
import { ArrowDownLeft, ArrowUpRight, Banknote, ShoppingCart } from 'lucide-vue-next'
import StatCard from '../components/dashboard/StatCard.vue'
import SalesChart from '../components/dashboard/SalesChart.vue'
import RecentMovements from '../components/dashboard/RecentMovements.vue'
</script>

<template>
  <section class="dashboard">
    <header class="welcome"><div><h1 class="page-heading">Resumen general</h1><p class="muted">Aquí tienes el estado de tu negocio.</p></div><span class="date-label">{{ new Intl.DateTimeFormat('es-ES', { dateStyle: 'long' }).format(new Date()) }}</span></header>
    <div class="dashboard-stats">
      <StatCard title="Ingresos del mes" value="$ 24.850" change="+12,8% respecto al mes anterior" tone="green"><template #icon><ArrowDownLeft :size="19" /></template></StatCard>
      <StatCard title="Egresos del mes" value="$ 10.420" change="Resumen del periodo actual" tone="orange"><template #icon><ArrowUpRight :size="19" /></template></StatCard>
      <StatCard title="Ventas registradas" value="148" change="Este mes" tone="blue"><template #icon><ShoppingCart :size="19" /></template></StatCard>
      <StatCard title="Saldo disponible" value="$ 14.430" change="Balance del periodo" tone="purple"><template #icon><Banknote :size="19" /></template></StatCard>
    </div>
    <div class="dashboard-lower"><SalesChart /><RecentMovements /></div>
  </section>
</template>

<style scoped>
.dashboard{display:grid;gap:22px}
.welcome{display:flex;align-items:flex-end;justify-content:space-between;gap:15px}
.welcome p{margin:0}.date-label{color:var(--color-muted);font-size:.82rem}
.dashboard-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}
.dashboard-lower{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(290px,1fr);gap:16px}
@media(max-width:1000px){.dashboard-lower{grid-template-columns:1fr}}
</style>
