<script setup>
defineProps({ currentPage: { type: Number, default: 1 }, totalPages: { type: Number, default: 1 } })
defineEmits(['change'])
</script>

<template>
  <nav class="pagination" aria-label="Paginación">
    <button :disabled="currentPage <= 1" @click="$emit('change', currentPage - 1)">Anterior</button>
    <span>Página {{ currentPage }} de {{ totalPages }}</span>
    <button :disabled="currentPage >= totalPages" @click="$emit('change', currentPage + 1)">Siguiente</button>
  </nav>
</template>

<style scoped>
.pagination { display: flex; align-items: center; justify-content: flex-end; gap: 14px; padding-top: 16px; color: var(--color-muted); font-size: .88rem; }
button { border: 1px solid var(--color-border); border-radius: 8px; padding: 7px 10px; background: white; color: var(--color-text); }
button:disabled { opacity: .45; cursor: not-allowed; }
</style>
