<script setup>
import { ref, onMounted } from 'vue'
import PagoPagarForm from '../components/PagoPagarForm.vue'
import AppTable from '../../../components/common/AppTable.vue'
import { listarCuentasPorPagar, registrarPagoPagar } from '../services/cuentaPagarService.js'

const cuentas = ref([])
const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const formRef = ref(null)

// Solo campos reales de cuentas_por_pagar. Proveedor, total y saldo quedan pendientes
// hasta que el coordinador defina el contrato de respuesta.
const columns = [
  { key: 'cuenta_pagar_id', label: 'Cuenta' },
  { key: 'compra_id', label: 'Compra' },
  { key: 'fecha_emision', label: 'Emisión' },
  { key: 'fecha_vencimiento', label: 'Vencimiento' },
  { key: 'estado', label: 'Estado' },
]

async function cargarCuentas() {
  cargando.value = true
  error.value = ''
  try {
    cuentas.value = await listarCuentasPorPagar()
  } catch (e) {
    cuentas.value = []
    error.value = e.message || 'No se pudieron cargar las cuentas por pagar.'
  } finally {
    cargando.value = false
  }
}

async function guardar(datos) {
  guardando.value = true
  error.value = ''
  try {
    await registrarPagoPagar(datos)
    formRef.value?.limpiar()
    await cargarCuentas()
  } catch (e) {
    error.value = e.message || 'No se pudo registrar el pago.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarCuentas)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Cuentas por pagar</h1>
      <p class="muted">Seguimiento de saldos pendientes con proveedores.</p>
    </div>
    <div class="surface-card module-panel">
      <PagoPagarForm ref="formRef" :cuentas="cuentas" :guardando="guardando" @guardar="guardar" />
      <p v-if="error" class="error">{{ error }}</p>
      <AppTable :columns="columns" :rows="cuentas" :empty-message="cargando ? 'Cargando...' : 'No hay cuentas por pagar registradas.'" />
    </div>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px }
.module-panel { display: grid; gap: 24px; padding: 22px }
.error { margin: 0; color: #b42318; font-weight: 600 }
</style>