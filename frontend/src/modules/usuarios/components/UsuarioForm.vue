<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import { listarEmpresas } from '../../empresas/services/empresaService'

const props = defineProps({
  open: { type: Boolean, default: false },
  usuario: { type: Object, default: null },
  roles: { type: Array, default: () => [] },
  submitting: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['cancel', 'submit'])

const authStore = useAuthStore()
const esAdmin = computed(() => authStore.accessMode === 'full')

const empresas = ref([])
const loadingEmpresas = ref(false)
const errorEmpresas = ref('')

const form = reactive({
  nombres: '',
  apellidos: '',
  correo: '',
  rol_id: '',
  empresa_id: '',
  estado: 'activo',
  password: '',
  password_confirm: '',
})

const rolesDisponibles = computed(() => {
  return props.roles.filter((rol) => {
    return rol.asignable !== false
      || Number(rol.rol_id) === Number(props.usuario?.rol_id)
  })
})

function limpiarFormulario() {
  Object.assign(form, {
    nombres: '',
    apellidos: '',
    correo: '',
    rol_id: '',
    empresa_id: esAdmin.value ? '' : String(authStore.user?.empresa_id ?? ''),
    estado: 'activo',
    password: '',
    password_confirm: '',
  })
}

function cargarDatosUsuario(usuario) {
  Object.assign(form, {
    nombres: usuario?.nombres ?? '',
    apellidos: usuario?.apellidos ?? '',
    correo: usuario?.correo ?? '',
    rol_id: usuario?.rol_id == null ? '' : String(usuario.rol_id),
    empresa_id: usuario?.empresa_id == null
      ? String(authStore.user?.empresa_id ?? '')
      : String(usuario.empresa_id),
    estado: usuario?.estado ?? 'activo',
    password: '',
    password_confirm: '',
  })
}

watch(
  [() => props.open, () => props.usuario],
  ([open, usuario]) => {
    if (!open) return

    if (usuario) {
      cargarDatosUsuario(usuario)
    } else {
      limpiarFormulario()
    }
  },
  { immediate: true },
)

onMounted(async () => {
  if (!esAdmin.value) return

  loadingEmpresas.value = true
  errorEmpresas.value = ''

  try {
    empresas.value = await listarEmpresas()
  } catch (error) {
    errorEmpresas.value = error?.message
      || 'No se pudieron cargar las empresas.'
  } finally {
    loadingEmpresas.value = false
  }
})

function validar() {
  const nombres = form.nombres.trim()
  const apellidos = form.apellidos.trim()
  const correo = form.correo.trim()

  if (!nombres) return 'El nombre del usuario es obligatorio.'
  if (Array.from(nombres).length > 100) {
    return 'El nombre no puede superar 100 caracteres.'
  }

  if (Array.from(apellidos).length > 100) {
    return 'Los apellidos no pueden superar 100 caracteres.'
  }

  if (!correo) return 'El correo es obligatorio.'
  if (Array.from(correo).length > 100) {
    return 'El correo no puede superar 100 caracteres.'
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
    return 'Ingrese un correo electrónico válido.'
  }

  if (!form.rol_id) return 'Seleccione un rol.'

  if (esAdmin.value && !form.empresa_id) {
    return 'Seleccione una empresa.'
  }

  if (!['activo', 'inactivo'].includes(form.estado)) {
    return 'Seleccione un estado válido.'
  }

  if (!props.usuario && !form.password) {
    return 'La contraseña es obligatoria.'
  }

  if (form.password) {
    if (form.password.length < 8 || form.password.length > 4096) {
      return 'La contraseña debe tener entre 8 y 4096 caracteres.'
    }

    if (form.password !== form.password_confirm) {
      return 'La confirmación de la contraseña no coincide.'
    }
  }

  return ''
}

function submit() {
  if (props.submitting) return

  const errorValidacion = validar()
  if (errorValidacion) {
    emit('submit', null, errorValidacion)
    return
  }

  const payload = {
    nombres: form.nombres.trim(),
    apellidos: form.apellidos.trim() || null,
    correo: form.correo.trim(),
    rol_id: Number(form.rol_id),
    estado: form.estado,
  }

  if (esAdmin.value) {
    payload.empresa_id = Number(form.empresa_id)
  }

  if (form.password) {
    payload.password = form.password
  }

  emit('submit', payload)
}

function cancelar() {
  if (props.submitting) return
  emit('cancel')
}
</script>

<template>
  <AppModal :model-value="open" :title="usuario ? 'Editar usuario' : 'Agregar usuario'"
    @update:model-value="(visible) => !visible && cancelar()">
    <form id="usuario-form" class="form" novalidate @submit.prevent="submit">
      <label class="field">
        <span class="field__label">Nombres *</span>
        <input v-model="form.nombres" type="text" maxlength="100" required autocomplete="given-name"
          :disabled="submitting" />
      </label>

      <label class="field">
        <span class="field__label">Apellidos</span>
        <input v-model="form.apellidos" type="text" maxlength="100" autocomplete="family-name" :disabled="submitting" />
      </label>

      <label class="field field--wide">
        <span class="field__label">Correo electrónico *</span>
        <input v-model="form.correo" type="email" maxlength="100" required autocomplete="email"
          :disabled="submitting" />
      </label>

      <label class="field">
        <span class="field__label">Rol *</span>
        <select v-model="form.rol_id" required :disabled="submitting || roles.length === 0">
          <option value="" disabled>Seleccione un rol</option>
          <option v-for="rol in rolesDisponibles" :key="rol.rol_id" :value="String(rol.rol_id)">
            {{ rol.nombre }}
          </option>
        </select>
      </label>

      <label v-if="esAdmin" class="field">
        <span class="field__label">Empresa *</span>
        <select v-model="form.empresa_id" required :disabled="submitting || loadingEmpresas || !!errorEmpresas">
          <option value="" disabled>Seleccione una empresa</option>
          <option v-for="empresa in empresas" :key="empresa.empresa_id" :value="String(empresa.empresa_id)">
            {{ empresa.razon_social }}
          </option>
        </select>
      </label>

      <label class="field">
        <span class="field__label">Estado *</span>
        <select v-model="form.estado" :disabled="submitting">
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
        </select>
      </label>

      <label class="field">
        <span class="field__label">
          {{ usuario ? 'Nueva contraseña' : 'Contraseña *' }}
        </span>
        <input v-model="form.password" type="password" minlength="8" maxlength="4096" autocomplete="new-password"
          :required="!usuario" :disabled="submitting" />
      </label>

      <label class="field">
        <span class="field__label">
          {{ usuario ? 'Confirmar nueva contraseña' : 'Confirmar contraseña *' }}
        </span>
        <input v-model="form.password_confirm" type="password" autocomplete="new-password" :required="!usuario"
          :disabled="submitting" />
      </label>

      <p v-if="usuario" class="form-message form-message--hint">
        Deje los campos de contraseña vacíos para conservar la contraseña actual.
      </p>

      <p v-if="loadingEmpresas" class="form-message" role="status">
        Cargando empresas…
      </p>

      <p v-if="errorEmpresas" class="form-message form-message--error" role="alert">
        {{ errorEmpresas }}
      </p>

      <p v-if="error" class="form-message form-message--error" role="alert">
        {{ error }}
      </p>

      <div class="form-actions">
        <AppButton type="button" variant="secondary" :disabled="submitting" @click="cancelar">
          Cancelar
        </AppButton>

        <AppButton type="submit" :disabled="submitting || loadingEmpresas || !!errorEmpresas">
          {{ submitting ? 'Guardando…' : 'Guardar usuario' }}
        </AppButton>
      </div>
    </form>
  </AppModal>
</template>

<style scoped>
.form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: end;
  gap: 14px;
}

.field {
  display: grid;
  min-width: 0;
  gap: 7px;
  color: var(--color-text);
}

.field--wide {
  grid-column: 1 / -1;
}

.field__label {
  font-size: .88rem;
  font-weight: 600;
}

.field input,
.field select {
  width: 100%;
  min-width: 0;
  border: 1px solid var(--color-border);
  border-radius: 9px;
  padding: 11px 12px;
  color: inherit;
  background: #fff;
  outline: none;
  font: inherit;
}

.field input:focus,
.field select:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(36, 87, 214, .1);
}

.field input:disabled,
.field select:disabled {
  cursor: not-allowed;
  opacity: .65;
}

.form-message {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--color-muted);
  font-size: .9rem;
}

.form-message--error {
  color: #b42318;
}

.form-message--hint {
  font-size: .84rem;
}

.form-actions {
  grid-column: 1 / -1;
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
}

@media (max-width: 560px) {
  .form {
    grid-template-columns: 1fr;
  }

  .field--wide {
    grid-column: auto;
  }
}
</style>
