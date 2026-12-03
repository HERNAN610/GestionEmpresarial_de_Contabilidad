<template>
  <main class="access-denied">
    <span>403</span>
    <h1>Acceso denegado</h1>
    <p>No tienes permiso para consultar este módulo.</p>
    <RouterLink :to="{ name: 'dashboard' }">Volver al inicio</RouterLink>
  </main>
</template>

<style scoped>
.access-denied{display:grid;min-height:100vh;place-content:center;justify-items:center;padding:24px;text-align:center}
.access-denied>span{color:var(--color-primary);font-size:4rem;font-weight:800}
.access-denied h1{margin:0 0 8px}
.access-denied p{color:var(--color-muted)}
.access-denied a{margin-top:12px;border-radius:9px;padding:10px 15px;color:#fff;background:var(--color-primary)}
</style>
