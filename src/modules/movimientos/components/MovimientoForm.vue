<script setup>
import { reactive, ref } from 'vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'

defineProps({
  categorias: { type: Array, default: () => [] },
  guardando: { type: Boolean, default: false },
})
const emit = defineEmits(['guardar'])

const vacio = () => ({ tipo: '', categoria_id: '', descripcion: '', monto: '', fecha: '', metodo_pago: '' })
const formulario = reactive(vacio())
const errores = ref([])

function validar() {
  const lista = []
  if (!['ingreso', 'egreso'].includes(formulario.tipo)) lista.push('Selecciona el tipo de movimiento.')
  if (!formulario.categoria_id) lista.push('Selecciona una categoría.')
  if (!formulario.descripcion.trim()) lista.push('La descripción es obligatoria.')
  if (!(Number(formulario.monto) > 0)) lista.push('El monto debe ser mayor que 0.')
  if (!formulario.fecha) lista.push('La fecha es obligatoria.')
  if (!formulario.metodo_pago.trim()) lista.push('El método de pago es obligatorio.')
  errores.value = lista
  return lista.length === 0
}

function enviar() {
  if (!validar()) return
  // No se envían empresa_id ni usuario_id: los define el servidor.
  emit('guardar', {
    tipo: formulario.tipo,
    categoria_id: formulario.categoria_id,
    descripcion: formulario.descripcion.trim(),
    monto: Number(formulario.monto),
    fecha: formulario.fecha,
    metodo_pago: formulario.metodo_pago.trim(),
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
      <span class="field__label">Tipo</span>
      <select v-model="formulario.tipo">
        <option value="" disabled>Selecciona...</option>
        <option value="ingreso">Ingreso</option>
        <option value="egreso">Egreso</option>
      </select>
    </label>

    <label class="field">
      <span class="field__label">Categoría</span>
      <select v-model="formulario.categoria_id" :disabled="categorias.length === 0">
        <option value="" disabled>{{ categorias.length ? 'Selecciona...' : 'Categorías no disponibles' }}</option>
        <option v-for="c in categorias" :key="c.categoria_id" :value="c.categoria_id">{{ c.nombre }}</option>
      </select>
    </label>

    <AppInput v-model="formulario.descripcion" label="Descripción" placeholder="Descripción del movimiento" />
    <AppInput v-model="formulario.monto" label="Monto" type="number" placeholder="0.00" />
    <AppInput v-model="formulario.fecha" label="Fecha" type="date" />
    <AppInput v-model="formulario.metodo_pago" label="Método de pago" placeholder="Método de pago" />

    <AppButton type="submit" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Agregar movimiento' }}</AppButton>

    <ul v-if="errores.length" class="errores">
      <li v-for="e in errores" :key="e">{{ e }}</li>
    </ul>
  </form>
</template>

<style scoped>
.form { display: flex; align-items: end; gap: 12px; flex-wrap: wrap }
.form :deep(.field), .field { flex: 1; min-width: 180px }
.field { display: grid; gap: 7px; color: var(--color-text) }
.field__label { font-size: .88rem; font-weight: 600 }
select { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none }
select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1) }
.errores { flex-basis: 100%; margin: 0; padding-left: 18px; color: #b42318; font-size: .88rem }
</style>