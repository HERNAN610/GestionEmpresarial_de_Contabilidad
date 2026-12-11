<script setup>
defineProps({
  columns: { type: Array, default: () => [] },
  rows: { type: Array, default: () => [] },
  emptyMessage: { type: String, default: 'No hay registros para mostrar.' },
})
</script>

<template>
  <div class="table-wrap">
    <table>
      <thead><tr><th v-for="column in columns" :key="column.key">{{ column.label }}</th><slot name="header" /></tr></thead>
      <tbody>
        <tr v-for="(row, index) in rows" :key="row.id ?? index">
          <td v-for="column in columns" :key="column.key">
            <slot :name="`cell-${column.key}`" :row="row" :column="column">
              {{ row[column.key] ?? '—' }}
            </slot>
          </td>
          <slot name="row" :row="row" />
        </tr>
        <tr v-if="rows.length === 0"><td class="empty" :colspan="Math.max(columns.length + ($slots.header ? 1 : 0), 1)">{{ emptyMessage }}</td></tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.table-wrap { overflow-x: auto; border: 1px solid var(--color-border); border-radius: 12px; background: white; }
table { width: 100%; border-collapse: collapse; text-align: left; }
.table-wrap :deep(th),
.table-wrap :deep(td) { padding: 13px 15px; border-bottom: 1px solid var(--color-border); white-space: nowrap; }
.table-wrap :deep(th) { color: var(--color-muted); background: #fafbfe; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
.table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.table-wrap :deep(td.empty) { padding: 28px; color: var(--color-muted); text-align: center; }
</style>
