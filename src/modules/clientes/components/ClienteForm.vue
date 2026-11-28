<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
</script>
<template><form class="form" @submit.prevent><AppInput label="Nombre del cliente" placeholder="Nombre o razón social" /><AppInput label="Correo" type="email" placeholder="cliente@correo.com" /><AppButton type="submit">Agregar cliente</AppButton></form></template>
<style scoped>.form{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.form :deep(.field){flex:1;min-width:190px}</style>
