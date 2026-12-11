<script setup>
import { computed, reactive, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppInput from '../../../components/common/AppInput.vue'

const props = defineProps({
  tipo: { type: String, required: true },
  catalogos: { type: Object, default: () => ({ categorias: [], productos: [] }) },
  loading: { type: Boolean, default: false },
})

const emit = defineEmits(['generar', 'limpiar'])

const filtros = reactive({
  desde: '',
  hasta: '',
  estado: '',
  tipo: '',
  categoria_id: '',
  producto_id: '',
})

const conEstado = computed(() => ['ventas', 'compras', 'cuentas-cobrar', 'cuentas-pagar'].includes(props.tipo))
const conMovimiento = computed(() => props.tipo === 'movimientos')
const conProducto = computed(() => ['ventas-producto', 'compras-producto'].includes(props.tipo))

const estadosDisponibles = computed(() => (
  props.tipo === 'ventas' || props.tipo === 'compras'
    ? [{ value: 'registrada', label: 'Registrada' }, { value: 'anulada', label: 'Anulada' }]
    : [
        { value: 'pendiente', label: 'Pendiente' },
        { value: 'parcial', label: 'Parcial' },
        { value: 'pagada', label: 'Pagada' },
      ]
))

watch(() => props.tipo, reset)

function reset() {
  filtros.desde = ''
  filtros.hasta = ''
  filtros.estado = ''
  filtros.tipo = ''
  filtros.categoria_id = ''
  filtros.producto_id = ''
}

function limpiar() {
  reset()
  emit('limpiar')
}

function generar() {
  emit('generar', { ...filtros })
}
</script>

<template>
  <form class="filters" @submit.prevent="generar">
    <div class="filter-item">
      <AppInput v-model="filtros.desde" label="Desde" type="date" />
    </div>
    <div class="filter-item">
      <AppInput v-model="filtros.hasta" label="Hasta" type="date" />
    </div>
    <div v-if="conEstado" class="filter-item">
      <label class="field">
        <span>Estado</span>
        <select v-model="filtros.estado">
          <option value="">Todos</option>
          <option v-for="opt in estadosDisponibles" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
      </label>
    </div>
    <div v-if="conMovimiento" class="filter-item">
      <label class="field">
        <span>Tipo</span>
        <select v-model="filtros.tipo">
          <option value="">Todos</option>
          <option value="ingreso">Ingreso</option>
          <option value="egreso">Egreso</option>
        </select>
      </label>
    </div>
    <div v-if="conMovimiento" class="filter-item">
      <label class="field">
        <span>Categoría</span>
        <select v-model="filtros.categoria_id">
          <option value="">Todas</option>
          <option v-for="cat in catalogos.categorias" :key="cat.categoria_id" :value="cat.categoria_id">
            {{ cat.nombre }}
          </option>
        </select>
      </label>
    </div>
    <div v-if="conProducto" class="filter-item">
      <label class="field">
        <span>Producto</span>
        <select v-model="filtros.producto_id">
          <option value="">Todos</option>
          <option v-for="prod in catalogos.productos" :key="prod.producto_id" :value="prod.producto_id">
            {{ prod.nombre }}
          </option>
        </select>
      </label>
    </div>
    <div class="filter-actions">
      <AppButton type="submit" :disabled="loading">{{ loading ? 'Generando…' : 'Generar informe' }}</AppButton>
      <AppButton variant="secondary" type="button" :disabled="loading" @click="limpiar">Limpiar</AppButton>
    </div>
  </form>
</template>

<style scoped>
.filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
.filter-item { flex: 1 1 180px; min-width: 0; }
.filter-actions { display: flex; gap: 10px; }
.field { display: grid; gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
.field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
</style>

