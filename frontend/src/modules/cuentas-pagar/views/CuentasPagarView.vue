<script setup>
import { useAuthStore } from '../../../stores/authStore'
import PagoPagarForm from '../components/PagoPagarForm.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Cuentas por pagar</h1><p class="muted">Seguimiento de saldos pendientes con proveedores.</p></div><div class="surface-card module-panel"><PagoPagarForm v-if="authStore.canWriteModule('cuentas_pagar')" /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{padding:22px}</style>
