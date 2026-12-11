<script setup>
import AppTable from '../../../components/common/AppTable.vue'

const emit = defineEmits(['edit', 'delete'])

defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  emptyMessage: { type: String, default: 'Aún no hay proveedores registrados.' },
  canWrite: { type: Boolean, default: false },
  canDelete: { type: Boolean, default: false },
})

const columns = [
  { key: 'ruc', label: 'RUC' },
  { key: 'razon_social', label: 'Razón social' },
  { key: 'empresa_razon_social', label: 'Empresa' },
  { key: 'telefono', label: 'Teléfono' },
  { key: 'correo', label: 'Correo' },
  { key: 'direccion', label: 'Dirección' },
  { key: 'fecha_registro', label: 'Fecha de registro' },
  { key: 'actions', label: 'Acciones' },
]
</script>

<template>
  <p v-if="loading" class="table-message" role="status">Cargando proveedores…</p>
  <p v-else-if="error" class="table-message table-message--error" role="alert">
    {{ error }}
  </p>
  <AppTable v-else :columns="columns" :rows="rows" :empty-message="emptyMessage">
    <template #cell-actions="{ row }">
      <div class="action-buttons">
        <button
          v-if="canWrite"
          class="edit-button"
          type="button"
          :aria-label="`Editar ${row.razon_social}`"
          @click="emit('edit', row)"
        >
          Editar
        </button>
        <button
          v-if="canDelete"
          class="delete-button"
          type="button"
          :aria-label="`Eliminar ${row.razon_social}`"
          @click="emit('delete', row)"
        >
          Eliminar
        </button>
      </div>
    </template>
  </AppTable>
</template>

<style scoped>
.table-message { margin: 0; padding: 20px 0; color: var(--color-muted); }
.table-message--error { color: #b42318; }
.action-buttons { display: flex; min-width: 154px; flex-wrap: wrap; align-items: center; gap: 7px; }
.edit-button, .delete-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; padding: 6px 10px; border: 0; border-radius: 7px; font-family: inherit; font-size: .82rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background .2s ease; }
.edit-button { color: var(--color-primary); background: #eef1f6; }
.edit-button:hover { background: #e3e8f2; }
.delete-button { color: #b42318; background: #fef3f2; }
.delete-button:hover { background: #fee4e2; }
</style>
