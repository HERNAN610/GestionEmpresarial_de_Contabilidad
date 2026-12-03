<script setup>
import { useAuthStore } from '../../../stores/authStore'
import UsuarioForm from '../components/UsuarioForm.vue'
import UsuarioTable from '../components/UsuarioTable.vue'
const authStore = useAuthStore()
</script>
<template><section><div class="page-header"><h1 class="page-heading">Usuarios</h1><p class="muted">Gestiona las cuentas y roles de acceso.</p></div><div class="surface-card module-panel"><UsuarioForm v-if="authStore.canWriteModule('usuarios')" /><UsuarioTable /></div></section></template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
