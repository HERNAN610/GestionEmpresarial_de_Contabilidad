<script setup>
defineProps({ title: { type: String, required: true }, value: { type: String, required: true }, change: { type: String, default: '' }, tone: { type: String, default: 'blue' } })
</script>

<template>
  <article class="stat-card surface-card">
    <div class="stat-card__top"><span>{{ title }}</span><span class="stat-card__icon" :class="`tone--${tone}`"><slot name="icon" /></span></div>
    <strong>{{ value }}</strong><small v-if="change">{{ change }}</small>
  </article>
</template>

<style scoped>
.stat-card { display: grid; gap: 14px; padding: 19px; }
.stat-card__top { display: flex; align-items: center; justify-content: space-between; color: var(--color-muted); font-size: .85rem; }
.stat-card__icon { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 10px; }
.stat-card > strong { font-size: 1.55rem; letter-spacing: -.04em; }
.stat-card small { color: #179364; font-size: .78rem; }
.tone--blue { color: #2457d6; background: #edf2ff; } .tone--green { color: #16835d; background: #e8f7ef; } .tone--orange { color: #d58422; background: #fff3e3; } .tone--purple { color: #8052c4; background: #f3edff; }
</style>
