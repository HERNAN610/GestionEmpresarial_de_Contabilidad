<script setup>
import { reactive, ref, computed } from 'vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import DetalleCompra from './DetalleCompra.vue'

defineProps({
  proveedores: { type: Array, default: () => [] },
  productos: { type: Array, default: () => [] },
  guardando: { type: Boolean, default: false },
})
const emit = defineEmits(['guardar'])

const lineaVacia = () => ({ producto_id: '', cantidad: '', precio_unitario: '' })
const formulario = reactive({ proveedor_id: '', numero_comprobante: '', fecha_compra: '', impuesto: '' })
const lineas = ref([lineaVacia()])
const errores = ref([])

// Solo vista previa: el backend debe recalcular subtotal y total.
const subtotal = computed(() =>
  lineas.value.reduce((suma, l) => suma + (Number(l.cantidad) || 0) * (Number(l.precio_unitario) || 0), 0)
)
const total = computed(() => subtotal.value + (Number(formulario.impuesto) || 0))

function validar() {
  const lista = []
  if (!formulario.proveedor_id) lista.push('Selecciona un proveedor.')
  if (!formulario.fecha_compra) lista.push('La fecha de compra es obligatoria.')
  if (formulario.impuesto !== '' && Number(formulario.impuesto) < 0) lista.push('El impuesto no puede ser negativo.')
  if (lineas.value.length === 0) lista.push('Agrega al menos un producto.')
  lineas.value.forEach((l, i) => {
    const n = i + 1
    if (!l.producto_id) lista.push(`Línea ${n}: selecciona un producto.`)
    if (!Number.isInteger(Number(l.cantidad)) || Number(l.cantidad) <= 0) lista.push(`Línea ${n}: la cantidad debe ser un entero mayor que 0.`)
    if (!(Number(l.precio_unitario) > 0)) lista.push(`Línea ${n}: el precio unitario debe ser mayor que 0.`)
  })
  errores.value = lista
  return lista.length === 0
}

function enviar() {
  if (!validar()) return
  // No se envían empresa_id, usuario_id, estado, subtotal ni total: los define el servidor.
  emit('guardar', {
    proveedor_id: formulario.proveedor_id,
    numero_comprobante: formulario.numero_comprobante.trim() || null,
    fecha_compra: formulario.fecha_compra,
    impuesto: Number(formulario.impuesto) || 0,
    detalles: lineas.value.map((l) => ({
      producto_id: l.producto_id,
      cantidad: Number(l.cantidad),
      precio_unitario: Number(l.precio_unitario),
    })),
  })
}

function limpiar() {
  Object.assign(formulario, { proveedor_id: '', numero_comprobante: '', fecha_compra: '', impuesto: '' })
  lineas.value = [lineaVacia()]
  errores.value = []
}

defineExpose({ limpiar })
</script>

<template>
  <form class="form" @submit.prevent="enviar">
    <label class="field">
      <span class="field__label">Proveedor</span>
      <select v-model="formulario.proveedor_id" :disabled="proveedores.length === 0">
        <option value="" disabled>{{ proveedores.length ? 'Selecciona...' : 'Proveedores no disponibles' }}</option>
        <option v-for="p in proveedores" :key="p.proveedor_id" :value="p.proveedor_id">{{ p.razon_social }}</option>
      </select>
    </label>
    <AppInput v-model="formulario.numero_comprobante" label="Número de comprobante" placeholder="Opcional" />
    <AppInput v-model="formulario.fecha_compra" label="Fecha de compra" type="date" />
    <AppInput v-model="formulario.impuesto" label="Impuesto" type="number" placeholder="0.00" />

    <DetalleCompra v-model="lineas" :productos="productos" />

    <div class="totales">
      <span>Subtotal: <strong>{{ subtotal.toFixed(2) }}</strong></span>
      <span>Total: <strong>{{ total.toFixed(2) }}</strong></span>
    </div>

    <AppButton type="submit" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Guardar compra' }}</AppButton>

    <ul v-if="errores.length" class="errores">
      <li v-for="e in errores" :key="e">{{ e }}</li>
    </ul>
  </form>
</template>

<style scoped>
.form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: end }
.field { display: grid; gap: 7px; color: var(--color-text) }
.field__label { font-size: .88rem; font-weight: 600 }
select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none }
select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1) }
.totales { grid-column: 1 / -1; display: flex; gap: 24px; justify-content: flex-end }
.errores { grid-column: 1 / -1; margin: 0; padding-left: 18px; color: #b42318; font-size: .88rem }
</style>