<script setup>
import AppBadge from '../common/AppBadge.vue'

const movements = [
  { title: 'Venta a Comercial Rivera', date: 'Hoy, 10:42', amount: '+ $ 1.250,00', type: 'Ingreso', variant: 'success' },
  { title: 'Compra de inventario', date: 'Hoy, 09:18', amount: '- $ 840,00', type: 'Egreso', variant: 'warning' },
  { title: 'Pago de factura #1048', date: 'Ayer, 16:05', amount: '+ $ 2.100,00', type: 'Ingreso', variant: 'success' },
]
</script>

<template>
  <section class="movements surface-card"><div class="movements__heading"><h2>Movimientos recientes</h2><RouterLink to="/movimientos">Ver todos</RouterLink></div>
    <div v-for="item in movements" :key="item.title" class="movement"><div class="movement__info"><strong>{{ item.title }}</strong><span>{{ item.date }}</span></div><div class="movement__amount"><b>{{ item.amount }}</b><AppBadge :variant="item.variant">{{ item.type }}</AppBadge></div></div>
  </section>
</template>

<style scoped>
.movements { padding: 22px; }
.movements__heading { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
h2 { margin: 0; font-size: 1rem; } a { color: var(--color-primary); font-size: .8rem; }
.movement { display: flex; align-items: center; justify-content: space-between; gap: 10px; border-top: 1px solid var(--color-border); padding: 14px 0; }
.movement__info, .movement__amount { display: grid; gap: 5px; } .movement__info strong, .movement__amount b { font-size: .84rem; } .movement__info span { color: var(--color-muted); font-size: .75rem; } .movement__amount { justify-items: end; }
</style>
