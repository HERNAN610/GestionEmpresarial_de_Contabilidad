<script setup>
import { computed } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppTable from '../../../components/common/AppTable.vue'

const props = defineProps({
  empresas: { type: Array, default: () => [] },
  canWrite: { type: Boolean, default: false },
  emptyMessage: { type: String, default: 'Aún no hay empresas registradas.' },
})
const emit = defineEmits(['edit', 'delete', 'view'])

const columns = [
  { key: 'razon_social', label: 'Razón social' },
  { key: 'ruc', label: 'RUC' },
  { key: 'correo', label: 'Correo' },
  { key: 'direccion', label: 'Dirección' },
  { key: 'estado', label: 'Estado' },
]
const rows = computed(() => props.empresas.map((empresa) => ({ ...empresa, id: empresa.empresa_id })))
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
        <AppButton v-if="canWrite" variant="secondary" @click="emit('delete', row)">Eliminar</AppButton>
      </td>
    </template>
  </AppTable>
</template>

<style scoped>
.actions { display: flex; gap: 8px; }
</style>
