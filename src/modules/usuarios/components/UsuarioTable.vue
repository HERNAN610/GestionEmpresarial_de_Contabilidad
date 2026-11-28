<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'name', label: 'Nombre' }, { key: 'email', label: 'Correo' }, { key: 'role', label: 'Rol' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay usuarios registrados." /></template>
