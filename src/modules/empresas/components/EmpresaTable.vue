<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'name', label: 'Empresa' }, { key: 'status', label: 'Estado' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay empresas registradas." /></template>
