<script setup>
defineProps({
  variant: { type: String, default: 'primary' },
  type: { type: String, default: 'button' },
  disabled: { type: Boolean, default: false },
})
</script>

<template>
  <button class="app-button" :class="`app-button--${variant}`" :type="type" :disabled="disabled">
    <slot />
  </button>
</template>

<style scoped>
.app-button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; border-radius: 9px; padding: 10px 15px; font-weight: 600; transition: background .2s, transform .2s; }
.app-button:active { transform: translateY(1px); }
.app-button:disabled { cursor: not-allowed; opacity: .55; }
.app-button--primary { color: white; background: var(--color-primary); }
.app-button--primary:hover:not(:disabled) { background: var(--color-primary-dark); }
.app-button--secondary { color: var(--color-text); background: #eef1f6; }
.app-button--ghost { color: var(--color-primary); background: transparent; }
</style>
