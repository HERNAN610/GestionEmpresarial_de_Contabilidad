<script setup>
import { computed } from 'vue'
import AppBadge from '../common/AppBadge.vue'
import { formatCurrency } from '../../utils/formatCurrency'

const props = defineProps({
  movimientos: { type: Array, default: () => [] },
})

const items = computed(() => props.movimientos.map((movimiento) => {
  const ingreso = String(movimiento.tipo ?? '').trim().toLowerCase() === 'ingreso'
  return {
    id: movimiento.movimiento_id,
    titulo: movimiento.descripcion || 'Movimiento',
    fecha: movimiento.fecha,
    importe: `${ingreso ? '+' : '-'} ${formatCurrency(movimiento.monto, 'PEN', 'es-PE')}`,
    tipo: ingreso ? 'Ingreso' : 'Egreso',
    variant: ingreso ? 'success' : 'warning',
  }
}))
</script>

<template>
  <section class="movements surface-card"><div class="movements__heading"><h2>Movimientos recientes</h2><RouterLink to="/movimientos">Ver todos</RouterLink></div>
    <p v-if="items.length === 0" class="movements__empty muted">Sin movimientos recientes.</p>
    <div v-for="item in items" :key="item.id" class="movement"><div class="movement__info"><strong>{{ item.titulo }}</strong><span>{{ item.fecha }}</span></div><div class="movement__amount"><b>{{ item.importe }}</b><AppBadge :variant="item.variant">{{ item.tipo }}</AppBadge></div></div>
  </section>
</template>

<style scoped>
.movements { padding: 22px; }
.movements__heading { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.movements__empty { margin: 14px 0 0; }
h2 { margin: 0; font-size: 1rem; } a { color: var(--color-primary); font-size: .8rem; }
.movement { display: flex; align-items: center; justify-content: space-between; gap: 10px; border-top: 1px solid var(--color-border); padding: 14px 0; }
.movement__info, .movement__amount { display: grid; gap: 5px; } .movement__info strong, .movement__amount b { font-size: .84rem; } .movement__info span { color: var(--color-muted); font-size: .75rem; } .movement__amount { justify-items: end; }
</style>

