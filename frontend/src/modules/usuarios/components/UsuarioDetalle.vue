<script setup>
import { computed } from 'vue'
import AppBadge from '../../../components/common/AppBadge.vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  usuario: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['close'])

const nombreCompleto = computed(() => (
  `${props.usuario?.nombres ?? ''} ${props.usuario?.apellidos ?? ''}`.trim() || '—'
))

function estadoVariant(estado) {
  return String(estado ?? '').trim().toLowerCase() === 'activo' ? 'success' : 'neutral'
}
</script>

<template>
  <AppModal
    :model-value="open"
    title="Detalle de usuario"
    @update:model-value="emit('close')"
  >
    <p v-if="loading" class="muted" role="status">Cargando detalle…</p>
    <p v-else-if="error" class="form-error" role="alert">{{ error }}</p>
    <dl v-else-if="usuario" class="detail-grid">
      <div class="detail-field detail-field--wide">
        <dt>Usuario</dt>
        <dd>{{ nombreCompleto }}</dd>
      </div>
      <div class="detail-field detail-field--wide">
        <dt>Correo electrónico</dt>
        <dd>{{ usuario.correo || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Rol</dt>
        <dd>{{ usuario.rol || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Estado</dt>
        <dd><AppBadge :variant="estadoVariant(usuario.estado)">{{ usuario.estado || '—' }}</AppBadge></dd>
      </div>
      <div class="detail-field detail-field--wide">
        <dt>Fecha de registro</dt>
        <dd>{{ usuario.fecha_registro || '—' }}</dd>
      </div>
    </dl>
    <p v-else class="muted">No hay información para mostrar.</p>
    <template #footer>
      <AppButton variant="secondary" @click="emit('close')">Cerrar</AppButton>
    </template>
  </AppModal>
</template>

<style scoped>
.detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 0; }
.detail-field { display: grid; gap: 5px; }
.detail-field--wide { grid-column: 1 / -1; }
.detail-field dt { color: var(--color-muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.detail-field dd { margin: 0; color: var(--color-text); font-size: .92rem; overflow-wrap: anywhere; }
.muted { margin: 0; color: var(--color-muted); }
.form-error { margin: 0; color: #b42318; }
@media (max-width: 520px) { .detail-grid { grid-template-columns: 1fr; } .detail-field--wide { grid-column: auto; } }
</style>
