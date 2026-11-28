<script setup>
import AppTable from '../../../components/common/AppTable.vue'
const columns = [{ key: 'name', label: 'Producto' }, { key: 'price', label: 'Precio' }, { key: 'stock', label: 'Existencias' }]
</script>
<template><AppTable :columns="columns" :rows="[]" empty-message="Aún no hay productos registrados." /></template>
