<script setup>
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'

defineProps({
  movimiento: { type: Object, required: true },
})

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
</script>

<template>
  <dl class="detail">
    <div><dt>Tipo</dt><dd>{{ movimiento.tipo === 'ingreso' ? 'Ingreso' : 'Egreso' }}</dd></div>
    <div><dt>Categoría</dt><dd>{{ movimiento.categoria }}</dd></div>
    <div><dt>Fecha</dt><dd>{{ formatDateValue(movimiento.fecha) }}</dd></div>
    <div><dt>Monto</dt><dd>{{ formatCurrency(movimiento.monto, 'PEN', 'es-PE') }}</dd></div>
    <div><dt>Método de pago</dt><dd>{{ movimiento.metodo_pago || '—' }}</dd></div>
    <div><dt>Usuario</dt><dd>{{ movimiento.usuario }}</dd></div>
    <div class="detail--wide"><dt>Descripción</dt><dd>{{ movimiento.descripcion || '—' }}</dd></div>
  </dl>
</template>

<style scoped>
.detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
.detail div { display: grid; gap: 4px; padding: 11px; border-radius: 9px; background: #f7f9fc; }
.detail--wide { grid-column: 1 / -1; }
dt { color: var(--color-muted); font-size: .78rem; }
dd { margin: 0; font-weight: 600; }
@media (max-width: 600px) {
  .detail { grid-template-columns: 1fr; }
  .detail--wide { grid-column: auto; }
}
</style>
