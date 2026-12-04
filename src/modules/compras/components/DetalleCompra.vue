<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  productos: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue'])

function cambiar(indice, campo, valor) {
  const copia = props.modelValue.map((l) => ({ ...l }))
  copia[indice][campo] = valor
  emit('update:modelValue', copia)
}

function agregar() {
  emit('update:modelValue', [...props.modelValue, { producto_id: '', cantidad: '', precio_unitario: '' }])
}

function quitar(indice) {
  emit('update:modelValue', props.modelValue.filter((_, i) => i !== indice))
}

function subtotalLinea(linea) {
  const valor = Number(linea.cantidad) * Number(linea.precio_unitario)
  return Number.isFinite(valor) ? valor.toFixed(2) : '0.00'
}
</script>

<template>
  <div class="detail">
    <strong>Detalle de compra</strong>

    <div v-for="(linea, i) in modelValue" :key="i" class="linea">
      <label class="field">
        <span class="field__label">Producto</span>
        <select :value="linea.producto_id" :disabled="productos.length === 0" @change="cambiar(i, 'producto_id', $event.target.value)">
          <option value="" disabled>{{ productos.length ? 'Selecciona...' : 'Productos no disponibles' }}</option>
          <option v-for="p in productos" :key="p.producto_id" :value="p.producto_id">{{ p.nombre }}</option>
        </select>
      </label>
      <AppInput :model-value="linea.cantidad" label="Cantidad" type="number" placeholder="0" @update:model-value="cambiar(i, 'cantidad', $event)" />
      <AppInput :model-value="linea.precio_unitario" label="Precio unitario" type="number" placeholder="0.00" @update:model-value="cambiar(i, 'precio_unitario', $event)" />
      <div class="field">
        <span class="field__label">Subtotal</span>
        <span class="subtotal">{{ subtotalLinea(linea) }}</span>
      </div>
      <AppButton variant="ghost" :disabled="modelValue.length === 1" @click="quitar(i)">Quitar</AppButton>
    </div>

    <div class="acciones">
      <AppButton variant="secondary" @click="agregar">+ Agregar producto</AppButton>
    </div>
  </div>
</template>

<style scoped>
.detail { grid-column: 1 / -1; display: grid; gap: 14px; border: 1px solid var(--color-border); border-radius: 10px; padding: 16px }
.linea { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 12px; align-items: end }
.field { display: grid; gap: 7px; color: var(--color-text) }
.field__label { font-size: .88rem; font-weight: 600 }
select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none }
select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1) }
.subtotal { padding: 11px 0; font-weight: 600 }
.acciones { display: flex }
</style>