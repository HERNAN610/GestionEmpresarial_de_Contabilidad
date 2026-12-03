<script setup>
import { useAuthStore } from '../../../stores/authStore'
import VentaForm from '../components/VentaForm.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Ventas</h1><p class="muted">Registro inicial de ventas y sus detalles.</p></div><div class="surface-card module-panel"><VentaForm v-if="authStore.canWriteModule('ventas')" /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{padding:22px}</style>
