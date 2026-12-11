<script setup>
import AppButton from './AppButton.vue'
import AppModal from './AppModal.vue'

defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: 'Detalles' },
  fields: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <AppModal
    :model-value="modelValue"
    :title="title"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <dl class="details-list">
      <div v-for="field in fields" :key="field.label" class="details-list__item">
        <dt>{{ field.label }}</dt>
        <dd :class="{ 'details-list__value--multiline': field.multiline }">
          {{ field.value === null || field.value === undefined || field.value === '' ? '—' : field.value }}
        </dd>
      </div>
    </dl>
    <template #footer>
      <AppButton variant="secondary" @click="emit('update:modelValue', false)">Cerrar</AppButton>
    </template>
  </AppModal>
</template>

<style scoped>
.details-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; margin: 0; }
.details-list__item { min-width: 0; }
.details-list__item dt { margin-bottom: 5px; color: var(--color-muted); font-size: .78rem; font-weight: 700; }
.details-list__item dd { margin: 0; color: var(--color-text); font-size: .92rem; overflow-wrap: anywhere; }
.details-list__value--multiline { white-space: pre-wrap; }
@media (max-width: 480px) {
  .details-list { grid-template-columns: 1fr; }
}
</style>
