
<script setup>
import AppTable from '../../../components/common/AppTable.vue'

const emit = defineEmits(['edit', 'delete', 'deactivate', 'reactivate'])

defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  canDelete: { type: Boolean, default: false },
  canWrite: { type: Boolean, default: false },
})

const columns = [
  { key: 'name', label: 'Cliente' },
  { key: 'email', label: 'Correo' },
  { key: 'phone', label: 'Teléfono' },
  { key: 'company', label: 'Empresa' },
  { key: 'estado', label: 'Estado' },
]
</script>

<template>
  <p v-if="loading" class="table-message" role="status">
    Cargando clientes…
  </p>

  <p v-else-if="error" class="table-message table-message--error" role="alert">
    {{ error }}
  </p>

  <AppTable
    v-else
    :columns="columns"
    :rows="rows"
    empty-message="Aún no hay clientes registrados."
  >
    <template #cell-estado="{ row }">
      <span
        class="status-badge"
        :class="row.estado === 'activo'
          ? 'status-badge--active'
          : 'status-badge--inactive'"
      >
        <span class="status-dot" aria-hidden="true"></span>
        {{ row.estado === 'activo' ? 'Activo' : 'Inactivo' }}
      </span>
    </template>

    <template #header>
      <th>Acciones</th>
    </template>

    <template #row="{ row }">
      <td>
        <div class="action-buttons">
          <button
            class="edit-button"
            type="button"
            @click="emit('edit', row)"
          >
            Editar
          </button>

          <button
            v-if="canWrite && row.estado === 'activo'"
            class="deactivate-button"
            type="button"
            :aria-label="`Desactivar ${row.name}`"
            @click="emit('deactivate', row)"
          >
            Desactivar
          </button>

          <button
            v-else-if="canWrite && row.estado === 'inactivo'"
            class="reactivate-button"
            type="button"
            :aria-label="`Reactivar ${row.name}`"
            @click="emit('reactivate', row)"
          >
            Reactivar
          </button>

          <button
            v-if="canDelete"
            class="delete-button"
            type="button"
            :aria-label="`Eliminar ${row.name}`"
            @click="emit('delete', row)"
          >
            Eliminar
          </button>
        </div>
      </td>
    </template>
  </AppTable>
</template>

<style scoped>
.table-message {
  margin: 0;
  padding: 20px 0;
  color: var(--color-muted);
}

.table-message--error {
  color: #b42318;
}

.action-buttons {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 7px;
  min-width: 280px;
}

.edit-button,
.deactivate-button,
.reactivate-button,
.delete-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 34px;
  padding: 6px 10px;
  border: 0;
  border-radius: 7px;
  font-family: inherit;
  font-size: 0.82rem;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
  transition: background 0.2s ease;
}

.edit-button {
  color: var(--color-primary);
  background: #eef1f6;
}

.edit-button:hover {
  background: #e3e8f2;
}

.deactivate-button {
  color: #b54708;
  background: #fffaeb;
}

.deactivate-button:hover {
  background: #fef0c7;
}

.reactivate-button {
  color: #067647;
  background: #ecfdf3;
}

.reactivate-button:hover {
  background: #d1fadf;
}

.delete-button {
  color: #b42318;
  background: #fef3f2;
}

.delete-button:hover {
  background: #fee4e2;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 9px;
  border-radius: 999px;
  font-size: 0.82rem;
  font-weight: 600;
}

.status-badge--active {
  color: #067647;
  background: #ecfdf3;
}

.status-badge--inactive {
  color: #475467;
  background: #f2f4f7;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: currentColor;
}
</style>
