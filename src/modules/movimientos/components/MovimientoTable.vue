<script setup>
import AppTable from '../../../components/common/AppTable.vue'

defineProps({
  movimientos: { type: Array, default: () => [] },
  mensajeVacio: { type: String, default: 'Aún no hay movimientos registrados.' },
})

const columns = [
  { key: 'fecha', label: 'Fecha' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'tipo', label: 'Tipo' },
  { key: 'categoria_id', label: 'Categoría' },
  { key: 'monto', label: 'Monto' },
  { key: 'metodo_pago', label: 'Método de pago' },
]
</script>

<template>
  <AppTable :columns="columns" :rows="movimientos" :empty-message="mensajeVacio" />
</template>