<script setup>
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import { FileText } from 'lucide-vue-next'
</script>
<template><form class="filters" @submit.prevent><AppInput label="Desde" type="date" /><AppInput label="Hasta" type="date" /><AppButton type="submit"><FileText :size="16" /> Generar informe</AppButton></form></template>
<style scoped>.filters{display:flex;align-items:end;gap:14px;flex-wrap:wrap}.filters :deep(.field){flex:1;min-width:180px}</style>
