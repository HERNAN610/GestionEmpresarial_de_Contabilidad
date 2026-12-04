<script setup>
import { ref, onMounted } from 'vue'
import CompraForm from '../components/CompraForm.vue'
import AppTable from '../../../components/common/AppTable.vue'
import { listarCompras, crearCompra } from '../services/compraService.js'

const compras = ref([])
// Pendiente: se cargarán cuando existan los endpoints de Proveedores y Productos (Mariana).
const proveedores = ref([])
const productos = ref([])
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const formRef = ref(null)

const columns = [
  { key: 'numero_comprobante', label: 'Comprobante' },
  { key: 'fecha_compra', label: 'Fecha' },
  { key: 'total', label: 'Total' },
  { key: 'estado', label: 'Estado' },
]

async function cargarCompras() {
  cargando.value = true
  error.value = ''
  try {
    compras.value = await listarCompras()
  } catch (e) {
    compras.value = []
    error.value = e.message || 'No se pudieron cargar las compras.'
  } finally {
    cargando.value = false
  }
}

async function guardar(datos) {
  guardando.value = true
  error.value = ''
  try {
    await crearCompra(datos)
    formRef.value?.limpiar()
    await cargarCompras()
  } catch (e) {
    error.value = e.message || 'No se pudo guardar la compra.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarCompras)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Compras</h1>
      <p class="muted">Registro inicial de compras y sus detalles.</p>
    </div>
    <div class="surface-card module-panel">
      <CompraForm ref="formRef" :proveedores="proveedores" :productos="productos" :guardando="guardando" @guardar="guardar" />
      <p v-if="error" class="error">{{ error }}</p>
      <AppTable :columns="columns" :rows="compras" :empty-message="cargando ? 'Cargando...' : 'Aún no hay compras registradas.'" />
    </div>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px }
.module-panel { display: grid; gap: 24px; padding: 22px }
.error { margin: 0; color: #b42318; font-weight: 600 }
</style>