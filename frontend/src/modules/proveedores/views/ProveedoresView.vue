<script setup>
import { useAuthStore } from '../../../stores/authStore'
import ProveedorForm from '../components/ProveedorForm.vue'
import ProveedorTable from '../components/ProveedorTable.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Proveedores</h1><p class="muted">Mantén actualizados tus proveedores.</p></div><div class="surface-card module-panel"><ProveedorForm v-if="authStore.canWriteModule('proveedores')" /><ProveedorTable /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
