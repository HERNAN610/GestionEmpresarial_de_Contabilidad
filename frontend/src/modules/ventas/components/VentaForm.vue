<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import DetalleVenta from './DetalleVenta.vue'
</script>
<template><form class="form" @submit.prevent><AppInput label="Cliente" placeholder="Selecciona un cliente" /><AppInput label="Fecha" type="date" /><DetalleVenta /><AppButton type="submit">Guardar venta</AppButton></form></template>
<style scoped>.form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:end}</style>
