<script setup>
import Navbar from './Navbar.vue'
import Sidebar from './Sidebar.vue'
</script>

<template>
  <div class="app-shell">
    <Sidebar />
    <div class="app-shell__main"><Navbar /><main class="content"><RouterView /></main></div>
  </div>
</template>

<style scoped>
.app-shell { min-height: 100vh; }
.app-shell__main { min-height: 100vh; margin-left: 250px; }
.content { max-width: 1600px; margin: 0 auto; padding: 30px; }
@media (max-width: 760px) { .app-shell__main { margin-left: 66px; } .content { padding: 22px 16px; } }
</style>
