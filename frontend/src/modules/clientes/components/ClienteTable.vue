<script setup>
import AppTable from '../../../components/common/AppTable.vue'

const emit = defineEmits(['edit', 'delete', 'deactivate', 'reactivate', 'retry'])

defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  emptyMessage: { type: String, default: 'Aún no hay clientes registrados.' },
  canDelete: { type: Boolean, default: false },
  canWrite: { type: Boolean, default: false },
})

const columns = [
  { key: 'name', label: 'Cliente' },
  { key: 'email', label: 'Correo' },
  { key: 'phone', label: 'Teléfono' },
  { key: 'company', label: 'Empresa' },
  { key: 'estado', label: 'Estado' },
  { key: 'actions', label: 'Acciones' },
]
</script>

<template>
  <div v-if="loading" class="table-message" role="status">Cargando clientes…</div>
  <div v-else-if="error" class="table-message table-message--error" role="alert">
    <span>{{ error }}</span>
    <button class="retry-button" type="button" @click="emit('retry')">Reintentar</button>
  </div>
  <AppTable v-else :columns="columns" :rows="rows" :empty-message="emptyMessage">
    <template #cell-estado="{ row }">
      <span
        class="status-badge"
        :class="row.estado === 'activo' ? 'status-badge--active' : 'status-badge--inactive'"
      >
        <span class="status-dot" aria-hidden="true"></span>
        {{ row.estado === 'activo' ? 'Activo' : 'Inactivo' }}
      </span>
    </template>
    <template #cell-actions="{ row }">
      <div class="action-buttons">
        <button
          v-if="canWrite"
          class="action-button edit-button"
          type="button"
          :aria-label="`Editar ${row.name}`"
          @click="emit('edit', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="m15 5 4 4M4 20l4.3-1 10.9-10.9a2.1 2.1 0 0 0-3-3L5.3 16 4 20Z" />
          </svg>
          <span>Editar</span>
        </button>
        <button
          v-if="canWrite && row.estado === 'activo'"
          class="action-button deactivate-button"
          type="button"
          :aria-label="`Desactivar ${row.name}`"
          @click="emit('deactivate', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M8 12h8" />
          </svg>
          <span>Desactivar</span>
        </button>
        <button
          v-else-if="canWrite && row.estado === 'inactivo'"
          class="action-button reactivate-button"
          type="button"
          :aria-label="`Reactivar ${row.name}`"
          @click="emit('reactivate', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="m5 12 4 4L19 6" />
          </svg>
          <span>Reactivar</span>
        </button>
        <button
          v-if="canDelete"
          class="action-button delete-button"
          type="button"
          :aria-label="`Eliminar ${row.name}`"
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
.edit-button { color: var(--color-primary); background: #eef1f6; }
.edit-button:hover { background: #e3e8f2; }
.deactivate-button { color: #b54708; background: #fffaeb; }
.deactivate-button:hover { background: #fef0c7; }
.reactivate-button { color: #067647; background: #ecfdf3; }
.reactivate-button:hover { background: #d1fadf; }
.delete-button { color: #b42318; background: #fef3f2; }
.delete-button:hover { background: #fee4e2; }
.status-badge { display: inline-flex; align-items: center; gap: 7px; padding: 5px 9px; border-radius: 999px; font-size: .82rem; font-weight: 600; }
.status-badge--active { color: #067647; background: #ecfdf3; }
.status-badge--inactive { color: #475467; background: #f2f4f7; }
.status-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
</style>
