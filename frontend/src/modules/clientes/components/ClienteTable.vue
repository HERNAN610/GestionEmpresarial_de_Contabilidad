<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'name', label: 'Cliente' }, { key: 'email', label: 'Correo' }, { key: 'phone', label: 'Teléfono' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay clientes registrados." /></template>
