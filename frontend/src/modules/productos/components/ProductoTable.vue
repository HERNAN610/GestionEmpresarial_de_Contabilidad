<script setup>
import AppTable from '../../../components/common/AppTable.vue'

const emit = defineEmits(['details', 'edit', 'delete', 'retry'])

defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  emptyMessage: { type: String, default: 'Aún no hay productos registrados.' },
  canWrite: { type: Boolean, default: false },
  canDelete: { type: Boolean, default: false },
})

const columns = [
  { key: 'nombre', label: 'Nombre del producto' },
  { key: 'empresa_razon_social', label: 'Empresa' },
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

function statusClass(status) {
  if (status === 'activo') return 'status-badge--active'
  if (status === 'inactivo') return 'status-badge--inactive'
  return 'status-badge--unknown'
}
</script>

<template>
  <div v-if="loading" class="table-message" role="status">Cargando productos…</div>
  <div v-else-if="error" class="table-message table-message--error" role="alert">
    <span>{{ error }}</span>
    <button class="retry-button" type="button" @click="emit('retry')">Reintentar</button>
  </div>
  <AppTable v-else :columns="columns" :rows="rows" :empty-message="emptyMessage">
    <template #cell-precio_venta="{ row }">{{ formatPrice(row.precio_venta) }}</template>
    <template #cell-estado="{ row }">
      <span class="status-badge" :class="statusClass(row.estado)">
        <span class="status-dot" aria-hidden="true"></span>
        {{ statusLabel(row.estado) }}
      </span>
    </template>
    <template #cell-actions="{ row }">
      <div class="action-buttons">
        <button
          class="action-button details-button"
          type="button"
          :aria-label="`Ver detalles de ${row.nombre}`"
          @click="emit('details', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z" />
            <circle cx="12" cy="12" r="2.5" />
          </svg>
          <span>Ver detalles</span>
        </button>
        <button
          v-if="canWrite"
          class="action-button edit-button"
          type="button"
          :aria-label="`Editar ${row.nombre}`"
          @click="emit('edit', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="m15 5 4 4M4 20l4.3-1 10.9-10.9a2.1 2.1 0 0 0-3-3L5.3 16 4 20Z" />
          </svg>
          <span>Editar</span>
        </button>
        <button
          v-if="canDelete"
          class="action-button delete-button"
          type="button"
          :aria-label="`Eliminar ${row.nombre}`"
          @click="emit('delete', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
          </svg>
          <span>Eliminar</span>
        </button>
      </div>
    </template>
  </AppTable>
</template>

<style scoped>
.table-message { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin: 0; padding: 20px 0; color: var(--color-muted); }
.table-message--error { color: #b42318; }
.retry-button { padding: 7px 11px; border: 0; border-radius: 7px; color: var(--color-primary); background: #eef1f6; font: inherit; font-weight: 600; cursor: pointer; }
.action-buttons { display: flex; min-width: 290px; flex-wrap: wrap; align-items: center; gap: 7px; }
.action-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; gap: 6px; padding: 6px 9px; border: 0; border-radius: 7px; font-family: inherit; font-size: .8rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background .2s ease; }
.action-button svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.details-button { color: #344054; background: #f2f4f7; }
.details-button:hover { background: #e4e7ec; }
.edit-button { color: var(--color-primary); background: #eef1f6; }
.edit-button:hover { background: #e3e8f2; }
.delete-button { color: #b42318; background: #fef3f2; }
.delete-button:hover { background: #fee4e2; }
.status-badge { display: inline-flex; align-items: center; gap: 7px; border-radius: 999px; padding: 4px 9px; font-size: .78rem; font-weight: 700; }
.status-badge--active { color: #067647; background: #ecfdf3; }
.status-badge--inactive, .status-badge--unknown { color: #475467; background: #f2f4f7; }
.status-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
</style>
