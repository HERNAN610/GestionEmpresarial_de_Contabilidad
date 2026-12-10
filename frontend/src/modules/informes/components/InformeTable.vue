<script setup>
import AppButton from '../../../components/common/AppButton.vue'
import AppTable from '../../../components/common/AppTable.vue'

defineProps({
  columns: { type: Array, default: () => [] },
  rows: { type: Array, default: () => [] },
  emptyMessage: { type: String, default: 'No hay datos para mostrar.' },
  mostrarDetalle: { type: Boolean, default: false },
})

const emit = defineEmits(['ver'])
</script>

<template>
  <AppTable
    :columns="columns"
    :rows="rows"
    :empty-message="emptyMessage"
  >
    <template #header><th v-if="mostrarDetalle">Acciones</th></template>
    <template #row="{ row }">
      <td v-if="mostrarDetalle" class="actions">
        <AppButton variant="ghost" @click="emit('ver', row)">Ver</AppButton>
      </td>
    </template>
  </AppTable>
</template>

<style scoped>
.actions { display: flex; gap: 8px; }
</style>
