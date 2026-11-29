<script setup>
const bars = [38, 55, 45, 70, 59, 82, 64, 91, 72, 78, 96, 84]
const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']
</script>

<template>
  <section class="chart surface-card">
    <div class="chart__heading"><div><h2>Ventas del año</h2><p>Resumen mensual de ventas</p></div><span class="chart__legend"><i /> Ventas</span></div>
    <div class="chart__bars"><div v-for="(bar, index) in bars" :key="months[index]" class="chart__bar-column"><div class="chart__bar" :style="{ height: `${bar}%` }" :title="`${months[index]}: ${bar}%`" /><span>{{ months[index] }}</span></div></div>
  </section>
</template>

<style scoped>
.chart { padding: 22px; }
.chart__heading { display: flex; align-items: flex-start; justify-content: space-between; }
h2 { margin: 0; font-size: 1rem; } p { margin: 5px 0 0; color: var(--color-muted); font-size: .8rem; }
.chart__legend { display: flex; align-items: center; gap: 7px; color: var(--color-muted); font-size: .78rem; }
.chart__legend i { width: 8px; height: 8px; border-radius: 50%; background: var(--color-primary); }
.chart__bars { display: grid; height: 190px; grid-template-columns: repeat(12, 1fr); align-items: end; gap: 10px; margin-top: 22px; border-bottom: 1px solid var(--color-border); }
.chart__bar-column { display: flex; height: 100%; flex-direction: column; align-items: center; justify-content: flex-end; gap: 8px; color: var(--color-muted); font-size: .68rem; }
.chart__bar { width: min(28px, 80%); min-height: 8px; border-radius: 6px 6px 0 0; background: linear-gradient(180deg, #5681ed, #2457d6); }
</style>
