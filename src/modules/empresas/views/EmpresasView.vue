<script setup>
import EmpresaForm from '../components/EmpresaForm.vue'
import EmpresaTable from '../components/EmpresaTable.vue'
</script>
<template>
  <section><div class="page-header"><div><h1 class="page-heading">Empresas</h1><p class="muted">Administra las empresas registradas en el sistema.</p></div></div><div class="surface-card module-panel"><EmpresaForm /><EmpresaTable /></div></section>
</template>
<style scoped>.page-header{margin-bottom:20px}.module-panel{display:grid;gap:24px;padding:22px}</style>
