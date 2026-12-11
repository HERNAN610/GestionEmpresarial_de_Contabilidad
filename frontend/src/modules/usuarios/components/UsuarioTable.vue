
<script setup>
import { computed } from 'vue'
import AppTable from '../../../components/common/AppTable.vue'

const props = defineProps({
  usuarios: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  emptyMessage: { type: String, default: 'Aún no hay usuarios registrados.' },
  canWrite: { type: Boolean, default: false },
  currentUserId: { type: [Number, String], default: null },
})

const emit = defineEmits([
  'view',
  'edit',
  'toggle',
  'deactivate',
  'reactivate',
  'retry',
])

const columns = [
  { key: 'usuario', label: 'Usuario' },
  { key: 'correo', label: 'Correo electrónico' },
  { key: 'rol', label: 'Rol' },
  { key: 'empresa', label: 'Empresa' },
  { key: 'estado', label: 'Estado' },
  { key: 'actions', label: 'Acciones' },
]

const rows = computed(() => props.usuarios.map((usuario) => ({
  ...usuario,
  id: usuario.usuario_id ?? usuario.id,
  usuario: `${usuario.nombres ?? ''} ${usuario.apellidos ?? ''}`.trim()
    || usuario.name
    || '—',
  correo: usuario.correo ?? usuario.email ?? '—',
  rol: usuario.rol ?? usuario.role ?? usuario.rol_nombre ?? '—',
  empresa: usuario.empresa ?? usuario.company ?? usuario.razon_social ?? '—',
})))

function isActive(estado) {
  return String(estado ?? '').trim().toLowerCase() === 'activo'
}

function isCurrentUser(row) {
  if (props.currentUserId == null || row.id == null) return false
  return String(row.id) === String(props.currentUserId)
}

function toggleStatus(row) {
  if (isCurrentUser(row)) return

  if (isActive(row.estado)) {
    emit('deactivate', row)
    emit('toggle', row)
  } else {
    emit('reactivate', row)
    emit('toggle', row)
  }
}
</script>

<template>
  <div v-if="loading" class="table-message" role="status">
    Cargando usuarios…
  </div>

  <div v-else-if="error" class="table-message table-message--error" role="alert">
    <span>{{ error }}</span>
    <button
      class="retry-button"
      type="button"
      @click="emit('retry')"
    >
      Reintentar
    </button>
  </div>

  <AppTable
    v-else
    :columns="columns"
    :rows="rows"
    :empty-message="emptyMessage"
  >
    <template #cell-estado="{ row }">
      <span
        class="status-badge"
        :class="isActive(row.estado)
          ? 'status-badge--active'
          : 'status-badge--inactive'"
      >
        <span class="status-dot" aria-hidden="true"></span>
        {{ isActive(row.estado) ? 'Activo' : 'Inactivo' }}
      </span>
    </template>

    <template #cell-actions="{ row }">
      <div class="action-buttons">
        <button
          class="action-button details-button"
          type="button"
          :aria-label="`Ver detalles de ${row.usuario}`"
          @click="emit('view', row)"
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
          :aria-label="`Editar ${row.usuario}`"
          @click="emit('edit', row)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="m15 5 4 4M4 20l4.3-1 10.9-10.9a2.1 2.1 0 0 0-3-3L5.3 16 4 20Z" />
          </svg>
          <span>Editar</span>
        </button>

        <button
          v-if="canWrite && !isCurrentUser(row)"
          class="action-button"
          :class="isActive(row.estado)
            ? 'deactivate-button'
            : 'reactivate-button'"
          type="button"
          :aria-label="`${isActive(row.estado) ? 'Desactivar' : 'Reactivar'} ${row.usuario}`"
          @click="toggleStatus(row)"
        >
          <svg v-if="isActive(row.estado)" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M8 12h8" />
          </svg>
          <svg v-else viewBox="0 0 24 24" aria-hidden="true">
            <path d="m5 12 4 4L19 6" />
          </svg>
          <span>{{ isActive(row.estado) ? 'Desactivar' : 'Reactivar' }}</span>
        </button>
      </div>
    </template>
  </AppTable>
</template>

<style scoped>
.table-message {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  margin: 0;
  padding: 20px 0;
  color: var(--color-muted);
}

.table-message--error {
  color: #b42318;
}

.retry-button {
  padding: 7px 11px;
  border: 0;
  border-radius: 7px;
  color: var(--color-primary);
  background: #eef1f6;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.action-buttons {
  display: flex;
  min-width: 290px;
  flex-wrap: wrap;
  align-items: center;
  gap: 7px;
}

.action-button {
  display: inline-flex;
  min-height: 34px;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 6px 9px;
  border: 0;
  border-radius: 7px;
  font-family: inherit;
  font-size: .8rem;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
  transition: background .2s ease;
}

.action-button svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.8;
}

.details-button {
  color: #344054;
  background: #f2f4f7;
}

.details-button:hover {
  background: #e4e7ec;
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

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 9px;
  border-radius: 999px;
  font-size: .82rem;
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
