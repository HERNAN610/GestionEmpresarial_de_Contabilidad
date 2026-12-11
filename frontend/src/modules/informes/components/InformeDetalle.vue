<script setup>
import AppButton from '../../../components/common/AppButton.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppTable from '../../../components/common/AppTable.vue'

defineProps({
  open: { type: Boolean, default: false },
  titulo: { type: String, default: 'Detalle' },
  campos: { type: Array, default: () => [] },
  lineas: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['close'])

const columnasLineas = [
  { key: 'producto', label: 'Producto' },
  { key: 'cantidad', label: 'Cantidad' },
  { key: 'precio_unitario', label: 'Precio unitario' },
  { key: 'subtotal', label: 'Subtotal' },
]
</script>

<template>
  <AppModal
    :model-value="open"
    :title="titulo"
    @update:model-value="emit('close')"
  >
    <p v-if="loading" class="muted" role="status">Cargando detalle…</p>
    <p v-else-if="error" class="form-error" role="alert">{{ error }}</p>
    <template v-else>
      <dl class="detail-grid">
        <div
          v-for="campo in campos"
          :key="campo.label"
          class="detail-field"
          :class="{ 'detail-field--wide': campo.wide }"
        >
          <dt>{{ campo.label }}</dt>
          <dd>{{ campo.value }}</dd>
        </div>
      </dl>
      <h3 class="detail-subtitle">Productos</h3>
      <AppTable
        :columns="columnasLineas"
        :rows="lineas"
        empty-message="Sin líneas de detalle."
      />
    </template>
    <template #footer>
      <AppButton variant="secondary" @click="emit('close')">Cerrar</AppButton>
    </template>
  </AppModal>
</template>

<style scoped>
.detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0 0 18px; }
.detail-field { display: grid; gap: 5px; }
.detail-field--wide { grid-column: 1 / -1; }
.detail-field dt { color: var(--color-muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.detail-field dd { margin: 0; color: var(--color-text); font-size: .92rem; overflow-wrap: anywhere; }
.detail-subtitle { margin: 0 0 10px; font-size: .95rem; }
.muted { margin: 0; color: var(--color-muted); }
.form-error { margin: 0; color: #b42318; }
@media (max-width: 520px) { .detail-grid { grid-template-columns: 1fr; } .detail-field--wide { grid-column: auto; } }
</style>
