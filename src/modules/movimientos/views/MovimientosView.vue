<script setup>
import { ref, onMounted } from 'vue'
import MovimientoForm from '../components/MovimientoForm.vue'
import MovimientoTable from '../components/MovimientoTable.vue'
import { listarMovimientos, crearMovimiento } from '../services/movimientoService.js'

const movimientos = ref([])
const categorias = ref([]) // Pendiente: se cargará cuando el coordinador defina el endpoint de categorías.
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const formRef = ref(null)

async function cargarMovimientos() {
  cargando.value = true
  error.value = ''
  try {
    movimientos.value = await listarMovimientos()
  } catch (e) {
    movimientos.value = []
    error.value = e.message || 'No se pudieron cargar los movimientos.'
  } finally {
    cargando.value = false
  }
}

async function guardar(datos) {
  guardando.value = true
  error.value = ''
  try {
    await crearMovimiento(datos)
    formRef.value?.limpiar()
    await cargarMovimientos()
  } catch (e) {
    error.value = e.message || 'No se pudo guardar el movimiento.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarMovimientos)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Movimientos</h1>
      <p class="muted">Registro de ingresos y egresos del negocio.</p>
    </div>
    <div class="surface-card module-panel">
      <MovimientoForm ref="formRef" :categorias="categorias" :guardando="guardando" @guardar="guardar" />
      <p v-if="error" class="error">{{ error }}</p>
      <MovimientoTable :movimientos="movimientos" :mensaje-vacio="cargando ? 'Cargando...' : 'Aún no hay movimientos registrados.'" />
    </div>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px }
.module-panel { display: grid; gap: 24px; padding: 22px }
.error { margin: 0; color: #b42318; font-weight: 600 }
</style>