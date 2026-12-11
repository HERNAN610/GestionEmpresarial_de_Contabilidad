<script setup>
import AppTable from '../../../components/common/AppTable.vue'

const emit = defineEmits(['edit', 'delete', 'retry'])

defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  emptyMessage: { type: String, default: 'Aún no hay productos registrados.' },
  canWrite: { type: Boolean, default: false },
  canDelete: { type: Boolean, default: false },
})

const columns = [
  { key: 'nombre', label: 'Nombre' },
  { key: 'empresa_razon_social', label: 'Empresa' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'precio_compra', label: 'Precio de compra' },
  { key: 'precio_venta', label: 'Precio de venta' },
  { key: 'stock', label: 'Stock' },
  { key: 'estado', label: 'Estado' },
  { key: 'actions', label: 'Acciones' },
]

function formatPrice(value) {
  if (value === null || value === undefined || value === '') return '—'
  const numericValue = Number(value)
  return Number.isFinite(numericValue) ? numericValue.toFixed(2) : String(value)
}

function statusLabel(status) {
  if (status === 'activo') return 'Activo'
  if (status === 'inactivo') return 'Inactivo'
  return 'Sin estado'
}
</script>

<template>
  <div v-if="loading" class="table-state" role="status">Cargando productos…</div>
  <div v-else-if="error" class="table-state table-state--error" role="alert">
    <span>{{ error }}</span>
    <button class="retry-button" type="button" @click="emit('retry')">Reintentar</button>
  </div>
  <AppTable v-else :columns="columns" :rows="rows" :empty-message="emptyMessage">
    <template #cell-descripcion="{ row }">
      <span class="description">{{ row.descripcion || '—' }}</span>
    </template>
    <template #cell-precio_compra="{ row }">{{ formatPrice(row.precio_compra) }}</template>
    <template #cell-precio_venta="{ row }">{{ formatPrice(row.precio_venta) }}</template>
    <template #cell-estado="{ row }">
      <span class="status-badge" :class="`status-badge--${row.estado || 'unknown'}`">
        {{ statusLabel(row.estado) }}
      </span>
    </template>
    <template #cell-actions="{ row }">
      <div class="action-buttons">
        <button
          v-if="canWrite"
          class="edit-button"
          type="button"
          :aria-label="`Editar ${row.nombre}`"
          @click="emit('edit', row)"
        >
          Editar
        </button>
        <button
          v-if="canDelete"
          class="delete-button"
          type="button"
          :aria-label="`Eliminar ${row.nombre}`"
          @click="emit('delete', row)"
        >
          Eliminar
        </button>
      </div>
    </template>
  </AppTable>
</template>

<style scoped>
.table-state { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 18px 0; color: var(--color-muted); }
.table-state--error { color: #b42318; }
.retry-button { padding: 7px 11px; border: 0; border-radius: 7px; color: var(--color-primary); background: #eef1f6; font: inherit; font-weight: 600; cursor: pointer; }
.action-buttons { display: flex; min-width: 154px; flex-wrap: wrap; align-items: center; gap: 7px; }
.edit-button, .delete-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; padding: 6px 10px; border: 0; border-radius: 7px; font-family: inherit; font-size: .82rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background .2s ease; }
.edit-button { color: var(--color-primary); background: #eef1f6; }
.edit-button:hover { background: #e3e8f2; }
.delete-button { color: #b42318; background: #fef3f2; }
.delete-button:hover { background: #fee4e2; }
.status-badge { display: inline-flex; align-items: center; border-radius: 999px; padding: 4px 9px; font-size: .78rem; font-weight: 700; }
.status-badge--activo { color: #067647; background: #ecfdf3; }
.status-badge--inactivo, .status-badge--unknown { color: #475467; background: #f2f4f7; }
.description { display: inline-block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; vertical-align: middle; }
</style>
