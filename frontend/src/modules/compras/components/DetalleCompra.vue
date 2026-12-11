<script setup>
import { computed } from 'vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import { formatDate } from '../../../utils/formatDate'

const props = defineProps({
  compra: { type: Object, default: null },
})

const detalles = computed(() => props.compra?.detalles ?? [])
const tipoPago = computed(() =>
  props.compra?.cuenta_pagar_id ? 'Crédito' : 'Contado',
)

function formatPurchaseDate(value) {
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
  <div v-if="compra" class="purchase-detail">
    <dl class="summary">
      <div><dt>Proveedor</dt><dd>{{ compra.proveedor }}</dd></div>
      <div><dt>Comprobante</dt><dd>{{ compra.numero_comprobante || '—' }}</dd></div>
      <div><dt>Fecha</dt><dd>{{ formatPurchaseDate(compra.fecha_compra) }}</dd></div>
      <div><dt>Tipo de pago</dt><dd>{{ tipoPago }}</dd></div>
      <div><dt>Estado</dt><dd>{{ compra.estado }}</dd></div>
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
          <tr v-for="detail in detalles" :key="detail.detalle_compra_id">
            <td>{{ detail.producto }}</td>
            <td>{{ detail.cantidad }}</td>
            <td>{{ formatCurrency(detail.precio_unitario, 'PEN', 'es-PE') }}</td>
            <td>{{ formatCurrency(detail.subtotal, 'PEN', 'es-PE') }}</td>
          </tr>
          <tr v-if="detalles.length === 0">
            <td colspan="4" class="empty">La compra no tiene detalles registrados.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="totals">
      <span>Subtotal <strong>{{ formatCurrency(compra.subtotal, 'PEN', 'es-PE') }}</strong></span>
      <span>Impuesto <strong>{{ formatCurrency(compra.impuesto, 'PEN', 'es-PE') }}</strong></span>
      <span class="totals__total">Total <strong>{{ formatCurrency(compra.total, 'PEN', 'es-PE') }}</strong></span>
    </div>

    <section v-if="compra.cuenta_pagar_id" class="payable">
      <h3>Cuenta por pagar</h3>
      <dl>
        <div><dt>Emisión</dt><dd>{{ formatPurchaseDate(compra.fecha_emision) }}</dd></div>
        <div><dt>Vencimiento</dt><dd>{{ formatPurchaseDate(compra.fecha_vencimiento) }}</dd></div>
        <div><dt>Estado</dt><dd>{{ compra.estado_cuenta_pagar }}</dd></div>
      </dl>
    </section>
  </div>
</template>

<style scoped>
.purchase-detail { display: grid; gap: 18px; }
.summary,
.payable dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
.summary div,
.payable dl div { display: grid; gap: 3px; padding: 10px; border-radius: 8px; background: #f7f9fc; }
dt { color: var(--color-muted); font-size: .78rem; }
dd { margin: 0; font-weight: 600; }
.table-wrap { overflow-x: auto; border: 1px solid var(--color-border); border-radius: 10px; }
table { width: 100%; border-collapse: collapse; }
th,
td { padding: 11px 12px; border-bottom: 1px solid var(--color-border); text-align: left; white-space: nowrap; }
th { color: var(--color-muted); background: #fafbfe; font-size: .78rem; text-transform: uppercase; }
.empty { color: var(--color-muted); text-align: center; }
.totals { display: grid; justify-items: end; gap: 6px; }
.totals span { display: flex; min-width: 220px; justify-content: space-between; gap: 16px; }
.totals__total { font-size: 1.05rem; }
.payable { padding: 14px; border: 1px solid var(--color-border); border-radius: 10px; }
.payable h3 { margin: 0 0 12px; font-size: 1rem; }
@media (max-width: 600px) {
  .summary,
  .payable dl { grid-template-columns: 1fr; }
}
</style>
