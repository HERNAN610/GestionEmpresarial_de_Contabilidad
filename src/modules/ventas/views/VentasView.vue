<script setup>
import { ref, onMounted } from 'vue'
import VentaForm from '../components/VentaForm.vue'
import AppTable from '../../../components/common/AppTable.vue'
import { listarVentas, crearVenta } from '../services/ventaService.js'

const ventas = ref([])
// Pendiente: se cargarán cuando existan los endpoints de Clientes y Productos (Mariana).
const clientes = ref([])
const productos = ref([])
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const formRef = ref(null)

const columns = [
  { key: 'numero_comprobante', label: 'Comprobante' },
  { key: 'fecha_venta', label: 'Fecha' },
  { key: 'total', label: 'Total' },
  { key: 'estado', label: 'Estado' },
]

async function cargarVentas() {
  cargando.value = true
  error.value = ''
  try {
    ventas.value = await listarVentas()
  } catch (e) {
    ventas.value = []
    error.value = e.message || 'No se pudieron cargar las ventas.'
  } finally {
    cargando.value = false
  }
}

async function guardar(datos) {
  guardando.value = true
  error.value = ''
  try {
    await crearVenta(datos)
    formRef.value?.limpiar()
    await cargarVentas()
  } catch (e) {
    error.value = e.message || 'No se pudo guardar la venta.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarVentas)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Ventas</h1>
      <p class="muted">Registro inicial de ventas y sus detalles.</p>
    </div>
    <div class="surface-card module-panel">
      <VentaForm ref="formRef" :clientes="clientes" :productos="productos" :guardando="guardando" @guardar="guardar" />
      <p v-if="error" class="error">{{ error }}</p>
      <AppTable :columns="columns" :rows="ventas" :empty-message="cargando ? 'Cargando...' : 'Aún no hay ventas registradas.'" />
    </div>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px }
.module-panel { display: grid; gap: 24px; padding: 22px }
.error { margin: 0; color: #b42318; font-weight: 600 }
</style>