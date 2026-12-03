<script setup>
import { useAuthStore } from '../../../stores/authStore'
import CompraForm from '../components/CompraForm.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Compras</h1><p class="muted">Registro inicial de compras y sus detalles.</p></div><div class="surface-card module-panel"><CompraForm v-if="authStore.canWriteModule('compras')" /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{padding:22px}</style>
