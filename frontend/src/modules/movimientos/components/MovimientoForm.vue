<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import {
  actualizarMovimiento,
  listarCategorias,
  registrarMovimiento,
} from '../services/movimientoService'

const props = defineProps({
  movimiento: { type: Object, default: null },
})

const emit = defineEmits(['saved', 'cancel'])

const categorias = ref([])
const isLoadingCategories = ref(false)
const isSaving = ref(false)
const errorMessage = ref('')

const today = (() => {
  const date = new Date()
  const offset = date.getTimezoneOffset()
  return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 10)
})()

const form = reactive({
  tipo: props.movimiento?.tipo ?? 'ingreso',
  categoria_id: props.movimiento?.categoria_id ?? '',
  descripcion: props.movimiento?.descripcion ?? '',
  monto: props.movimiento?.monto ?? '',
  fecha: props.movimiento?.fecha ?? today,
  metodo_pago: props.movimiento?.metodo_pago ?? '',
})

const isEditing = computed(() => Boolean(props.movimiento))
const paymentMethods = [
  'Efectivo',
  'Transferencias',
  'Pagos móviles',
  'Tarjetas',
]

function validate() {
  if (!['ingreso', 'egreso'].includes(form.tipo)) {
    return 'Selecciona el tipo de movimiento.'
  }
  if (!form.categoria_id) return 'Selecciona una categoría.'

  const amount = Number(form.monto)
  if (!Number.isFinite(amount) || amount <= 0) {
    return 'El monto debe ser mayor que cero.'
  }

  if (!form.fecha) return 'Selecciona la fecha.'
  if (form.descripcion.trim().length > 200) {
    return 'La descripción no puede superar 200 caracteres.'
  }
  if (!paymentMethods.includes(form.metodo_pago)) {
    return 'Selecciona un método de pago válido.'
  }

  return ''
}

async function loadCategories() {
  isLoadingCategories.value = true
  errorMessage.value = ''

  try {
    categorias.value = await listarCategorias(form.tipo)

    if (
      form.categoria_id
      && !categorias.value.some(
        (category) =>
          String(category.categoria_id) === String(form.categoria_id),
      )
    ) {
      form.categoria_id = ''
    }
  } catch (error) {
    categorias.value = []
    errorMessage.value =
      error?.message || 'No se pudieron cargar las categorías.'
  } finally {
    isLoadingCategories.value = false
  }
}

async function submit() {
  errorMessage.value = validate()
  if (errorMessage.value) return

  isSaving.value = true

  try {
    const payload = {
      categoria_id: Number(form.categoria_id),
      tipo: form.tipo,
      descripcion: form.descripcion.trim() || null,
      monto: Number(form.monto),
      fecha: form.fecha,
      metodo_pago: form.metodo_pago,
    }

    const movement = isEditing.value
      ? await actualizarMovimiento(
          props.movimiento.movimiento_id,
          payload,
        )
      : await registrarMovimiento(payload)

    emit('saved', movement)
  } catch (error) {
    errorMessage.value =
      error?.message || 'No se pudo guardar el movimiento.'
  } finally {
    isSaving.value = false
  }
}

watch(() => form.tipo, loadCategories)
onMounted(loadCategories)
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <div class="form-grid">
      <div class="field">
        <label class="field__label" for="movimiento-tipo">Tipo</label>
        <select id="movimiento-tipo" v-model="form.tipo">
          <option value="ingreso">Ingreso</option>
          <option value="egreso">Egreso</option>
        </select>
      </div>

      <div class="field">
        <label class="field__label" for="movimiento-categoria">Categoría</label>
        <select
          id="movimiento-categoria"
          v-model="form.categoria_id"
          :disabled="isLoadingCategories || categorias.length === 0"
        >
          <option value="">Selecciona una categoría</option>
          <option
            v-for="category in categorias"
            :key="category.categoria_id"
            :value="category.categoria_id"
          >
            {{ category.nombre }}
          </option>
        </select>
        <small v-if="!isLoadingCategories && categorias.length === 0" class="field-help">
          No hay categorías de {{ form.tipo }} para esta empresa.
        </small>
      </div>

      <div class="field field--wide">
        <label class="field__label" for="movimiento-descripcion">Descripción</label>
        <input
          id="movimiento-descripcion"
          v-model="form.descripcion"
          type="text"
          maxlength="200"
          placeholder="Descripción del movimiento"
        />
      </div>

      <div class="field">
        <label class="field__label" for="movimiento-monto">Monto</label>
        <input
          id="movimiento-monto"
          v-model="form.monto"
          type="number"
          min="0.01"
          step="0.01"
          placeholder="0.00"
        />
      </div>

      <div class="field">
        <label class="field__label" for="movimiento-fecha">Fecha</label>
        <input id="movimiento-fecha" v-model="form.fecha" type="date" />
      </div>

      <div class="field field--wide">
        <label class="field__label" for="movimiento-metodo">Método de pago</label>
        <select
          id="movimiento-metodo"
          v-model="form.metodo_pago"
        >
          <option value="">Selecciona un método</option>
          <option
            v-for="method in paymentMethods"
            :key="method"
            :value="method"
          >
            {{ method }}
          </option>
        </select>
      </div>
    </div>

    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <div class="actions">
      <AppButton type="button" variant="secondary" @click="emit('cancel')">
        Cancelar
      </AppButton>
      <AppButton
        type="submit"
        :disabled="isSaving || isLoadingCategories || categorias.length === 0"
      >
        {{ isSaving ? 'Guardando...' : isEditing ? 'Actualizar movimiento' : 'Registrar movimiento' }}
      </AppButton>
    </div>
  </form>
</template>

<style scoped>
.form { display: grid; gap: 18px; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.field { display: grid; gap: 7px; min-width: 0; }
.field--wide { grid-column: 1 / -1; }
.field__label { font-size: .88rem; font-weight: 600; }
.field-help { color: var(--color-muted); font-size: .78rem; }
input,
select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
input:focus,
select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.form-error { margin: 0; color: #b42318; font-size: .82rem; }
.actions { display: flex; justify-content: flex-end; gap: 10px; }
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr; }
  .field--wide { grid-column: auto; }
  .actions { align-items: stretch; flex-direction: column-reverse; }
}
</style>
