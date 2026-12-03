<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import DetalleCompra from './DetalleCompra.vue'
</script>
<template><form class="form" @submit.prevent><AppInput label="Proveedor" placeholder="Selecciona un proveedor" /><AppInput label="Fecha" type="date" /><DetalleCompra /><AppButton type="submit">Guardar compra</AppButton></form></template>
<style scoped>.form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:end}</style>
