<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '' },
  size: { type: String, default: 'default' },
})
defineEmits(['update:modelValue'])
</script>

<template>
  <Teleport to="body">
    <div v-if="modelValue" class="modal-backdrop" @click.self="$emit('update:modelValue', false)">
      <section
        class="modal surface-card"
        :class="{ 'modal--wide': size === 'wide' }"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
      >
        <header class="modal__header"><h2>{{ title }}</h2><button aria-label="Cerrar" @click="$emit('update:modelValue', false)">×</button></header>
        <div class="modal__content"><slot /></div>
        <footer v-if="$slots.footer" class="modal__footer"><slot name="footer" /></footer>
      </section>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-backdrop { position: fixed; inset: 0; z-index: 20; display: grid; place-items: center; padding: 20px; background: rgba(15, 25, 45, .45); }
.modal { display: flex; width: min(560px, calc(100vw - 40px)); max-height: calc(100vh - 40px); flex-direction: column; padding: 22px; }
.modal--wide { width: min(1120px, calc(100vw - 40px)); }
.modal__header, .modal__footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.modal__header h2 { margin: 0; font-size: 1.15rem; }
.modal__header button { border: 0; background: none; font-size: 1.6rem; }
.modal__content { min-height: 0; overflow-y: auto; padding: 20px 0; }
.modal__footer { justify-content: flex-end; }
@media (max-width: 700px) {
  .modal-backdrop { padding: 10px; }
  .modal, .modal--wide { width: calc(100vw - 20px); max-height: calc(100vh - 20px); padding: 16px; }
}
</style>
