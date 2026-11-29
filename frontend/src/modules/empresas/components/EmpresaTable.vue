<script setup>
import { computed } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppTable from '../../../components/common/AppTable.vue'

const props = defineProps({
  empresas: { type: Array, default: () => [] },
})
const emit = defineEmits(['edit', 'delete'])

const columns = [
  { key: 'razon_social', label: 'Razón social' },
  { key: 'ruc', label: 'RUC' },
  { key: 'direccion', label: 'Dirección' },
  { key: 'telefono', label: 'Teléfono' },
  { key: 'correo', label: 'Correo' },
  { key: 'fecha_registro', label: 'Fecha de registro' },
  { key: 'estado', label: 'Estado' },
]
const rows = computed(() => props.empresas.map((empresa) => ({ ...empresa, id: empresa.empresa_id })))
</script>

<template>
  <AppTable
    :columns="columns"
    :rows="rows"
    empty-message="Aún no hay empresas registradas."
  >
    <template #header><th>Acciones</th></template>
    <template #row="{ row }">
      <td class="actions">
        <AppButton variant="ghost" @click="emit('edit', row)">Editar</AppButton>
        <AppButton variant="secondary" @click="emit('delete', row)">Eliminar</AppButton>
      </td>
    </template>
  </AppTable>
</template>

<style scoped>
.actions { display: flex; gap: 8px; }
</style>
