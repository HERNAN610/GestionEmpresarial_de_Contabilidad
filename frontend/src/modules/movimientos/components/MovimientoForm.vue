<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
</script>
<template><form class="form" @submit.prevent><AppInput label="Descripción" placeholder="Descripción del movimiento" /><AppInput label="Importe" type="number" placeholder="0.00" /><AppButton type="submit">Agregar movimiento</AppButton></form></template>
<style scoped>.form{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.form :deep(.field){flex:1;min-width:180px}</style>
