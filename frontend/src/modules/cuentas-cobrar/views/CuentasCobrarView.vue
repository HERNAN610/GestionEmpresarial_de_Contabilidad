<script setup>
import { useAuthStore } from '../../../stores/authStore'
import PagoCobrarForm from '../components/PagoCobrarForm.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Cuentas por cobrar</h1><p class="muted">Seguimiento de saldos pendientes de clientes.</p></div><div class="surface-card module-panel"><PagoCobrarForm v-if="authStore.canWriteModule('cuentas_cobrar')" /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{padding:22px}</style>
