<script setup>
defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  name: { type: String, default: undefined },
})
defineEmits(['update:modelValue'])
</script>

<template>
  <label class="field">
    <span v-if="label" class="field__label">{{ label }}</span>
    <input :name="name" :type="type" :value="modelValue" :placeholder="placeholder" @input="$emit('update:modelValue', $event.target.value)" />
  </label>
</template>

<style scoped>
.field { display: grid; gap: 7px; color: var(--color-text); }
.field__label { font-size: .88rem; font-weight: 600; }
input { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
</style>
