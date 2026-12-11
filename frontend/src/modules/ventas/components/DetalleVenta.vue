<script setup>
import { computed } from 'vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'

const props = defineProps({
  venta: { type: Object, default: null },
})

const detalles = computed(() => props.venta?.detalles ?? [])
const tipoPago = computed(() => {
  if (props.venta?.tipo_pago) return props.venta.tipo_pago
  if (props.venta?.cuenta_cobrar_id) return 'credito'
  return 'contado'
})
const tipoPagoLabel = computed(() =>
  tipoPago.value === 'credito' ? 'Crédito' : 'Contado',
)

function formatSaleDate(value) {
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
  <div v-if="venta" class="sale-detail">
    <dl class="summary">
      <div><dt>Cliente</dt><dd>{{ venta.cliente }}</dd></div>
      <div><dt>Comprobante</dt><dd>{{ venta.numero_comprobante || '—' }}</dd></div>
      <div><dt>Fecha</dt><dd>{{ formatSaleDate(venta.fecha_venta) }}</dd></div>
      <div><dt>Tipo de pago</dt><dd>{{ tipoPagoLabel }}</dd></div>
      <div><dt>Estado</dt><dd>{{ venta.estado }}</dd></div>
    </dl>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th>Cantidad</th>
            <th>Precio unitario</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="detail in detalles" :key="detail.detalle_venta_id">
            <td>{{ detail.producto }}</td>
            <td>{{ detail.cantidad }}</td>
            <td>{{ formatCurrency(detail.precio_unitario, 'PEN', 'es-PE') }}</td>
            <td>{{ formatCurrency(detail.subtotal, 'PEN', 'es-PE') }}</td>
          </tr>
          <tr v-if="detalles.length === 0">
            <td colspan="4" class="empty">La venta no tiene detalles registrados.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="totals">
      <span>Subtotal <strong>{{ formatCurrency(venta.subtotal, 'PEN', 'es-PE') }}</strong></span>
      <span>Impuesto <strong>{{ formatCurrency(venta.impuesto, 'PEN', 'es-PE') }}</strong></span>
      <span class="totals__total">Total <strong>{{ formatCurrency(venta.total, 'PEN', 'es-PE') }}</strong></span>
    </div>

    <section v-if="venta.cuenta_cobrar_id" class="receivable">
      <h3>Cuenta por cobrar</h3>
      <dl>
        <div><dt>Emisión</dt><dd>{{ formatSaleDate(venta.fecha_emision) }}</dd></div>
        <div><dt>Vencimiento</dt><dd>{{ formatSaleDate(venta.fecha_vencimiento) }}</dd></div>
        <div><dt>Estado</dt><dd>{{ venta.estado_cuenta_cobrar }}</dd></div>
      </dl>
    </section>
  </div>
</template>

<style scoped>
.sale-detail { display: grid; gap: 18px; }
.summary, .receivable dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
.summary div, .receivable dl div { display: grid; gap: 3px; padding: 10px; border-radius: 8px; background: #f7f9fc; }
dt { color: var(--color-muted); font-size: .78rem; }
dd { margin: 0; font-weight: 600; }
.table-wrap { overflow-x: auto; border: 1px solid var(--color-border); border-radius: 10px; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 11px 12px; border-bottom: 1px solid var(--color-border); text-align: left; white-space: nowrap; }
th { color: var(--color-muted); background: #fafbfe; font-size: .78rem; text-transform: uppercase; }
.empty { color: var(--color-muted); text-align: center; }
.totals { display: grid; justify-items: end; gap: 6px; }
.totals span { display: flex; min-width: 220px; justify-content: space-between; gap: 16px; }
.totals__total { font-size: 1.05rem; }
.receivable { padding: 14px; border: 1px solid var(--color-border); border-radius: 10px; }
.receivable h3 { margin: 0 0 12px; font-size: 1rem; }
@media (max-width: 600px) {
  .summary, .receivable dl { grid-template-columns: 1fr; }
}
</style>
