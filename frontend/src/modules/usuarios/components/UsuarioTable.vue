<script setup>
import { computed } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppTable from '../../../components/common/AppTable.vue'

const props = defineProps({
  usuarios: { type: Array, default: () => [] },
  canWrite: { type: Boolean, default: false },
  currentUserId: { type: Number, default: null },
  emptyMessage: { type: String, default: 'Aún no hay usuarios registrados.' },
})
const emit = defineEmits(['view', 'edit', 'toggle'])

const columns = [
  { key: 'usuario', label: 'Usuario' },
  { key: 'correo', label: 'Correo electrónico' },
  { key: 'rol', label: 'Rol' },
  { key: 'estado', label: 'Estado' },
]

const rows = computed(() => props.usuarios.map((usuario) => ({
  ...usuario,
  id: usuario.usuario_id,
  usuario: `${usuario.nombres ?? ''} ${usuario.apellidos ?? ''}`.trim() || '—',
})))

function isActive(estado) {
  return String(estado ?? '').trim().toLowerCase() === 'activo'
}
</script>

<template>
  <AppTable
    :columns="columns"
    :rows="rows"
    :empty-message="emptyMessage"
  >
    <template #header><th>Acciones</th></template>
    <template #row="{ row }">
      <td class="actions">
        <AppButton variant="ghost" @click="emit('view', row)">Ver</AppButton>
        <AppButton v-if="canWrite" variant="ghost" @click="emit('edit', row)">Editar</AppButton>
        <AppButton
          v-if="canWrite"
          variant="secondary"
          :disabled="row.id === currentUserId"
          @click="emit('toggle', row)"
        >
          {{ isActive(row.estado) ? 'Desactivar' : 'Activar' }}
        </AppButton>
      </td>
    </template>
  </AppTable>
</template>

<style scoped>
.actions { display: flex; gap: 8px; }
</style>

