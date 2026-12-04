<script setup>
import { reactive, ref } from 'vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'

defineProps({
  cuentas: { type: Array, default: () => [] },
  guardando: { type: Boolean, default: false },
})
const emit = defineEmits(['guardar'])

const vacio = () => ({ cuenta_cobrar_id: '', fecha_pago: '', monto: '', metodo_pago: '' })
const formulario = reactive(vacio())
const errores = ref([])

function etiqueta(c) {
  const vence = c.fecha_vencimiento ? ` · vence ${c.fecha_vencimiento}` : ''
  return `Cuenta #${c.cuenta_cobrar_id} · Venta #${c.venta_id}${vence}`
}

function validar() {
  const lista = []
  if (!formulario.cuenta_cobrar_id) lista.push('Selecciona una cuenta por cobrar.')
  if (!formulario.fecha_pago) lista.push('La fecha de pago es obligatoria.')
  if (!(Number(formulario.monto) > 0)) lista.push('El monto debe ser mayor que 0.')
  errores.value = lista
  return lista.length === 0
}

function enviar() {
  if (!validar()) return
  // No se envían movimiento_id ni empresa_id: los define el servidor según las reglas del coordinador.
  emit('guardar', {
    cuenta_cobrar_id: formulario.cuenta_cobrar_id,
    fecha_pago: formulario.fecha_pago,
    monto: Number(formulario.monto),
    metodo_pago: formulario.metodo_pago.trim() || null,
  })
}

function limpiar() {
  Object.assign(formulario, vacio())
  errores.value = []
}

defineExpose({ limpiar })
</script>

<template>
  <form class="form" @submit.prevent="enviar">
    <label class="field">
      <span class="field__label">Cuenta por cobrar</span>
      <select v-model="formulario.cuenta_cobrar_id" :disabled="cuentas.length === 0">
        <option value="" disabled>{{ cuentas.length ? 'Selecciona...' : 'Cuentas no disponibles' }}</option>
        <option v-for="c in cuentas" :key="c.cuenta_cobrar_id" :value="c.cuenta_cobrar_id">{{ etiqueta(c) }}</option>
      </select>
    </label>
    <AppInput v-model="formulario.fecha_pago" label="Fecha de pago" type="date" />
    <AppInput v-model="formulario.monto" label="Monto del pago" type="number" placeholder="0.00" />
    <AppInput v-model="formulario.metodo_pago" label="Método de pago" placeholder="Opcional" />
    <AppButton type="submit" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Registrar pago' }}</AppButton>

    <ul v-if="errores.length" class="errores">
      <li v-for="e in errores" :key="e">{{ e }}</li>
    </ul>
  </form>
</template>

<style scoped>
.form { display: flex; align-items: end; gap: 12px; flex-wrap: wrap }
.form :deep(.field), .field { flex: 1; min-width: 200px }
.field { display: grid; gap: 7px; color: var(--color-text) }
.field__label { font-size: .88rem; font-weight: 600 }
select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none }
select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1) }
.errores { flex-basis: 100%; margin: 0; padding-left: 18px; color: #b42318; font-size: .88rem }
</style>