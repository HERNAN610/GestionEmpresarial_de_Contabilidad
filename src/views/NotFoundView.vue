<script setup>
import { RouterLink } from 'vue-router'
</script>
<template><main class="not-found"><span>404</span><h1>Página no encontrada</h1><p>La dirección que buscas no existe o fue movida.</p><RouterLink to="/">Volver al inicio</RouterLink></main></template>
<style scoped>
.not-found{display:grid;min-height:100vh;place-content:center;justify-items:center;padding:24px;text-align:center}.not-found>span{color:var(--color-primary);font-size:4rem;font-weight:800}.not-found h1{margin:0 0 8px}.not-found p{color:var(--color-muted)}.not-found a{margin-top:12px;border-radius:9px;padding:10px 15px;color:#fff;background:var(--color-primary)}
</style>
