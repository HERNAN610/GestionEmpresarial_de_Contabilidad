<script setup>
defineProps({ variant: { type: String, default: 'neutral' } })
</script>

<template><span class="badge" :class="`badge--${variant}`"><slot /></span></template>

<style scoped>
.badge { display: inline-flex; border-radius: 999px; padding: 4px 9px; font-size: .76rem; font-weight: 650; }
.badge--neutral { color: #526078; background: #eef1f6; }
.badge--success { color: #147a51; background: #e7f7ef; }
.badge--warning { color: #996200; background: #fff4d8; }
.badge--danger { color: #b33434; background: #ffebeb; }
.badge--primary { color: var(--color-primary); background: var(--color-primary-soft); }
</style>
