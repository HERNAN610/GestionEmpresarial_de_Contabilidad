<script setup>
import { computed } from 'vue'

const props = defineProps({
  currentPage: { type: Number, default: 1 },
  pageSize: { type: Number, default: 10 },
  totalItems: { type: Number, default: 0 },
  pageSizeOptions: { type: Array, default: () => [5, 10, 25, 50] },
})
const emit = defineEmits(['update:currentPage', 'update:pageSize'])

const totalPages = computed(() => Math.max(1, Math.ceil(props.totalItems / props.pageSize)))
const firstItem = computed(() => (
  props.totalItems === 0 ? 0 : (props.currentPage - 1) * props.pageSize + 1
))
const lastItem = computed(() => Math.min(props.currentPage * props.pageSize, props.totalItems))

function changePage(page) {
  if (page >= 1 && page <= totalPages.value) {
    emit('update:currentPage', page)
  }
}

function changePageSize(event) {
  const pageSize = Number(event.target.value)
  if (props.pageSizeOptions.includes(pageSize)) {
    emit('update:pageSize', pageSize)
    emit('update:currentPage', 1)
  }
}
</script>

<template>
  <nav class="pagination" aria-label="Paginación">
    <p class="pagination__summary" aria-live="polite">
      Mostrando {{ firstItem }}–{{ lastItem }} de {{ totalItems }} registros
    </p>
    <label class="pagination__size">
      <span>Registros por página</span>
      <select :value="pageSize" @change="changePageSize">
        <option v-for="size in pageSizeOptions" :key="size" :value="size">{{ size }}</option>
      </select>
    </label>
    <div class="pagination__navigation">
      <button type="button" :disabled="currentPage <= 1" @click="changePage(currentPage - 1)">
        Anterior
      </button>
      <span aria-current="page">Página {{ currentPage }} de {{ totalPages }}</span>
      <button type="button" :disabled="currentPage >= totalPages" @click="changePage(currentPage + 1)">
        Siguiente
      </button>
    </div>
  </nav>
</template>

<style scoped>
.pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; padding-top: 16px; color: var(--color-muted); font-size: .88rem; }
.pagination__summary { margin: 0; }
.pagination__size { display: inline-flex; align-items: center; gap: 8px; }
.pagination__size select { border: 1px solid var(--color-border); border-radius: 8px; padding: 7px 9px; color: var(--color-text); background: white; font: inherit; }
.pagination__navigation { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 10px; }
.pagination__navigation button { border: 1px solid var(--color-border); border-radius: 8px; padding: 7px 10px; background: white; color: var(--color-text); font: inherit; }
.pagination__navigation button:hover:not(:disabled) { border-color: var(--color-primary); color: var(--color-primary); }
.pagination__navigation button:disabled { opacity: .45; cursor: not-allowed; }
@media (max-width: 640px) {
  .pagination { align-items: flex-start; }
  .pagination__summary { flex-basis: 100%; }
  .pagination__navigation { width: 100%; justify-content: space-between; }
}
</style>
