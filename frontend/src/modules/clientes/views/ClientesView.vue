<script setup>
import { useAuthStore } from '../../../stores/authStore'
import ClienteForm from '../components/ClienteForm.vue'
import ClienteTable from '../components/ClienteTable.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Clientes</h1><p class="muted">Consulta y administra la información de tus clientes.</p></div><div class="surface-card module-panel"><ClienteForm v-if="authStore.canWriteModule('clientes')" /><ClienteTable /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
