<script setup>
import { useAuthStore } from '../../../stores/authStore'
import MovimientoForm from '../components/MovimientoForm.vue'
import MovimientoTable from '../components/MovimientoTable.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Movimientos</h1><p class="muted">Registro de ingresos y egresos del negocio.</p></div><div class="surface-card module-panel"><MovimientoForm v-if="authStore.canWriteModule('movimientos')" /><MovimientoTable /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
