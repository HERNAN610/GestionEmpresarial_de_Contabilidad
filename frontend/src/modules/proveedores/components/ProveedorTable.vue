<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'name', label: 'Proveedor' }, { key: 'email', label: 'Correo' }, { key: 'phone', label: 'Teléfono' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay proveedores registrados." /></template>
