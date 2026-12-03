<script setup>
import { useAuthStore } from '../../../stores/authStore'
import ProductoForm from '../components/ProductoForm.vue'
import ProductoTable from '../components/ProductoTable.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Productos</h1><p class="muted">Catálogo de productos y niveles de inventario.</p></div><div class="surface-card module-panel"><ProductoForm v-if="authStore.canWriteModule('productos')" /><ProductoTable /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
