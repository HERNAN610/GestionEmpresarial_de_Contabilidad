<script setup>
defineProps({ modelValue: { type: Boolean, default: false }, title: { type: String, default: '' } })
defineEmits(['update:modelValue'])
</script>

<template>
  <Teleport to="body">
    <div v-if="modelValue" class="modal-backdrop" @click.self="$emit('update:modelValue', false)">
      <section class="modal surface-card" role="dialog" aria-modal="true" :aria-label="title">
        <header class="modal__header"><h2>{{ title }}</h2><button aria-label="Cerrar" @click="$emit('update:modelValue', false)">×</button></header>
        <div class="modal__content"><slot /></div>
        <footer v-if="$slots.footer" class="modal__footer"><slot name="footer" /></footer>
      </section>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-backdrop { position: fixed; inset: 0; z-index: 20; display: grid; place-items: center; padding: 20px; background: rgba(15, 25, 45, .45); }
.modal { width: min(560px, 100%); max-height: calc(100vh - 40px); overflow-y: auto; padding: 22px; }
.modal__header, .modal__footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.modal__header h2 { margin: 0; font-size: 1.15rem; }
.modal__header button { border: 0; background: none; font-size: 1.6rem; }
.modal__content { padding: 20px 0; }
.modal__footer { justify-content: flex-end; }
</style>
