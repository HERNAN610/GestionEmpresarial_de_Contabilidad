<script setup>
import { reactive, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  empresa: { type: Object, default: null },
  submitting: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['cancel', 'submit'])
const form = reactive({
  razon_social: '',
  ruc: '',
  direccion: '',
  telefono: '',
  correo: '',
  fecha_registro: '',
  estado: 'activo',
})

watch(
  [() => props.open, () => props.empresa],
  ([open, empresa]) => {
    if (!open) return

    Object.assign(form, {
      razon_social: empresa?.razon_social ?? '',
      ruc: empresa?.ruc ?? '',
      direccion: empresa?.direccion ?? '',
      telefono: empresa?.telefono ?? '',
      correo: empresa?.correo ?? '',
      fecha_registro: empresa?.fecha_registro ?? '',
      estado: empresa?.estado ?? 'activo',
    })
  },
  { immediate: true },
)

function submit() {
  emit('submit', {
    razon_social: form.razon_social.trim(),
    ruc: form.ruc.trim(),
    direccion: form.direccion.trim() || null,
    telefono: form.telefono.trim() || null,
    correo: form.correo.trim() || null,
    fecha_registro: form.fecha_registro || null,
    estado: form.estado,
  })
}
</script>

<template>
  <AppModal
    :model-value="open"
    :title="empresa ? 'Editar empresa' : 'Registrar empresa'"
    @update:model-value="emit('cancel')"
  >
    <p v-if="error" class="form-error" role="alert">{{ error }}</p>
    <form id="empresa-form" class="form-grid" @submit.prevent="submit">
      <label class="field field--wide">
        <span>Razón social</span>
        <input v-model="form.razon_social" type="text" maxlength="150" required autocomplete="organization" />
      </label>
      <label class="field">
        <span>RUC</span>
        <input v-model="form.ruc" type="text" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" required />
      </label>
      <label class="field">
        <span>Fecha de registro</span>
        <input v-model="form.fecha_registro" type="date" />
      </label>
      <label class="field field--wide">
        <span>Dirección</span>
        <input v-model="form.direccion" type="text" maxlength="200" />
      </label>
      <label class="field">
        <span>Teléfono</span>
        <input v-model="form.telefono" type="tel" maxlength="20" />
      </label>
      <label class="field">
        <span>Correo</span>
        <input v-model="form.correo" type="email" maxlength="100" />
      </label>
      <label class="field">
        <span>Estado</span>
        <select v-model="form.estado" required>
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
      </label>
    </form>
    <template #footer>
      <AppButton variant="secondary" :disabled="submitting" @click="emit('cancel')">Cancelar</AppButton>
      <AppButton type="submit" form="empresa-form" :disabled="submitting">
        {{ submitting ? 'Guardando…' : 'Guardar' }}
      </AppButton>
    </template>
  </AppModal>
</template>

<style scoped>
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.form-error { margin: 0 0 14px; color: #b42318; }
.field { display: grid; gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.field--wide { grid-column: 1 / -1; }
.field input, .field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
.field input:focus, .field select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
@media (max-width: 520px) { .form-grid { grid-template-columns: 1fr; } .field--wide { grid-column: auto; } }
</style>
