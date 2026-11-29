<script setup>
import { onMounted, ref } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import EmpresaForm from '../components/EmpresaForm.vue'
import EmpresaTable from '../components/EmpresaTable.vue'
import {
  actualizarEmpresa,
  crearEmpresa,
  eliminarEmpresa,
  listarEmpresas,
} from '../services/empresaService'

const empresas = ref([])
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const formError = ref('')
const modalOpen = ref(false)
const selectedEmpresa = ref(null)

async function cargarEmpresas() {
  loading.value = true
  error.value = ''

  try {
    empresas.value = await listarEmpresas()
  } catch (requestError) {
    empresas.value = []
    error.value = requestError.message || 'No se pudieron cargar las empresas.'
  } finally {
    loading.value = false
  }
}

function abrirRegistro() {
  selectedEmpresa.value = null
  formError.value = ''
  modalOpen.value = true
}

function abrirEdicion(empresa) {
  selectedEmpresa.value = empresa
  formError.value = ''
  modalOpen.value = true
}

async function guardarEmpresa(datos) {
  submitting.value = true
  formError.value = ''

  try {
    if (selectedEmpresa.value) {
      await actualizarEmpresa(selectedEmpresa.value.empresa_id, datos)
    } else {
      await crearEmpresa(datos)
    }
    modalOpen.value = false
    await cargarEmpresas()
  } catch (requestError) {
    formError.value = requestError.message || 'No se pudo guardar la empresa.'
  } finally {
    submitting.value = false
  }
}

async function borrarEmpresa(empresa) {
  if (!window.confirm(`¿Eliminar la empresa "${empresa.razon_social}"? Esta acción no se puede deshacer.`)) {
    return
  }

  error.value = ''
  try {
    await eliminarEmpresa(empresa.empresa_id)
    await cargarEmpresas()
  } catch (requestError) {
    error.value = requestError.message || 'No se pudo eliminar la empresa.'
  }
}

onMounted(cargarEmpresas)
</script>
<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Empresas</h1>
        <p class="muted">Consulta las empresas registradas en MySQL.</p>
      </div>
      <div class="page-actions">
        <AppButton variant="secondary" :disabled="loading" @click="cargarEmpresas">
          {{ loading ? 'Actualizando…' : 'Actualizar listado' }}
        </AppButton>
        <AppButton @click="abrirRegistro">Registrar empresa</AppButton>
      </div>
    </div>
    <p class="local-notice">
      Módulo en pruebas locales. Las escrituras están desactivadas salvo que se habiliten explícitamente en
      <code>backend/.env</code>.
    </p>
    <div class="surface-card module-panel">
      <p v-if="loading" class="muted" role="status">Cargando empresas…</p>
      <p v-if="error" class="error-message" role="alert">{{ error }}</p>
      <EmpresaTable
        v-if="!loading && !error"
        :empresas="empresas"
        @edit="abrirEdicion"
        @delete="borrarEmpresa"
      />
    </div>
    <EmpresaForm
      :open="modalOpen"
      :empresa="selectedEmpresa"
      :submitting="submitting"
      :error="formError"
      @cancel="modalOpen = false"
      @submit="guardarEmpresa"
    />
  </section>
</template>
<style scoped>
.page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.page-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.module-panel { display: grid; gap: 16px; padding: 22px; }
.error-message { margin: 0; color: #b42318; }
.local-notice { margin: 0 0 14px; color: var(--color-muted); font-size: .9rem; }
@media (max-width: 640px) { .page-header { align-items: flex-start; flex-direction: column; } }
</style>
