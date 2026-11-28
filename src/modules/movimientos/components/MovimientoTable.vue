<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'date', label: 'Fecha' }, { key: 'description', label: 'Descripción' }, { key: 'amount', label: 'Importe' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay movimientos registrados." /></template>
