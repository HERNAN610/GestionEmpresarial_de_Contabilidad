<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import { formatCurrency } from '../../../utils/formatCurrency'
import {
  listarCategoriasEgreso,
  registrarPago,
} from '../services/cuentaPagarService'

const props = defineProps({
  cuenta: { type: Object, required: true },
})

const emit = defineEmits(['saved', 'cancel'])

const categorias = ref([])
const isLoadingCategories = ref(false)
const categoriesLoaded = ref(false)
const isSaving = ref(false)
const errorMessage = ref('')

const today = (() => {
  const date = new Date()
  const offset = date.getTimezoneOffset()
  return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 10)
})()

const form = reactive({
  categoria_id: '',
  fecha_pago: today,
  monto: '',
  metodo_pago: 'Efectivo',
  descripcion: '',
})

const balance = computed(() =>
  Number(props.cuenta.saldo_pendiente || 0),
)

function validate() {
  if (categoriesLoaded.value && categorias.value.length === 0) {
    return 'La empresa autenticada no tiene categorías de egreso registradas.'
  }
  if (!form.categoria_id) return 'Selecciona una categoría de egreso.'
  if (!form.fecha_pago) return 'Selecciona la fecha del pago.'

  const amount = Number(form.monto)
  if (!Number.isFinite(amount) || amount <= 0) {
    return 'El importe debe ser mayor que cero.'
  }

  if (amount > balance.value) {
    return 'El importe supera el saldo pendiente.'
  }

  if (!form.metodo_pago.trim()) {
    return 'Selecciona el método de pago.'
  }

  if (form.descripcion.trim().length > 200) {
    return 'La descripción no puede superar 200 caracteres.'
  }

  return ''
}

async function loadCategories() {
  isLoadingCategories.value = true
  categoriesLoaded.value = false
  errorMessage.value = ''

  try {
    categorias.value = await listarCategoriasEgreso()
    form.categoria_id = ''

    if (categorias.value.length === 0) {
      errorMessage.value =
        'La empresa autenticada no tiene categorías de egreso registradas.'
    }
  } catch (error) {
    errorMessage.value =
      error?.message || 'No se pudieron cargar las categorías.'
  } finally {
    isLoadingCategories.value = false
    categoriesLoaded.value = true
  }
}

async function submit() {
  errorMessage.value = validate()
  if (errorMessage.value) return

  isSaving.value = true

  try {
    const account = await registrarPago(props.cuenta.cuenta_pagar_id, {
      categoria_id: Number(form.categoria_id),
      fecha_pago: form.fecha_pago,
      monto: Number(form.monto),
      metodo_pago: form.metodo_pago.trim(),
      descripcion: form.descripcion.trim() || null,
    })

    emit('saved', account)
  } catch (error) {
    errorMessage.value = error?.message || 'No se pudo registrar el pago.'
  } finally {
    isSaving.value = false
  }
}

onMounted(loadCategories)
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <section class="account-summary">
      <div>
        <span>Proveedor</span>
        <strong>{{ cuenta.proveedor }}</strong>
      </div>
      <div>
        <span>Comprobante</span>
        <strong>{{ cuenta.numero_comprobante || '—' }}</strong>
      </div>
      <div>
        <span>Saldo pendiente</span>
        <strong>{{ formatCurrency(balance, 'PEN', 'es-PE') }}</strong>
      </div>
    </section>

    <div class="form-grid">
      <div class="field field--wide">
        <label class="field__label" for="pago-categoria">Categoría de egreso</label>
        <select
          id="pago-categoria"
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
        <small
          v-if="categoriesLoaded && categorias.length === 0"
          class="field-help"
        >
          La empresa autenticada no tiene categorías de egreso registradas.
        </small>
      </div>

      <div class="field">
        <label class="field__label" for="pago-fecha">Fecha del pago</label>
        <input id="pago-fecha" v-model="form.fecha_pago" type="date" />
      </div>

      <div class="field">
        <label class="field__label" for="pago-monto">Importe</label>
        <input
          id="pago-monto"
          v-model="form.monto"
          type="number"
          min="0.01"
          step="0.01"
          :max="balance"
          placeholder="0.00"
        />
      </div>

      <div class="field field--wide">
        <label class="field__label" for="pago-metodo">Método de pago</label>
        <select id="pago-metodo" v-model="form.metodo_pago">
          <option value="Efectivo">Efectivo</option>
          <option value="Transferencia">Transferencia</option>
          <option value="Tarjeta">Tarjeta</option>
          <option value="Yape">Yape</option>
          <option value="Plin">Plin</option>
        </select>
      </div>

      <div class="field field--wide">
        <label class="field__label" for="pago-descripcion">Descripción</label>
        <textarea
          id="pago-descripcion"
          v-model="form.descripcion"
          maxlength="200"
          rows="3"
          placeholder="Observación del pago"
        />
      </div>
    </div>

    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <div class="actions">
      <AppButton
        type="button"
        variant="secondary"
        :disabled="isSaving"
        @click="emit('cancel')"
      >
        Cancelar
      </AppButton>
      <AppButton
        type="submit"
        :disabled="isSaving || isLoadingCategories || balance <= 0"
      >
        {{ isSaving ? 'Registrando...' : 'Registrar pago' }}
      </AppButton>
    </div>
  </form>
</template>

<style scoped>
.form { display: grid; gap: 18px; }
.account-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.account-summary div { display: grid; gap: 4px; padding: 12px; border-radius: 9px; background: #f7f9fc; }
.account-summary span { color: var(--color-muted); font-size: .78rem; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.field { display: grid; gap: 7px; min-width: 0; }
.field--wide { grid-column: 1 / -1; }
.field__label { font-size: .88rem; font-weight: 600; }
.field-help { color: var(--color-muted); font-size: .78rem; }
input,
select,
textarea { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
input:focus,
select:focus,
textarea:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.form-error { margin: 0; color: #b42318; font-size: .82rem; }
.actions { display: flex; justify-content: flex-end; gap: 10px; }
@media (max-width: 700px) {
  .account-summary,
  .form-grid { grid-template-columns: 1fr; }
  .field--wide { grid-column: auto; }
  .actions { align-items: stretch; flex-direction: column-reverse; }
}
</style>
