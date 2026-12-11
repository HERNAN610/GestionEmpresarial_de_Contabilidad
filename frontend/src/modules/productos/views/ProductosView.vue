<script setup>
import { computed, onMounted, ref } from 'vue'
import AppModal from '../../../components/common/AppModal.vue'
import { useAuthStore } from '../../../stores/authStore'
import ProductoForm from '../components/ProductoForm.vue'
import ProductoTable from '../components/ProductoTable.vue'
import { eliminarProducto, listarProductos } from '../services/productoService'

const authStore = useAuthStore()
const productos = ref([])
const busqueda = ref('')
const loading = ref(true)
const error = ref('')
const productoEnEdicion = ref(null)
const productoEnEliminacion = ref(null)
const modalEliminarVisible = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

const productosFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()
  if (!termino) return productos.value

  return productos.value.filter((producto) =>
    String(producto.nombre ?? '').toLocaleLowerCase().includes(termino),
  )
})

const mensajeVacio = computed(() => (
  busqueda.value.trim() && productos.value.length > 0
    ? 'No hay productos que coincidan con la búsqueda.'
    : 'Aún no hay productos registrados.'
))

async function cargarProductos() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''

  try {
    const resultado = await listarProductos()
    if (solicitudActual === solicitudListado) {
      productos.value = resultado.map((producto) => ({
        ...producto,
        id: producto.producto_id,
      }))
    }
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      error.value = requestError?.status
        ? requestError.message
        : 'No se pudieron cargar los productos. Comprueba la conexión e inténtalo de nuevo.'
    }
  } finally {
    if (solicitudActual === solicitudListado) {
      loading.value = false
    }
  }
}

async function actualizarListadoTrasCrear() {
  mensajeOperacion.value = ''
  await cargarProductos()
}

async function actualizarListadoTrasEditar() {
  productoEnEdicion.value = null
  mensajeOperacion.value = 'Producto actualizado correctamente.'
  await cargarProductos()
}

function solicitarEdicion(producto) {
  mensajeOperacion.value = ''
  productoEnEdicion.value = producto
}

function solicitarEliminacion(producto) {
  productoEnEliminacion.value = producto
  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  modalEliminarVisible.value = true
}

function cambiarModalEliminacion(visible) {
  if (eliminando.value && !visible) return

  modalEliminarVisible.value = visible
  if (!visible) {
    productoEnEliminacion.value = null
    errorEliminacion.value = ''
  }
}

async function confirmarEliminacion() {
  if (eliminando.value || !productoEnEliminacion.value) return

  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorEliminacion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  eliminando.value = true
  try {
    await eliminarProducto(
      productoEnEliminacion.value.producto_id ?? productoEnEliminacion.value.id,
      authStore.csrfToken,
    )
    mensajeOperacion.value = 'Producto eliminado correctamente.'
    modalEliminarVisible.value = false
    productoEnEliminacion.value = null
    await cargarProductos()
  } catch (requestError) {
    errorEliminacion.value = requestError?.status
      ? requestError.message
      : 'No se pudo eliminar el producto. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarProductos)
</script>

<template>
  <section>
    <div class="page-header">
      <h1 class="page-heading">Productos</h1>
      <p class="muted">Catálogo de productos y niveles de inventario.</p>
    </div>
    <div class="surface-card module-panel">
      <ProductoForm
        v-if="authStore.canWriteModule('productos')"
        :producto="productoEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListadoTrasEditar"
        @cancel="productoEnEdicion = null"
      />
      <div class="table-toolbar">
        <label class="search-field">
          <span>Buscar por nombre</span>
          <input
            v-model="busqueda"
            type="search"
            placeholder="Ingrese el nombre del producto"
            :disabled="loading || error !== ''"
          />
        </label>
      </div>
      <ProductoTable
        :rows="productosFiltrados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-write="authStore.canWriteModule('productos')"
        :can-delete="authStore.canWriteModule('productos')"
        @edit="solicitarEdicion"
        @delete="solicitarEliminacion"
        @retry="cargarProductos"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <AppModal
      :model-value="modalEliminarVisible"
      title="Eliminar producto"
      @update:model-value="cambiarModalEliminacion"
    >
      <div class="delete-confirmation">
        <div class="warning-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
        </div>
        <div class="delete-copy">
          <p>¿Estás seguro de que deseas eliminar este producto?</p>
          <p class="product-name">{{ productoEnEliminacion?.nombre }}</p>
          <p class="integrity-note">
            Si tiene compras o ventas relacionadas, el sistema conservará el producto y sus movimientos.
          </p>
        </div>
      </div>
      <p v-if="errorEliminacion" class="delete-error" role="alert">
        {{ errorEliminacion }}
      </p>
      <div class="delete-actions">
        <button
          class="cancel-button"
          type="button"
          :disabled="eliminando"
          @click="cambiarModalEliminacion(false)"
        >
          Cancelar
        </button>
        <button
          class="confirm-delete-button"
          type="button"
          :disabled="eliminando"
          @click="confirmarEliminacion"
        >
          {{ eliminando ? 'Eliminando…' : 'Eliminar producto' }}
        </button>
      </div>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { margin-bottom: 20px; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.table-toolbar { display: flex; justify-content: flex-end; }
.search-field { display: grid; width: min(100%, 360px); gap: 7px; color: var(--color-text); font-size: .88rem; font-weight: 600; }
.search-field input { width: 100%; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.search-field input:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.search-field input:disabled { cursor: not-allowed; opacity: .65; }
.operation-message { margin: 0; color: #067647; font-size: .9rem; }
.delete-confirmation { display: grid; grid-template-columns: 44px 1fr; align-items: start; gap: 14px; }
.warning-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; color: #b54708; background: #fffaeb; }
.warning-icon svg { width: 24px; height: 24px; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.delete-copy p { margin: 0; line-height: 1.5; }
.delete-copy .product-name { margin-top: 8px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.integrity-note { margin-top: 10px !important; color: var(--color-muted); font-size: .88rem; }
.delete-error { margin: 16px 0 0; color: #b42318; font-size: .9rem; }
.delete-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 24px; }
.cancel-button, .confirm-delete-button { padding: 10px 15px; border: 0; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; }
.cancel-button { color: var(--color-text); background: #eef1f6; }
.confirm-delete-button { color: #fff; background: #b42318; }
.confirm-delete-button:hover:not(:disabled) { background: #912018; }
.cancel-button:disabled, .confirm-delete-button:disabled { cursor: not-allowed; opacity: .55; }
@media (max-width: 560px) {
  .module-panel { padding: 16px; }
  .delete-actions { flex-direction: column-reverse; }
  .cancel-button, .confirm-delete-button { width: 100%; }
}
</style>
