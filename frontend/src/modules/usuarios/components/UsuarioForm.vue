<script setup>
import { reactive, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  usuario: { type: Object, default: null },
  roles: { type: Array, default: () => [] },
  submitting: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['cancel', 'submit'])
const form = reactive({
  nombres: '',
  apellidos: '',
  correo: '',
  rol_id: '',
  password: '',
})

watch(
  [() => props.open, () => props.usuario],
  ([open, usuario]) => {
    if (!open) return

    Object.assign(form, {
      nombres: usuario?.nombres ?? '',
      apellidos: usuario?.apellidos ?? '',
      correo: usuario?.correo ?? '',
      rol_id: usuario?.rol_id ?? (props.roles[0]?.rol_id ?? ''),
      password: '',
    })
  },
  { immediate: true },
)

function submit() {
  const payload = {
    nombres: form.nombres.trim(),
    apellidos: form.apellidos.trim() || null,
    correo: form.correo.trim(),
    rol_id: form.rol_id,
  }

  if (form.password !== '') {
    payload.password = form.password
  }

  emit('submit', payload)
}
</script>

<template>
  <AppModal
    :model-value="open"
    :title="usuario ? 'Editar usuario' : 'Registrar usuario'"
    @update:model-value="emit('cancel')"
  >
    <p v-if="error" class="form-error" role="alert">{{ error }}</p>
    <form id="usuario-form" class="form-grid" @submit.prevent="submit">
      <label class="field">
        <span>Nombres</span>
        <input v-model="form.nombres" type="text" maxlength="100" required autocomplete="given-name" />
      </label>
      <label class="field">
        <span>Apellidos</span>
        <input v-model="form.apellidos" type="text" maxlength="100" autocomplete="family-name" />
      </label>
      <label class="field field--wide">
        <span>Correo electrónico</span>
        <input v-model="form.correo" type="email" maxlength="100" required autocomplete="email" />
      </label>
      <label class="field field--wide">
        <span>Rol</span>
        <select v-model="form.rol_id" required>
          <option value="" disabled>Selecciona un rol</option>
          <option v-for="role in roles" :key="role.rol_id" :value="role.rol_id">{{ role.nombre }}</option>
        </select>
      </label>
      <label class="field field--wide">
        <span>{{ usuario ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</span>
        <input
          v-model="form.password"
          type="password"
          minlength="8"
          maxlength="4096"
          :required="!usuario"
          autocomplete="new-password"
        />
        <small v-if="usuario" class="hint">Déjala vacía para conservar la contraseña actual.</small>
      </label>
    </form>
    <template #footer>
      <AppButton variant="secondary" :disabled="submitting" @click="emit('cancel')">Cancelar</AppButton>
      <AppButton type="submit" form="usuario-form" :disabled="submitting">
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
.hint { color: var(--color-muted); font-size: .78rem; font-weight: 500; }
@media (max-width: 520px) { .form-grid { grid-template-columns: 1fr; } .field--wide { grid-column: auto; } }
</style>

