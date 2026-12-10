<script setup>
import AppBadge from '../../../components/common/AppBadge.vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'

defineProps({
  open: { type: Boolean, default: false },
  empresa: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['close'])

function estadoVariant(estado) {
  return String(estado ?? '').trim().toLowerCase() === 'activo' ? 'success' : 'neutral'
}
</script>

<template>
  <AppModal
    :model-value="open"
    title="Detalle de empresa"
    @update:model-value="emit('close')"
  >
    <p v-if="loading" class="muted" role="status">Cargando detalle…</p>
    <p v-else-if="error" class="form-error" role="alert">{{ error }}</p>
    <dl v-else-if="empresa" class="detail-grid">
      <div class="detail-field detail-field--wide">
        <dt>Razón social</dt>
        <dd>{{ empresa.razon_social || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>RUC</dt>
        <dd>{{ empresa.ruc || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Fecha de registro</dt>
        <dd>{{ empresa.fecha_registro || '—' }}</dd>
      </div>
      <div class="detail-field detail-field--wide">
        <dt>Dirección</dt>
        <dd>{{ empresa.direccion || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Teléfono</dt>
        <dd>{{ empresa.telefono || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Correo</dt>
        <dd>{{ empresa.correo || '—' }}</dd>
      </div>
      <div class="detail-field">
        <dt>Estado</dt>
        <dd><AppBadge :variant="estadoVariant(empresa.estado)">{{ empresa.estado || '—' }}</AppBadge></dd>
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
