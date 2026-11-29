<script setup>
import AppInput from '../../../components/common/AppInput.vue'
</script>
<template><div class="detail"><strong>Detalle de venta</strong><AppInput label="Producto" placeholder="Selecciona un producto" /><AppInput label="Cantidad" type="number" placeholder="0" /><AppInput label="Precio unitario" type="number" placeholder="0.00" /></div></template>
<style scoped>.detail{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;border:1px solid var(--color-border);border-radius:10px;padding:16px}.detail strong{grid-column:1/-1}</style>
